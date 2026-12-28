<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Bike;
use App\Models\WhatsAppMessage;
use Illuminate\Http\Request;
use App\Models\Component;
use Carbon\Carbon;
use App\Http\Requests\StoreAppointmentRequest;
use App\Http\Requests\UpdateAppointmentRequest;
use App\Http\Controllers\Alquiler\EnviarCorreosController;
use App\Http\Controllers\EnviarCorreosController as ControllersEnviarCorreosController;
use App\Services\WhatsAppCloudApiService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Throwable;

class AppointmentController extends Controller
{
    public function __construct(private readonly WhatsAppCloudApiService $whatsAppCloudApiService)
    {
    }

    private function getReturnUrl(Request $request): ?string
    {
        $returnUrl = $request->input('return_url', $request->query('return_url'));

        if (!is_string($returnUrl) || $returnUrl === '') {
            return null;
        }

        return str_starts_with($returnUrl, url('/citas')) ? $returnUrl : null;
    }

    private function redirectToAppointmentsIndex(Request $request)
    {
        $returnUrl = $this->getReturnUrl($request);

        return $returnUrl
            ? redirect()->to($returnUrl)
            : redirect()->route('appointments.index', $this->buildIndexContextFromRequest($request));
    }

    private function buildIndexContextFromRequest(Request $request): array
    {
        $context = [
            'page' => $request->input('return_page', $request->query('page')),
            'search' => $request->input('return_search', $request->query('search')),
            'filtro' => $request->input('return_filtro', $request->query('filtro')),
        ];

        return array_filter($context, static fn($value) => $value !== null && $value !== '');
    }

    public function index(Request $request)
    {
        $search = $request->input('search');
        $filtro = $request->input('filtro', 'todos'); // Por defecto: 'todos'

        // Recalcular siempre antes de mostrar la vista
        $this->recalcularFechasAsignadas();

        $query = Appointment::with('bike.user', 'componentes');

        // 🔹 Aplicar filtros
        switch ($filtro) {
            case 'proceso':
                $query
                    ->where('descripcion_problema', '=', null)
                    ->where('estado', 'en proceso');
                break;

            case 'sin-hacer':
                $query->where('estado', 'pendiente');
                break;

            case 'premium':
                // 💎 Mostrar premium solo en pendiente o en proceso
                $query->where('prioridad', 'premium')
                      ->whereIn('estado', ['pendiente', 'en proceso'])
                      ->orderByRaw("
                          CASE
                              WHEN estado = 'en proceso' THEN 1
                              WHEN estado = 'pendiente' THEN 2
                              ELSE 3
                          END
                      ");
                break;

            case 'incidencia':
                $query->whereNotNull('descripcion_problema')
                    ->where('descripcion_problema', '!=', '')
                    ->whereIn('estado', ['en proceso', 'pendiente']);
                break;

            default: // 🔸 “Todos” (como tu versión original)
                $query->whereIn('estado', ['pendiente', 'en proceso'])
                    ->orderByRaw("
                    CASE
                        WHEN estado = 'en proceso' THEN 1
                        WHEN estado = 'pendiente' THEN 2
                        ELSE 3
                    END
                "); // primero en proceso, luego pendiente
                break;
        }

        // 🔍 Buscador
        if ($search) {
            $query->buscar($search);
        }

        // 🔹 Orden por prioridad y fecha
        $query->orderByRaw("
        CASE
            WHEN prioridad = 'premium' THEN 0
            WHEN prioridad = 'urgente' THEN 1
            WHEN prioridad = 'normal' THEN 2
            ELSE 3
        END
    ")->orderBy('fecha_asignada', 'asc');

        // 🔹 Paginar
        $appointments = $query->paginate(8)->appends(['search' => $search, 'filtro' => $filtro]);

        return view('appointments.index', compact('appointments', 'search', 'filtro'));
    }





    public function indextaller(Request $request)
    {
        $user = auth()->user()->id;
        $search = $request->input('search');
        $estado = $request->input('estado', 'pendiente'); // Estado seleccionado, por defecto 'pendiente'

        // Recalcular siempre antes de mostrar la vista
        $this->recalcularFechasAsignadas();
        $search = $request->input('search'); // Obtén el término de búsqueda desde el input

        $search = $request->input('search');

        $appointments = Appointment::with('bike.user', 'componentes')
            ->whereIn('estado', ['pendiente', 'en proceso'])
            ->whereJsonContains('asignacion_taller', (string) auth()->user()->id)
            ->where(function ($query) use ($search) {
                if ($search) {
                    $query->whereHas('bike', function ($q) use ($search) {
                        $q->where('nombre', 'like', '%' . $search . '%')
                            ->orWhere('marca', 'like', '%' . $search . '%') // 🔍 búsqueda por marca
                            ->orWhereHas('user', function ($qq) use ($search) {
                                $qq->where('nombre', 'like', '%' . $search . '%');
                            });
                    });
                }
            })
            ->orderByRaw('
                CASE 
                    -- EN PROCESO
                    WHEN estado = "en proceso" AND prioridad = "urgente" AND horas_total < 30 THEN 1
                    WHEN estado = "en proceso" AND prioridad = "urgente" AND horas_total >= 30 THEN 2
                    WHEN estado = "en proceso" AND prioridad = "normal" AND horas_total < 30 THEN 3
                    WHEN estado = "en proceso" AND prioridad = "normal" AND horas_total >= 30 THEN 4
                    -- PENDIENTE
                    WHEN estado = "pendiente" AND prioridad = "urgente" AND horas_total < 30 THEN 5
                    WHEN estado = "pendiente" AND prioridad = "urgente" AND horas_total >= 30 THEN 6
                    WHEN estado = "pendiente" AND prioridad = "normal" AND horas_total < 30 THEN 7
                    ELSE 8
                END
            ')
            ->orderBy('horas_total', 'asc')
            ->paginate(8);





        return view('appointments.index', compact('appointments', 'search', 'estado'));
    }



    public function confirmCompletion(Request $request, Appointment $appointment)
    {
        try {
            $data = DB::table('appointment_component')
                ->join('appointments', 'appointment_component.appointment_id', '=', 'appointments.id')
                ->join('components', 'appointment_component.componente_id', '=', 'components.id')
                ->where('appointment_component.appointment_id', $appointment->id)
                ->select(
                    'appointment_component.id as ac_id',
                    'appointment_component.checked',
                    'appointment_component.texto',
                    'appointment_component.total_precio',
                    'appointment_component.horas_trabajo',
                    'components.nombre as componente_nombre',
                    'appointments.estado as appointment_estado'
                )
                ->get();

            $faltanComponentes = $data->contains(fn ($item) => !$item->checked);

            $user = $appointment->bike->user;
            $bike = $appointment->bike;

            $mensaje = "✅ ¡Hola {$user->name}! Tu bicicleta {$bike->nombre} ya está lista.\n"
                . "Puedes pasar a recogerla en nuestro horario habitual. ¡Gracias! 🚴";

            $telefono = $user->telefono ?? 'No disponible';
            $nombre   = $user->name;

            $indexContext = $this->buildIndexContextFromRequest($request);
            $returnUrl = $this->getReturnUrl($request);

            return view('appointments.confirm', compact(
                'appointment', 'data', 'faltanComponentes', 'mensaje', 'telefono', 'nombre', 'indexContext', 'returnUrl'
            ));
        } catch (\Exception $e) {
            Log::error('[AppointmentController] Error en confirmCompletion', [
                'appointment_id' => $appointment->id,
                'error' => $e->getMessage(),
            ]);
            return $this->redirectToAppointmentsIndex($request)
                ->with('error', 'Error al cargar los datos de la cita.');
        }
    }

    //AQUI TERMINA EL PROCESO DE RAPACION CUANDO LE DAS AL BOTON DE CONFIRMAR FINALIZACION 
    public function complete(Request $request, Appointment $appointment)
    {
        $request->validate([
            'revisiones' => 'required|array',
            'revisiones.*' => 'exists:components,id',
            'descripcion_revisiones.*' => 'required|string',
            'proxima_revision.*' => 'nullable|date',
            'tipo_fecha.*' => 'required|in:fija,opcional',
        ]);

        DB::beginTransaction();
        try {
            foreach ($request->revisiones as $componente_id) {
                $descripcion = $request->descripcion_revisiones[$componente_id] ?? 'Sin descripción';
                $componente  = Component::find($componente_id);

                if ($request->tipo_fecha[$componente_id] === 'fija') {
                    $dias_a_sumar = $componente ? $componente->fecha_revision : 30;
                    $fecha_proxima = now()->addDays($dias_a_sumar);
                } else {
                    $fecha_proxima = $request->proxima_revision[$componente_id]
                        ? Carbon::parse($request->proxima_revision[$componente_id])
                        : now()->addDays(30);
                }

                $appointment->bike->revisions()->create([
                    'componente_id'    => $componente_id,
                    'fecha_revision'   => now(),
                    'descripcion'      => $descripcion,
                    'proxima_revision' => $fecha_proxima,
                ]);
            }

            $appointment->update([
                'estado'            => 'completada',
                'usuario_taller_id' => auth()->id(),
                'calendario'        => null,
            ]);

            DB::commit();

            // Enviar correo fuera de la transacción para no revertir si falla el mail
            try {
                $correoController = new ControllersEnviarCorreosController();
                $correoController->enviarCompletado($appointment->id);
            } catch (\Exception $mailEx) {
                Log::warning('[AppointmentController] Cita completada pero fallo al enviar correo', [
                    'appointment_id' => $appointment->id,
                    'error' => $mailEx->getMessage(),
                ]);
            }

            try {
                $this->enviarAvisoWhatsAppCompletado($appointment);

                return $this->redirectToAppointmentsIndex($request)
                    ->with('success', '✅ Cita completada y aviso por WhatsApp enviado (plantilla aviso_tienda).');
            } catch (Throwable $whatsAppException) {
                Log::warning('[AppointmentController] Cita completada pero fallo aviso WhatsApp', [
                    'appointment_id' => $appointment->id,
                    'error' => $whatsAppException->getMessage(),
                ]);

                return $this->redirectToAppointmentsIndex($request)
                    ->with('error', '✅ Cita completada, pero no se pudo enviar WhatsApp con la plantilla aviso_tienda.');
            }
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('[AppointmentController] Error al completar cita', [
                'appointment_id' => $appointment->id,
                'error' => $e->getMessage(),
            ]);
            return redirect()->back()->with('error', 'Error al completar la cita. Inténtalo de nuevo.');
        }
    }

    private function enviarAvisoWhatsAppCompletado(Appointment $appointment): void
    {
        $appointment->loadMissing('bike.user');

        $user = $appointment->bike?->user;
        $phone = trim((string) ($user?->telefono ?? ''));

        if ($phone === '') {
            throw new RuntimeException('Cliente sin telefono para enviar aviso_tienda.');
        }

        $template = $this->resolveConversationTemplateByKey('aviso_tienda');
        if ($template === null) {
            throw new RuntimeException('No existe la configuracion de plantilla aviso_tienda.');
        }

        $bodyParams = [];
        if (!empty($template['uses_customer_name'])) {
            $bodyParams[] = trim((string) ($user?->name ?? 'cliente'));
        }

        $response = $this->whatsAppCloudApiService->sendTemplateMessage(
            $phone,
            (string) ($template['template_name'] ?? 'aviso_tienda'),
            (string) ($template['language'] ?? 'es'),
            $bodyParams
        );

        if (Schema::hasTable('whatsapp_messages')) {
            WhatsAppMessage::create([
                'user_id' => $appointment->user_id,
                'bike_id' => $appointment->bike_id,
                'appointment_id' => $appointment->id,
                'wa_id' => data_get($response, 'messages.0.id'),
                'from_phone' => (string) config('services.whatsapp.phone_number_id'),
                'to_phone' => WhatsAppInboxController::normalizePhone((string) $phone),
                'direction' => 'outbound',
                'message_type' => 'template',
                'body' => 'Plantilla aviso_tienda enviada por finalizacion de cita',
                'status' => 'sent',
                'is_read' => true,
                'read_at' => now(),
                'payload' => array_merge($response, [
                    'template_key' => 'aviso_tienda',
                    'template_name' => (string) ($template['template_name'] ?? 'aviso_tienda'),
                    'template_language' => (string) ($template['language'] ?? 'es'),
                    'template_body_params' => $bodyParams,
                    'source' => 'appointment.complete',
                ]),
                'sent_at' => now(),
            ]);
        }

        Log::info('[AppointmentController] Aviso WhatsApp enviado al completar cita', [
            'appointment_id' => $appointment->id,
            'template_key' => 'aviso_tienda',
            'to_phone' => WhatsAppInboxController::normalizePhone((string) $phone),
        ]);
    }

    private function resolveConversationTemplateByKey(string $templateKey): ?array
    {
        $templates = config('services.whatsapp.conversation_templates', []);

        if (!is_array($templates)) {
            return null;
        }

        foreach ($templates as $template) {
            if (!is_array($template)) {
                continue;
            }

            if ((string) ($template['key'] ?? '') === $templateKey) {
                return $template;
            }
        }

        return null;
    }

    public function updatedos(Request $request, $id)
    {
        $hasPrecioMaterial = Schema::hasColumn('appointment_component', 'precio_material');

        $request->validate([
            'bike_id' => 'required|exists:bikes,id',
            'componentes' => 'required|array',
            'horas_trabajo' => 'required|array',
            'precio' => 'required|array',
            'precio_material' => 'nullable|array',
            'textos' => 'nullable|array',
            'idprograma' => 'nullable',
            'prioridad' => 'required|in:normal,urgente,premium',
            'descuento' => 'nullable|array', // Validación de descuentos
            'descuento.*' => 'nullable|numeric|min:0|max:100',
            'asignacion_taller' => 'nullable|array',
            'asignacion_taller.*' => 'exists:users,id',
        ]);

        DB::beginTransaction();
        try {
            DB::table('appointments')
                ->where('id', $id)
                ->update([
                    'bike_id' => $request->bike_id,
                    'prioridad' => $request->prioridad,
                    'updated_at' => now(),
                ]);

            $componentesActuales = DB::table('appointment_component')
                ->where('appointment_id', $id)
                ->pluck('id', 'componente_id')
                ->toArray();

            $totalPresupuesto = 0;
            $totalDescuento = 0;
            $totalHoras = 0;

            foreach ($request->componentes as $index => $componente_id) {
                $horas_trabajo = (int) $request->horas_trabajo[$index];
                $precio_mano_obra = (float) $request->precio[$index];
                $precio_material = (float) ($request->precio_material[$index] ?? 0);
                $descuentoPorcentaje = isset($request->descuento[$index]) ? (float) $request->descuento[$index] : 0;
                $descuentoPorcentaje = max(0, min(100, $descuentoPorcentaje));
                $precio_bruto = $precio_mano_obra + $precio_material;
                $descuentoAplicado = round($precio_bruto * ($descuentoPorcentaje / 100), 2);

                $totalPresupuesto += max($precio_bruto - $descuentoAplicado, 0);
                $totalDescuento += $descuentoAplicado;
                $totalHoras += $horas_trabajo;

                $datosItem = [
                    'appointment_id' => $id,
                    'horas_trabajo' => $horas_trabajo,
                    'total_precio' => $precio_mano_obra,
                    'descuento' => $descuentoPorcentaje,
                    'texto' => isset($request->textos[$index]) ? $request->textos[$index] : '', // Texto del trabajo
                    'updated_at' => now(),
                ];

                if ($hasPrecioMaterial) {
                    $datosItem['precio_material'] = $precio_material;
                }

                if (isset($componentesActuales[$componente_id])) {
                    DB::table('appointment_component')
                        ->where('id', $componentesActuales[$componente_id])
                        ->update($datosItem);
                    unset($componentesActuales[$componente_id]);
                } else {
                    $datosItem['componente_id'] = $componente_id;
                    $datosItem['created_at'] = now();
                    DB::table('appointment_component')->insert($datosItem);
                }
            }

            if (!empty($componentesActuales)) {
                DB::table('appointment_component')
                    ->whereIn('id', $componentesActuales)
                    ->delete();
            }

            DB::table('appointments')
                ->where('id', $id)
                ->update([
                    'horas_total' => $totalHoras,
                    'precio_total' => $totalPresupuesto,
                    'descuento' => $totalDescuento,
                    'asignacion_taller' => $request->asignacion_taller ?? [],
                    'idprograma' => $request->idprograma,
                    'calendario' => $request->calendario
                ]);

            DB::commit();

            return $this->redirectToAppointmentsIndex($request)
                ->with('success', 'Presupuesto actualizado correctamente.');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('[AppointmentController] Error en updatedos', ['appointment_id' => $id, 'error' => $e->getMessage()]);
            return redirect()->back()->with('error', 'Error al actualizar el presupuesto: ' . $e->getMessage());
        }
    }


    public function edit(Request $request, $id)
    {
        $hasPrecioMaterial = Schema::hasColumn('appointment_component', 'precio_material');

        // Obtener el presupuesto con los datos de la bicicleta y el usuario
        $presupuesto = DB::table('appointments')
            ->leftJoin('bikes', 'appointments.bike_id', '=', 'bikes.id')
            ->leftJoin('users', 'bikes.user_id', '=', 'users.id')
            ->select('appointments.*', 'bikes.id as bike_id', 'bikes.nombre as bike_nombre', 'users.name as user_nombre')
            ->where('appointments.id', $id)
            ->first();

        if (!$presupuesto) {
            abort(404);
        }

        // Obtener todos los ítems asociados a este presupuesto
        $presupuestoItemsQuery = DB::table('appointment_component')
            ->join('components', 'appointment_component.componente_id', '=', 'components.id')
            ->where('appointment_component.appointment_id', $id)
            ->select([
                'appointment_component.id',
                'appointment_component.appointment_id',
                'appointment_component.componente_id',
                'appointment_component.texto',
                'appointment_component.descuento',
                'appointment_component.total_precio', // Ahora obtenemos el precio del presupuesto_item
                'appointment_component.horas_trabajo', // Ahora obtenemos las horas de trabajo editadas
                'components.nombre as componente_nombre'
            ]);

        if ($hasPrecioMaterial) {
            $presupuestoItemsQuery->addSelect('appointment_component.precio_material');
        } else {
            $presupuestoItemsQuery->selectRaw('0 as precio_material');
        }

        $presupuesto_items = $presupuestoItemsQuery->get();


        $usuariosTaller = DB::table('users')
            ->whereIn('role', ['admin', 'taller'])
            ->select('id', 'name')
            ->get();




        // Obtener todas las bicicletas y componentes disponibles
        $bikes = DB::table('bikes')->get();
        $components = DB::table('components')->get();

        $indexContext = $this->buildIndexContextFromRequest($request);
        $returnUrl = $this->getReturnUrl($request);

        return view('appointments.edit', compact('presupuesto', 'bikes', 'components', 'presupuesto_items', 'usuariosTaller', 'indexContext', 'returnUrl'));
    }


    public function updateEstado(Request $request, Appointment $appointment)
    {
        $nuevoEstado = $request->input('estado');

        if (!in_array($nuevoEstado, ['pendiente', 'en proceso', 'reparacion', 'completada'])) {
            return redirect()->back()->with('error', 'Estado no válido.');
        }

        try {
            $appointment->update(['estado' => $nuevoEstado]);

            if ($nuevoEstado === 'reparacion') {
                return redirect()->route('appointments.repair', array_merge(['appointment' => $appointment->id], $this->buildIndexContextFromRequest($request)))
                    ->with('success', 'Cita en fase de reparación.');
            }

            if ($nuevoEstado === 'completada') {
                return redirect()->route('bikes.revisions.create', ['bike' => $appointment->bike_id])
                    ->with('success', 'Cita completada y revisiones generadas.');
            }

            return $this->redirectToAppointmentsIndex($request)
                ->with('success', 'Estado de la cita actualizado.');
        } catch (\Exception $e) {
            Log::error('[AppointmentController] Error al actualizar estado', [
                'appointment_id' => $appointment->id,
                'estado' => $nuevoEstado,
                'error' => $e->getMessage(),
            ]);
            return redirect()->back()->with('error', 'Error al actualizar el estado de la cita.');
        }
    }


    public function historico(Request $request)
    {
        $search = $request->input('search');

        $completedAppointments = Appointment::with('bike.user', 'componentes')
            ->where('estado', 'completada')
            ->when($search, function ($query, $search) {
                $query->whereHas('bike', function ($q) use ($search) {
                    $q->where('nombre', 'like', "%{$search}%");
                })
                    ->orWhereHas('bike.user', function ($q) use ($search) {
                        $q->where('name', 'like', "%{$search}%");
                    })
                    ->orWhereHas('componentes', function ($q) use ($search) {
                    });
            })
            ->orderBy('updated_at', 'desc')
            ->paginate(10);

        return view('appointments.historico', compact('completedAppointments', 'search'));
    }

    public function destroy(Request $request, Appointment $appointment)
    {
        try {
            $esHistorico = $appointment->estado === 'completada';
            $appointment->delete();

            return $esHistorico
                ? redirect()->route('appointments.historico')->with('success', '✅ Cita eliminada del historial.')
                : $this->redirectToAppointmentsIndex($request)->with('success', '✅ Cita eliminada correctamente.');
        } catch (\Exception $e) {
            Log::error('[AppointmentController] Error al eliminar cita', [
                'appointment_id' => $appointment->id,
                'error' => $e->getMessage(),
            ]);
            return redirect()->back()->with('error', 'Error al eliminar la cita.');
        }
    }

    private function recalcularFechasAsignadas2()
    {
        try {
            $horas_laborales = [
                'monday'    => 300,
                'tuesday'   => 300,
                'wednesday' => 300,
                'thursday'  => 300,
                'friday'    => 300,
                'saturday'  => 200,
            ];

            DB::table('appointments')
                ->whereIn('estado', ['pendiente', 'en proceso'])
                ->where('fecha_fija', false)
                ->update(['fecha_asignada' => null]);

            $appointments = Appointment::whereIn('estado', ['pendiente', 'en proceso'])
                ->orderByRaw("
                    CASE
                        WHEN fecha_fija = 1 THEN 0
                        WHEN prioridad = 'premium' THEN 1
                        WHEN prioridad = 'urgente' THEN 2
                        ELSE 3
                    END
                ")
                ->orderBy('created_at', 'asc')
                ->orderBy('id', 'asc')
                ->get();

            $fecha_actual = Carbon::today();
            $ahora        = Carbon::now();
            $hora_cierre  = $fecha_actual->copy()->setTime(20, 0);

            if ($ahora->greaterThanOrEqualTo($hora_cierre)) {
                do {
                    $fecha_actual->addDay();
                    $dia_semana = strtolower($fecha_actual->format('l'));
                } while ($dia_semana === 'sunday' || !isset($horas_laborales[$dia_semana]));
            }

            $agenda = [];

            foreach ($appointments as $appointment) {
                if ($appointment->fecha_fija) continue;

                $tiempo_estimado = $appointment->horas_total ?: 30;

                while (true) {
                    $dia_semana = strtolower($fecha_actual->format('l'));

                    if ($dia_semana === 'sunday' || !isset($horas_laborales[$dia_semana])) {
                        $fecha_actual->addDay();
                        continue;
                    }

                    if (!isset($agenda[$fecha_actual->toDateString()])) {
                        $agenda[$fecha_actual->toDateString()] = 0;
                    }

                    if ($agenda[$fecha_actual->toDateString()] + $tiempo_estimado <= $horas_laborales[$dia_semana]) {
                        DB::table('appointments')
                            ->where('id', $appointment->id)
                            ->update(['fecha_asignada' => $fecha_actual->toDateString()]);

                        $agenda[$fecha_actual->toDateString()] += $tiempo_estimado;
                        break;
                    } else {
                        $fecha_actual->addDay();
                    }
                }

            }
        } catch (\Exception $e) {
            Log::error('[AppointmentController] Error en recalcularFechasAsignadas2', ['error' => $e->getMessage()]);
        }
    }



    private function recalcularFechasAsignadas()
    {
        Log::info('🔄 Iniciando recalcularFechasAsignadas()');
        $startTotal = microtime(true);

        try {
            $horas_laborales = [
                'monday'    => 300,
                'tuesday'   => 300,
                'wednesday' => 300,
                'thursday'  => 300,
                'friday'    => 300,
                'saturday'  => 200,
            ];

            $fecha_inicio = now()->startOfDay();
            $minutos_dia  = 300;
            $acumulado    = 0;
            $agenda       = [];

            DB::table('appointments')
                ->whereIn('estado', ['pendiente', 'en proceso'])
                ->where('fecha_fija', false)
                ->update(['fecha_asignada' => null]);

            $appointments = DB::table('appointments')
                ->select('id', 'horas_total', 'fecha_fija', 'prioridad', 'created_at')
                ->whereIn('estado', ['pendiente', 'en proceso'])
                ->orderByRaw("
                    CASE
                        WHEN fecha_fija = 1 THEN 0
                        WHEN prioridad = 'premium' THEN 1
                        WHEN prioridad = 'urgente' THEN 2
                        ELSE 3
                    END
                ")
                ->orderBy('created_at', 'asc')
                ->get();

            $updates = [];

            foreach ($appointments as $a) {
                if ($a->fecha_fija) continue;

                $tiempo     = $a->horas_total ?: 30;
                $dia_offset = floor($acumulado / $minutos_dia);
                $fecha      = $fecha_inicio->copy()->addDays($dia_offset);

                while (true) {
                    $dia_semana = strtolower($fecha->format('l'));
                    if (isset($horas_laborales[$dia_semana])) break;
                    $fecha->addDay();
                }

                $updates[] = ['id' => $a->id, 'fecha_asignada' => $fecha->toDateString()];
                $agenda[$fecha->toDateString()] = ($agenda[$fecha->toDateString()] ?? 0) + $tiempo;
                $acumulado += $tiempo;
            }

            if ($updates) {
                $sql = "UPDATE appointments SET fecha_asignada = CASE id ";
                $ids = [];
                foreach ($updates as $u) {
                    $sql .= "WHEN {$u['id']} THEN '{$u['fecha_asignada']}' ";
                    $ids[] = $u['id'];
                }
                $sql .= "END WHERE id IN (" . implode(',', $ids) . ")";
                DB::statement($sql);
            }

            $timeTotal = round(microtime(true) - $startTotal, 2);
            Log::info("✅ recalcularFechasAsignadas() completado en {$timeTotal}s con " . count($updates) . " citas");
        } catch (\Exception $e) {
            Log::error('[AppointmentController] Error en recalcularFechasAsignadas', ['error' => $e->getMessage()]);
        }
    }

    private function whatsappTestGateAllows(?string $email, ?string $telefono): bool
    {
        $allowedEmails = $this->allowedEmails();
        $allowedPhone = preg_replace('/\D+/', '', (string) config('services.whatsapp.notice_phone_gate')) ?? '';

        if (empty($allowedEmails) || $allowedPhone === '') {
            return false;
        }

        return in_array(strtolower(trim((string) $email)), $allowedEmails, true)
            && preg_replace('/\D+/', '', (string) $telefono) === $allowedPhone;
    }

    private function allowedEmails(): array
    {
        $list = (string) config('services.whatsapp.notice_email_gate_list', '');
        $single = (string) config('services.whatsapp.notice_email_gate', '');
        $hardcoded = [
            'gracianmiguel1995@gmail.com',
            'graciancristales@hotmail.com',
        ];

        $emails = array_filter(array_map(
            static fn (string $value): string => strtolower(trim($value)),
            array_merge(
                $list !== '' ? explode(',', $list) : [],
                $single !== '' ? [$single] : [],
                $hardcoded
            )
        ));

        return array_values(array_unique($emails));
    }






    public function show(Request $request, $id)
    {
        $hasPrecioMaterial = Schema::hasColumn('appointment_component', 'precio_material');

        $appointmentQuery = DB::table('appointments')
            ->join('bikes', 'appointments.bike_id', '=', 'bikes.id')
            ->leftJoin('appointment_component', 'appointments.id', '=', 'appointment_component.appointment_id')
            ->leftJoin('components', 'appointment_component.componente_id', '=', 'components.id') // Asegúrate de que es `componente_id`
            ->select([
                'appointments.id as appointment_id',
                'appointment_component.usuario_taller_id',
                'appointments.presupuesto_id as presupuesto',
                'appointments.fecha_asignada as appointment_fecha', // Corregido según tu modelo
                'bikes.nombre as bike_nombre',
                'bikes.marca as bike_marca',
                'components.nombre as component_nombre',
                'appointment_component.horas_trabajo',
                'appointment_component.total_precio',
                'appointment_component.descuento',
                'appointment_component.texto'
            ])
            ->where('appointments.id', $id);

        if ($hasPrecioMaterial) {
            $appointmentQuery->addSelect('appointment_component.precio_material');
        } else {
            $appointmentQuery->selectRaw('0 as precio_material');
        }

        $appointment = $appointmentQuery->get();


        if ($appointment->isEmpty()) {
            abort(404, 'Cita no encontrada');
        }

        $indexContext = $this->buildIndexContextFromRequest($request);
        $returnUrl = $this->getReturnUrl($request);

        return view('appointments.show', compact('appointment', 'indexContext', 'returnUrl'));
    }

    public function showReparacion(Request $request, Appointment $appointment)
    {
        $data = DB::table('appointment_component')
            ->join('appointments', 'appointment_component.appointment_id', '=', 'appointments.id')
            ->join('components', 'appointment_component.componente_id', '=', 'components.id')
            ->join('bikes', 'appointments.bike_id', '=', 'bikes.id')
            ->join('users', 'bikes.user_id', '=', 'users.id')
            ->where('appointment_component.appointment_id', $appointment->id)
            ->select(
                'appointment_component.id',
                'appointment_component.usuario_taller_id',
                'appointment_component.texto',
                'appointment_component.total_precio',
                'appointment_component.horas_trabajo',
                'appointment_component.checked',
                'appointments.id as appointment_id',
                'appointments.fecha_asignada',
                'appointments.prioridad',
                'appointments.estado',
                'appointments.descripcion_problema',
                'appointments.idprograma',
                'appointments.estimacion_reparacion',
                'components.id as componente_id',
                'components.nombre as component_nombre',
                'components.fecha_preaviso',
                'components.fecha_revision',
                'bikes.id as bike_id',
                'bikes.nombre as bike_nombre',
                'users.id as user_id',
                'users.name as user_name',
                'users.email as user_email',
                'users.telefono as user_telefono'
            )
            ->get();

        $phoneSource = (string) (($data->first()->user_telefono ?? '') ?: optional(optional($appointment->bike)->user)->telefono);
        $normalizedPhone = WhatsAppInboxController::normalizePhone($phoneSource);

        $embeddedMessages = collect();
        if ($normalizedPhone !== '' && Schema::hasTable('whatsapp_messages')) {
            $last9 = substr($normalizedPhone, -9);

            $embeddedMessages = WhatsAppMessage::query()
                ->where(function ($query) use ($normalizedPhone, $last9) {
                    $query->where('from_phone', $normalizedPhone)
                        ->orWhere('to_phone', $normalizedPhone)
                        ->orWhereRaw('RIGHT(COALESCE(from_phone, ""), 9) = ?', [$last9])
                        ->orWhereRaw('RIGHT(COALESCE(to_phone, ""), 9) = ?', [$last9]);
                })
                ->orderByRaw('COALESCE(received_at, sent_at, created_at) desc')
                ->orderBy('id', 'desc')
                ->get();
        }

        $conversationWindow = $this->resolveConversationWindow($normalizedPhone);

        $indexContext = $this->buildIndexContextFromRequest($request);
        $returnUrl = $this->getReturnUrl($request);

        return view('appointments.reparacion', compact('appointment', 'data', 'indexContext', 'returnUrl', 'normalizedPhone', 'embeddedMessages', 'conversationWindow'));
    }

    private function resolveConversationWindow(string $normalizedPhone): array
    {
        if ($normalizedPhone === '') {
            return [
                'is_open' => false,
                'reason' => 'no_phone',
                'last_inbound_at' => null,
                'expires_at' => null,
                'seconds_remaining' => 0,
            ];
        }

        $last9 = substr($normalizedPhone, -9);

        $lastInbound = WhatsAppMessage::query()
            ->where('direction', 'inbound')
            ->where(function ($query) use ($normalizedPhone, $last9) {
                $query->where('from_phone', $normalizedPhone)
                    ->orWhereRaw('RIGHT(COALESCE(from_phone, ""), 9) = ?', [$last9]);
            })
            ->orderByRaw('COALESCE(received_at, created_at) desc')
            ->orderBy('id', 'desc')
            ->first();

        if (!$lastInbound) {
            return [
                'is_open' => false,
                'reason' => 'no_inbound',
                'last_inbound_at' => null,
                'expires_at' => null,
                'seconds_remaining' => 0,
            ];
        }

        $lastInboundAt = $lastInbound->received_at ?? $lastInbound->created_at;
        if (!$lastInboundAt instanceof Carbon) {
            $lastInboundAt = Carbon::parse((string) $lastInboundAt);
        }

        $expiresAt = $lastInboundAt->copy()->addDay();
        $now = now();
        $isOpen = $now->lt($expiresAt);

        return [
            'is_open' => $isOpen,
            'reason' => $isOpen ? 'open' : 'expired',
            'last_inbound_at' => $lastInboundAt,
            'expires_at' => $expiresAt,
            'seconds_remaining' => max(0, $now->diffInSeconds($expiresAt, false)),
        ];
    }



    public function updateReparacion(Request $request, Appointment $appointment)
    {
        $request->validate([
            'componentes' => 'array',
            'componentes.*.id' => 'exists:components,id',
            'componentes.*.checked' => 'boolean',
            'kilometros' => 'nullable|numeric|min:0',
            'descripcion_problema' => 'nullable|string|max:1000',
            'idprograma' => 'nullable|string|max:200',
        ]);

        try {
            $usuarioTallerId   = auth()->id();
            $tiempoTotalRestado = 0;

            foreach ($request->input('componentes', []) as $component) {
                $checked = isset($component['checked']) ? true : false;

                $pivot = DB::table('appointment_component')
                    ->where('appointment_id', $appointment->id)
                    ->where('componente_id', $component['id'])
                    ->first();

                if ($pivot) {
                    if ($checked && !$pivot->checked) {
                        $tiempoTotalRestado += (int) $pivot->horas_trabajo;
                    }

                    DB::table('appointment_component')
                        ->where('appointment_id', $appointment->id)
                        ->where('componente_id', $component['id'])
                        ->update([
                            'checked' => $checked,
                            'usuario_taller_id' => $checked ? $usuarioTallerId : null,
                        ]);
                }
            }

            if ($tiempoTotalRestado > 0) {
                $appointment->tiempo_reparacion = max(0, $appointment->tiempo_reparacion - $tiempoTotalRestado);
                $appointment->save();
            }

            if ($request->filled('kilometros')) {
                $appointment->bike->kilometros = $request->input('kilometros');
                $appointment->bike->save();
            }

            if ($request->has('descripcion_problema')) {
                $descripcion = $request->input('descripcion_problema');
                $appointment->descripcion_problema = (strtolower(trim($descripcion)) === 'nada') ? null : $descripcion;
                $appointment->save();
            }

            return $this->redirectToAppointmentsIndex($request)
                ->with('success', 'Reparación actualizada exitosamente.');
        } catch (\Exception $e) {
            Log::error('[AppointmentController] Error en updateReparacion', [
                'appointment_id' => $appointment->id,
                'error' => $e->getMessage(),
            ]);
            return redirect()->back()->with('error', 'Error al actualizar la reparación. Inténtalo de nuevo.');
        }
    }
    public function calendariocitas()
    {
        try {
            $hoy = now()->toDateString();

            DB::table('appointments')
                ->whereNotNull('calendario')
                ->where('estado', '!=', 'completada')
                ->where('calendario', '<', $hoy)
                ->update(['calendario' => $hoy]);

            $resultados = DB::table('appointments')
                ->join('bikes', 'bikes.id', '=', 'appointments.bike_id')
                ->join('users', 'users.id', '=', 'bikes.user_id')
                ->select(
                    'appointments.id as presupuesto_id',
                    'bikes.nombre as bike_nombre',
                    'bikes.marca as bike_marca',
                    'users.name as usuario',
                    'appointments.calendario',
                    'appointments.estado'
                )
                ->whereNotNull('appointments.calendario')
                ->where('appointments.estado', '!=', 'completada')
                ->get();

            $eventos = $resultados->map(function ($item) {
                $color = match ($item->estado) {
                    'pendiente'  => '#facc15',
                    'en proceso' => '#60a5fa',
                    default      => '#a1a1aa',
                };

                $titulo = "<b>{$item->usuario}</b><br>{$item->bike_marca} - {$item->bike_nombre}";

                return [
                    'title' => $titulo,
                    'start' => $item->calendario,
                    'url'   => url('/presupuestos/' . $item->presupuesto_id . '/factura'),
                    'color' => $color,
                ];
            });

            return view('appointments.calendario', ['eventos' => $eventos]);
        } catch (\Exception $e) {
            Log::error('[AppointmentController] Error en calendariocitas', ['error' => $e->getMessage()]);
            return redirect()->back()->with('error', 'Error al cargar el calendario.');
        }
    }



    public function quitarOrdenTaller(Request $request, Appointment $appointment)
    {
        try {
            // Cambiar estado a presupuesto
            $appointment->update([
                'estado' => 'presupuesto',
            ]);

            return $this->redirectToAppointmentsIndex($request)
                ->with('success', '✅ La cita se ha pasado a estado presupuesto correctamente.');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', '❌ Error al actualizar la cita: ' . $e->getMessage());
        }
    }



    public function calendarioAsignado()
    {
        $resultados = Appointment::with('bike.user')
            ->whereNotNull('fecha_asignada')
            ->whereIn('estado', ['pendiente', 'en proceso'])
            ->orderBy('tiempo_reparacion', 'asc')
            ->get();

        // 🎨 Preparar eventos para el calendario
        $eventos = $resultados->map(function ($item) {
            // 🟢 Color base por estado / prioridad
            $color = match (true) {
                $item->prioridad === 'premium' => '#F6C90E',   // dorado
                $item->prioridad === 'urgente' => '#E74C3C',   // rojo suave elegante
                $item->estado === 'pendiente'  => '#FFA552',   // naranja suave
                $item->estado === 'en proceso' => '#4A90E2',   // azul profesional
                $item->estado === 'completada' => '#00C49A',   // verde menta
                default => '#E0E0E0',                         // gris neutro
            };

            // 💎 Premium → dorado brillante
            if ($item->prioridad === 'premium') {
                $color = '#FFD700';
            }

            // 🔥 Urgente → rojo agradable
            elseif ($item->prioridad === 'urgente') {
                $color = '#E74C3C';
            }

            // 🧾 Título con cliente + bici
            $titulo = "<b>{$item->bike->user->name}</b><br>{$item->bike->marca} - {$item->bike->nombre}";

            // 🛠️ Añadir texto si hay problema
            if (!empty($item->descripcion_problema) && strtolower(trim($item->descripcion_problema)) !== 'nada') {
                $titulo .= "<br><small style='color:#ffffff; font-weight:600;'>🛠️ Problema para terminar</small>";
            }

            // 🔧 Mostrar estado (pendiente o en proceso)
            if ($item->estado === 'pendiente') {
                $titulo .= "<br><small style='color:#ffffff; font-weight:600;'>⏳ Pendiente</small>";
            } elseif ($item->estado === 'en proceso') {
                $titulo .= "<br><small style='color:#ffffff; font-weight:600;'>🔧 En proceso</small>";
            }

            return [
                'title' => $titulo,
                'start' => $item->fecha_asignada,
                'url'   => route('appointments.show', $item->id),
                'color' => $color,
            ];
        });

        return view('appointments.calendario_asignado', ['eventos' => $eventos]);
    }
}
