<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\LeeTrabajos;
use App\Models\Appointment;
use App\Models\Component;
use App\Models\User;
use App\Models\WhatsAppMessage;
use App\Services\WhatsAppCloudApiService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Throwable;

/**
 * Lo común a las dos pantallas de órdenes: Órdenes (/citas) y Orden taller asignado (/mecanico).
 * Cualquier arreglo hecho aquí vale para las dos.
 */
abstract class OrdenController extends Controller
{
    use LeeTrabajos;

    /** Estados de una orden que sigue en el taller */
    protected const EN_TALLER = ['pendiente', 'en proceso', 'reparacion'];

    public function __construct(protected readonly WhatsAppCloudApiService $whatsAppCloudApiService)
    {
    }

    /** Prefijo de sus rutas y carpeta de sus vistas: 'appointments' o 'mecanico' */
    abstract protected function zona(): string;

    /** Dirección de su listado; solo se vuelve a direcciones que empiecen así */
    abstract protected function urlListado(): string;

    /** Datos extra que se guardan al completar una orden */
    protected function datosAlCompletar(): array
    {
        return [];
    }

    /** Desde una pantalla que se quedó abierta no se cambia una orden que otro ha terminado: nadie vería el cambio */
    private function yaTerminada(Request $request, Appointment $orden)
    {
        return $orden->estado === 'completada'
            ? $this->volverAlListado($request)->with('error', 'Esta orden ya está terminada: los cambios no se han guardado.')
            : null;
    }

    /** Lo que hace cada zona después de completar, aparte del aviso por WhatsApp */
    protected function despuesDeCompletar(Appointment $appointment): void
    {
    }

    /** Origen que queda guardado en el aviso de WhatsApp */
    protected function origenAviso(): string
    {
        return $this->zona() . '.complete';
    }

    private function etiquetaLog(): string
    {
        return '[' . class_basename(static::class) . ']';
    }

    protected function getReturnUrl(Request $request): ?string
    {
        $returnUrl = $request->input('return_url', $request->query('return_url'));

        if (!is_string($returnUrl) || $returnUrl === '') {
            return null;
        }

        return str_starts_with($returnUrl, url($this->urlListado())) ? $returnUrl : null;
    }

    protected function volverAlListado(Request $request)
    {
        $returnUrl = $this->getReturnUrl($request);

        return $returnUrl
            ? redirect()->to($returnUrl)
            : redirect()->route($this->zona() . '.index', $this->buildIndexContextFromRequest($request));
    }

    protected function buildIndexContextFromRequest(Request $request): array
    {
        $context = [
            'page' => $request->input('return_page', $request->query('page')),
            'search' => $request->input('return_search', $request->query('search')),
            'filtro' => $request->input('return_filtro', $request->query('filtro')),
        ];

        return array_filter($context, static fn($value) => $value !== null && $value !== '');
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

            return view($this->zona() . '.confirm', compact(
                'appointment', 'data', 'faltanComponentes', 'mensaje', 'telefono', 'nombre', 'indexContext', 'returnUrl'
            ));
        } catch (\Exception $e) {
            Log::error($this->etiquetaLog() . ' Error en confirmCompletion', [
                'appointment_id' => $appointment->id,
                'error' => $e->getMessage(),
            ]);
            return $this->volverAlListado($request)
                ->with('error', 'Error al cargar los datos de la orden.');
        }
    }

    public function complete(Request $request, Appointment $appointment)
    {
        $request->validate([
            'revisiones' => 'required|array',
            'revisiones.*' => 'exists:components,id',
            'descripcion_revisiones.*' => 'required|string',
            'proxima_revision.*' => 'nullable|date',
            'tipo_fecha.*' => 'required|in:fija,opcional',
        ]);

        if (!in_array($appointment->estado, self::EN_TALLER, true)) {
            return $this->volverAlListado($request)->with('error', $appointment->estado === 'completada'
                ? 'Esta orden ya estaba terminada: no se ha vuelto a avisar al cliente.'
                : 'Esta orden ya no está en el taller.');
        }

        if ($appointment->lineas()->contains(fn ($trabajo) => !$trabajo->checked)) {
            return redirect()->route($this->zona() . '.reparacion.show', array_merge([
                'appointment' => $appointment->id,
                'return_url' => $this->getReturnUrl($request),
            ], $this->buildIndexContextFromRequest($request)))
                ->with('error', 'Todavía no se puede terminar: faltan trabajos por marcar como hechos.');
        }

        DB::beginTransaction();
        try {
            // Se cierra primero: si llegan dos confirmaciones a la vez, solo una sigue adelante
            $cerrada = Appointment::whereKey($appointment->id)
                ->whereIn('estado', self::EN_TALLER)
                ->update(['estado' => 'completada']);

            if (!$cerrada) {
                DB::rollBack();

                return $this->volverAlListado($request)->with('error', 'Esta orden ya estaba terminada: no se ha vuelto a avisar al cliente.');
            }

            foreach ($request->revisiones as $componente_id) {
                $descripcion = $request->descripcion_revisiones[$componente_id] ?? 'Sin descripción';
                $componente  = Component::find($componente_id);

                if ($request->tipo_fecha[$componente_id] === 'fija') {
                    $fecha_proxima = now()->addDays((int) $componente->fecha_revision);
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
            ] + $this->datosAlCompletar());

            DB::commit();

            $this->despuesDeCompletar($appointment);

            try {
                $this->enviarAvisoWhatsAppCompletado($appointment);

                return $this->volverAlListado($request)
                    ->with('success', '✅ Orden terminada. Aviso enviado al cliente por WhatsApp.');
            } catch (Throwable $whatsAppException) {
                Log::warning($this->etiquetaLog() . ' Cita completada pero fallo aviso WhatsApp', [
                    'appointment_id' => $appointment->id,
                    'error' => $whatsAppException->getMessage(),
                ]);

                return $this->volverAlListado($request)
                    ->with('warning', 'Orden terminada, pero no se ha podido enviar el WhatsApp. Avisa tú al cliente.');
            }
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error($this->etiquetaLog() . ' Error al completar cita', [
                'appointment_id' => $appointment->id,
                'error' => $e->getMessage(),
            ]);
            return redirect()->back()->with('error', 'Error al terminar la orden. Inténtalo de nuevo.');
        }
    }

    protected function enviarAvisoWhatsAppCompletado(Appointment $appointment): void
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
                    'source' => $this->origenAviso(),
                ]),
                'sent_at' => now(),
            ]);
        }

        Log::info($this->etiquetaLog() . ' Aviso WhatsApp enviado al completar cita', [
            'appointment_id' => $appointment->id,
            'template_key' => 'aviso_tienda',
            'to_phone' => WhatsAppInboxController::normalizePhone((string) $phone),
        ]);
    }

    protected function resolveConversationTemplateByKey(string $templateKey): ?array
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
        $orden = Appointment::findOrFail($id);
        $campos = ['mano' => 'precio', 'material' => 'precio_material', 'descuento' => 'descuento'];

        // Una orden, al contrario que un presupuesto, no se puede quedar sin trabajos
        $request->validate(
            ['bike_id' => 'required|exists:bikes,id', 'componentes' => 'required|array'] + $this->reglasTrabajos($campos),
            [],
            $this->nombresTrabajos($campos)
        );

        if ($vuelta = $this->yaTerminada($request, $orden)) {
            return $vuelta;
        }

        try {
            DB::transaction(function () use ($request, $orden, $campos) {
                $orden->fill([
                    'bike_id' => $request->bike_id,
                    'prioridad' => $request->prioridad ?: 'normal',
                    'asignacion_taller' => $request->asignacion_taller ?? [],
                    'idprograma' => $request->idprograma,
                    'calendario' => $request->calendario,
                ]);
                $orden->guardarTrabajos($this->leerTrabajos($request, $campos));
            });
        } catch (\Exception $e) {
            Log::error($this->etiquetaLog() . ' Error en updatedos', ['appointment_id' => $id, 'error' => $e->getMessage()]);
            return redirect()->back()->withInput()->with('error', 'Error al actualizar la orden. Inténtalo de nuevo.');
        }

        return $this->volverAlListado($request)
            ->with('success', 'Orden actualizada correctamente.');
    }

    public function edit(Request $request, $id)
    {
        $hasPrecioMaterial = Schema::hasColumn('appointment_component', 'precio_material');

        // Obtener el presupuesto con los datos de la bicicleta y el usuario
        $presupuesto = DB::table('appointments')
            ->leftJoin('bikes', 'appointments.bike_id', '=', 'bikes.id')
            ->leftJoin('users', 'bikes.user_id', '=', 'users.id')
            ->select('appointments.*', 'bikes.id as bike_id', 'bikes.nombre as bike_nombre', 'users.id as cliente_id', 'users.name as user_nombre', 'users.telefono as user_telefono')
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


        $usuariosTaller = User::personal()->orderBy('name')->get(['id', 'name']);

        // Bicicletas del cliente y componentes disponibles
        $bikes = DB::table('bikes')->where('user_id', $presupuesto->cliente_id ?? $presupuesto->user_id)->get();
        $components = DB::table('components')->get();

        $indexContext = $this->buildIndexContextFromRequest($request);
        $returnUrl = $this->getReturnUrl($request);

        return view($this->zona() . '.edit', compact('presupuesto', 'bikes', 'components', 'presupuesto_items', 'usuariosTaller', 'indexContext', 'returnUrl'));
    }

    public function updateEstado(Request $request, Appointment $appointment)
    {
        $nuevoEstado = $request->input('estado');

        // Para terminarla está complete(), que comprueba los trabajos y avisa al cliente
        if (!in_array($nuevoEstado, ['pendiente', 'en proceso'], true)) {
            return redirect()->back()->with('error', 'Estado no válido.');
        }

        // Un listado abierto hace rato no reabre una orden terminada ni empieza un presupuesto sin aprobar
        if (!in_array($appointment->estado, self::EN_TALLER, true)) {
            return $this->volverAlListado($request)
                ->with('error', 'Esta orden ha cambiado mientras tanto y ya no está en el taller.');
        }

        try {
            $appointment->update(['estado' => $nuevoEstado]);

            return $this->volverAlListado($request)
                ->with('success', 'Estado de la orden actualizado.');
        } catch (\Exception $e) {
            Log::error($this->etiquetaLog() . ' Error al actualizar estado', [
                'appointment_id' => $appointment->id,
                'estado' => $nuevoEstado,
                'error' => $e->getMessage(),
            ]);
            return redirect()->back()->with('error', 'Error al actualizar el estado de la orden.');
        }
    }

    public function destroy(Request $request, Appointment $appointment)
    {
        try {
            $esHistorico = $appointment->estado === 'completada';

            DB::transaction(function () use ($appointment) {
                DB::table('appointment_component')->where('appointment_id', $appointment->id)->delete();
                $appointment->delete();
            });

            return $esHistorico
                ? redirect()->route('appointments.historico')->with('success', '✅ Orden eliminada del histórico.')
                : $this->volverAlListado($request)->with('success', '✅ Orden eliminada.');
        } catch (\Exception $e) {
            Log::error($this->etiquetaLog() . ' Error al eliminar cita', [
                'appointment_id' => $appointment->id,
                'error' => $e->getMessage(),
            ]);
            return redirect()->back()->with('error', 'Error al eliminar la orden.');
        }
    }

    /** Terminadas hace poco cuyo aviso de «bici lista» no ha llegado: hay que llamar al cliente */
    protected function sinAvisar()
    {
        $recientes = Appointment::where('estado', 'completada')
            ->where('reparacion_enviado', false)
            ->where('updated_at', '>=', now()->subDays(15))
            ->pluck('id');

        return Appointment::with('bike.user')->whereIn('id', WhatsAppMessage::noEntregados($recientes))->get();
    }

    /**
     * Reparte las órdenes abiertas por días según los minutos que caben en cada uno.
     * Se llama al abrir los listados, así que solo escribe las fechas que cambian.
     */
    protected function recalcularFechasAsignadas(): void
    {
        $minutosPorDia = [1 => 300, 2 => 300, 3 => 300, 4 => 300, 5 => 300, 6 => 200, 7 => 0]; // lunes a domingo

        try {
            $ordenes = DB::table('appointments')
                ->select('id', 'horas_total', 'fecha_fija', 'fecha_asignada', 'calendario')
                ->whereIn('estado', ['pendiente', 'en proceso'])
                ->orderByRaw("CASE WHEN prioridad = 'premium' THEN 0 WHEN prioridad = 'urgente' THEN 1 ELSE 2 END")
                ->orderBy('created_at')
                ->orderBy('id')
                ->get();

            $dia = now()->startOfDay();
            $ocupados = 0;
            $cambios = [];

            foreach ($ordenes as $orden) {
                if ($orden->fecha_fija) {
                    // El día lo eligió el cliente al pedir la cita
                    $fecha = $orden->fecha_asignada ?? $orden->calendario;
                } else {
                    // Lo que no cabe en un día pasa al siguiente; los domingos no se trabaja
                    while ($ocupados >= $minutosPorDia[$dia->dayOfWeekIso]) {
                        $ocupados -= $minutosPorDia[$dia->dayOfWeekIso];
                        $dia->addDay();
                    }

                    $fecha = $dia->toDateString();
                    $ocupados += $orden->horas_total ?: 30;
                }

                if ($fecha && substr($fecha, 0, 10) !== substr((string) $orden->fecha_asignada, 0, 10)) {
                    $cambios[substr($fecha, 0, 10)][] = $orden->id;
                }
            }

            foreach ($cambios as $fecha => $ids) {
                DB::table('appointments')->whereIn('id', $ids)->update(['fecha_asignada' => $fecha]);
            }
        } catch (\Exception $e) {
            Log::error($this->etiquetaLog() . ' Error en recalcularFechasAsignadas', ['error' => $e->getMessage()]);
        }
    }

    public function show(Request $request, $id)
    {
        $hasPrecioMaterial = Schema::hasColumn('appointment_component', 'precio_material');

        $appointmentQuery = DB::table('appointments')
            ->join('bikes', 'appointments.bike_id', '=', 'bikes.id')
            ->leftJoin('appointment_component', 'appointments.id', '=', 'appointment_component.appointment_id')
            ->leftJoin('components', 'appointment_component.componente_id', '=', 'components.id')
            ->leftJoin('users as clientes', 'bikes.user_id', '=', 'clientes.id')
            ->leftJoin('users as mecanicos', 'appointment_component.usuario_taller_id', '=', 'mecanicos.id')
            ->select([
                'appointments.id as appointment_id',
                'appointment_component.checked',
                'clientes.name as cliente_nombre',
                'mecanicos.name as mecanico_nombre',
                'appointments.fecha_asignada as appointment_fecha', // Corregido según tu modelo
                'appointments.estado',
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
        $enTaller = in_array($appointment->first()->estado, self::EN_TALLER, true);

        return view($this->zona() . '.show', compact('appointment', 'indexContext', 'returnUrl', 'enTaller'));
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
                'bikes.marca as bike_marca',
                'users.id as user_id',
                'users.name as user_name',
                'users.email as user_email',
                'users.telefono as user_telefono'
            )
            ->get();

        $phoneSource = (string) (($data->first()->user_telefono ?? '') ?: optional(optional($appointment->bike)->user)->telefono);
        $normalizedPhone = WhatsAppInboxController::normalizePhone($phoneSource);

        $embeddedMessages = $normalizedPhone === '' ? collect() : WhatsAppMessage::conversacion($normalizedPhone)->get();
        $conversationWindow = WhatsAppMessage::ventana($normalizedPhone);

        $indexContext = $this->buildIndexContextFromRequest($request);
        $returnUrl = $this->getReturnUrl($request);

        return view($this->zona() . '.reparacion', compact('appointment', 'data', 'indexContext', 'returnUrl', 'normalizedPhone', 'embeddedMessages', 'conversationWindow'));
    }

    public function updateReparacion(Request $request, Appointment $appointment)
    {
        $request->validate([
            'componentes' => 'array',
            'componentes.*.id' => 'exists:components,id',
            'componentes.*.checked' => 'boolean',
            'kilometros' => 'nullable|numeric|min:0|max:999999',
            'descripcion_problema' => 'nullable|string|max:1000',
        ]);

        if ($vuelta = $this->yaTerminada($request, $appointment)) {
            return $vuelta;
        }

        try {
            $trabajos = DB::table('appointment_component')->where('appointment_id', $appointment->id)->get();

            foreach ($request->input('componentes', []) as $component) {
                $hecho = !empty($component['checked']);

                // Lo que aquí no se ha tocado se deja: otro ha podido marcarlo con esta pantalla abierta
                if (isset($component['antes']) && $hecho === (bool) $component['antes']) {
                    continue;
                }

                // Solo los que cambian: así cada trabajo conserva el mecánico que lo hizo
                $cambian = $trabajos
                    ->where('componente_id', $component['id'] ?? null)
                    ->filter(fn ($trabajo) => (bool) $trabajo->checked !== $hecho)
                    ->pluck('id');

                if ($cambian->isNotEmpty()) {
                    DB::table('appointment_component')->whereIn('id', $cambian)->update([
                        'checked' => $hecho,
                        'usuario_taller_id' => $hecho ? auth()->id() : null,
                        'updated_at' => now(),
                    ]);
                }
            }

            $appointment->update(['tiempo_reparacion' => $appointment->minutosPorHacer()]);

            if ($request->filled('kilometros')) {
                $appointment->bike->update(['kilometros' => (int) $request->input('kilometros')]);
            }

            // La incidencia, igual: sin cambios aquí, no se pisa la que haya escrito otro
            $descripcion = $request->input('descripcion_problema');
            $sinTocar = $request->has('incidencia_antes') && $descripcion === $request->input('incidencia_antes');

            if ($request->has('descripcion_problema') && !$sinTocar) {
                $appointment->update(['descripcion_problema' => strtolower(trim((string) $descripcion)) === 'nada' ? null : $descripcion]);
            }

            return $this->volverAlListado($request)
                ->with('success', 'Reparación actualizada exitosamente.');
        } catch (\Exception $e) {
            Log::error($this->etiquetaLog() . ' Error en updateReparacion', [
                'appointment_id' => $appointment->id,
                'error' => $e->getMessage(),
            ]);
            return redirect()->back()->with('error', 'Error al actualizar la reparación. Inténtalo de nuevo.');
        }
    }
}
