<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Http\Controllers\Concerns\LeeTrabajos;
use App\Models\User;
use App\Models\Component;
use App\Models\Bike;
use App\Models\WhatsAppMessage;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use App\Models\Appointment;
use Symfony\Component\HttpKernel\Exception\HttpException;

class PresupuestoController extends Controller
{
    use LeeTrabajos;

    /** Los que salen en el listado: sin responder o rechazados. Aprobados pasan a Órdenes */
    private const EN_LISTADO = ['presupuesto', 'vacia', 'denegado'];

    private const YA_NO_ESTA = 'Este presupuesto ya no está en la lista: se ha aprobado o eliminado antes.';

    private function buildIndexContextFromRequest(Request $request): array
    {
        $context = [
            'page' => $request->input('return_page', $request->query('page')),
            'search' => $request->input('return_search', $request->query('search')),
            'origen' => $request->input('return_origen', $request->query('origen')),
            'prioridad' => $request->input('return_prioridad', $request->query('prioridad')),
        ];

        return array_filter($context, static fn($value) => $value !== null && $value !== '');
    }

public function index(Request $request)
{
    $search = $request->input('search');
    $filtroOrigen = $request->input('origen'); // 'web' o 'tienda'
    $filtroPrioridad = $request->input('prioridad'); // 'premium', 'urgente', 'normal'

    $presupuestos = DB::table('appointments')
        ->leftJoin('bikes', 'appointments.bike_id', '=', 'bikes.id')
        ->leftJoin('users', 'bikes.user_id', '=', 'users.id')
        ->select(
            'appointments.*',
            'bikes.nombre as bike_nombre',
            'bikes.marca as bike_marca',
            'users.name as user_nombre',
            'users.role as user_role',
            'users.telefono as user_telefono',
            'users.email as user_email'
        )
        ->whereIn('appointments.estado', self::EN_LISTADO)
        // El mismo buscador que en Órdenes: cliente, teléfono, bici, trabajo o ID del programa
        ->when($search, fn ($query) => $query->whereIn('appointments.id', Appointment::buscar($search)->select('id')))
        // 🔹 Filtro por origen (web/tienda)
        ->when($filtroOrigen === 'web', function ($query) {
            $query->where('appointments.web', 1);
        })
        ->when($filtroOrigen === 'tienda', function ($query) {
            $query->where('appointments.web', 0);
        })
        // 🔹 Filtro por prioridad
        ->when($filtroPrioridad, function ($query, $filtroPrioridad) {
            $query->where('appointments.prioridad', $filtroPrioridad);
        })
        ->orderByRaw('
            CASE 
                WHEN appointments.prioridad = "premium" AND appointments.web = 1 THEN 0
                WHEN appointments.prioridad = "premium" THEN 1
                WHEN appointments.prioridad = "urgente" THEN 2
                ELSE 3
            END
        ')
        ->orderBy('appointments.created_at', 'asc')
        ->paginate(10)
        ->appends([
            'search' => $search,
            'origen' => $filtroOrigen,
            'prioridad' => $filtroPrioridad
        ]);

    $noEntregados = WhatsAppMessage::noEntregados($presupuestos->pluck('id'));

    return view('presupuestos.index', compact('presupuestos', 'search', 'filtroOrigen', 'filtroPrioridad', 'noEntregados'));
}


    public function create($userId)
    {
        $user = User::findOrFail($userId);
        $bikes = Bike::where('user_id', $userId)->get();
        $components = Component::all();

        $talleristas = User::personal()->orderBy('name')->get();

        return view('presupuestos.create', compact('user', 'bikes', 'components', 'talleristas'));
    }



    public function store(Request $request)
    {
        $campos = ['mano' => 'precios', 'material' => 'precio_materiales', 'descuento' => 'descuentos'];

        $request->validate(
            ['bike_id' => 'required|exists:bikes,id'] + $this->reglasTrabajos($campos),
            [],
            $this->nombresTrabajos($campos)
        );

        $trabajos = $this->leerTrabajos($request, $campos);

        try {
            $presupuesto = DB::transaction(function () use ($request, $trabajos) {
                $presupuesto = Appointment::create([
                    'bike_id' => $request->bike_id,
                    'user_id' => Bike::findOrFail($request->bike_id)->user_id,
                    'token_presupuesto' => Str::random(64),
                    'prioridad' => $request->prioridad ?: 'normal',
                    'estimacion_reparacion' => '',
                    'estado' => $trabajos ? 'presupuesto' : 'vacia',
                    'asignacion_taller' => $request->asignacion_taller ?? [],
                    'idprograma' => $request->idprograma,
                    'calendario' => $request->calendario,
                ]);
                $presupuesto->guardarTrabajos($trabajos);

                return $presupuesto;
            });
        } catch (\Exception $e) {
            Log::error('[PresupuestoController] Error al crear presupuesto', [
                'bike_id' => $request->bike_id,
                'error' => $e->getMessage(),
            ]);
            return redirect()->back()->withInput()->with('error', 'Error al guardar el presupuesto. Inténtalo de nuevo.');
        }

        return redirect()->route('presupuestos.factura', ['id' => $presupuesto->id])
            ->with('success', 'Presupuesto guardado correctamente.');
    }

    public function factura(Request $request, $id)
    {
        // Obtener el presupuesto con la bicicleta y el usuario
        $presupuesto = DB::table('appointments')
            ->join('bikes', 'appointments.bike_id', '=', 'bikes.id')
            ->join('users', 'bikes.user_id', '=', 'users.id')
            ->where('appointments.id', $id)
            ->select(
                'appointments.*',
                'bikes.id as bicicleta_id',
                'bikes.nombre as bicicleta_nombre',
                'bikes.marca as bicicleta_marca',
                'users.id as usuario_id',
                'users.name as usuario_nombre',
                'users.email as usuario_email',
                'users.telefono as usuario_telefono'
            )
            ->first();

        if (!$presupuesto) {
            abort(404, 'Presupuesto no encontrado');
        }

        // Obtener los ítems del presupuesto
        $items = DB::table('appointment_component')
            ->join('components', 'appointment_component.componente_id', '=', 'components.id')
            ->where('appointment_component.appointment_id', $id)
            ->select([
                'appointment_component.*',
                'components.nombre as componente_nombre'
            ])
            ->get();

        $iva = 21;

        // Construcción del link con token
        $presupuestoId = $presupuesto->id;
        $presupuestoModel = Appointment::query()->find($presupuestoId);
        $presupuestoToken = $presupuestoModel?->token_presupuesto ?? $presupuesto->token_presupuesto ?? '';
        $presupuestoUrl = $presupuestoModel?->confirmationUrl()
            ?? Appointment::buildConfirmationUrl($presupuestoId, $presupuestoToken);

        // Crear el mensaje para enviar al cliente
        $mensaje = "📄 ¡Hola {$presupuesto->usuario_nombre}! Te escribo de Aventura Bike, te envío el presupuesto para arreglar tu bicicleta '{$presupuesto->bicicleta_nombre}'.\n\n"
            . "📎 Adjuntamos el PDF con los detalles.\n\n"
            . "🔗 Puedes confirmar el presupuesto pinchando aquí: si no estás de acuerdo dime qué quieres que hagamos y te mando nuevo presupuesto. Gracias: {$presupuestoUrl}";

        $indexContext = $this->buildIndexContextFromRequest($request);

        $normalizedPhone = WhatsAppInboxController::normalizePhone((string) $presupuesto->usuario_telefono);
        $embeddedMessages = $normalizedPhone === '' ? collect() : WhatsAppMessage::conversacion($normalizedPhone)->get();
        $conversationWindow = WhatsAppMessage::ventana($normalizedPhone);
        $noEntregado = WhatsAppMessage::noEntregados([$presupuesto->id])->isNotEmpty();
        $enListado = in_array($presupuesto->estado, self::EN_LISTADO, true);

        return view('presupuestos.factura', compact('presupuesto', 'items', 'iva', 'mensaje', 'indexContext', 'normalizedPhone', 'embeddedMessages', 'conversationWindow', 'noEntregado', 'enListado'));
    }

    public function descargarPDF($presupuestoId)
    {
        try {
            $presupuesto = DB::table('appointments')
                ->join('bikes', 'appointments.bike_id', '=', 'bikes.id')
                ->join('users', 'bikes.user_id', '=', 'users.id')
                ->where('appointments.id', $presupuestoId)
                ->select('appointments.*', 'bikes.nombre as bicicleta_nombre', 'bikes.marca as marca', 'users.name as usuario_nombre')
                ->first();

            if (!$presupuesto) {
                abort(404, 'Presupuesto no encontrado');
            }

            $items = DB::table('appointment_component')
                ->join('components', 'appointment_component.componente_id', '=', 'components.id')
                ->where('appointment_component.appointment_id', $presupuestoId)
                ->select('appointment_component.*', 'components.nombre as componente_nombre')
                ->get();

            $limpiarNombre  = fn($texto) => preg_replace('/[^A-Za-z0-9_\-]/', '_', $texto);
            $usuarioLimpio  = $limpiarNombre($presupuesto->usuario_nombre);
            $bicicletaLimpia = $limpiarNombre($presupuesto->bicicleta_nombre);
            $fecha          = date('Y-m-d', strtotime($presupuesto->created_at));
            $nombreArchivo  = "Presupuesto_{$usuarioLimpio}_{$bicicletaLimpia}_{$fecha}.pdf";

            $pdf = Pdf::loadView('pdf.presupuesto', compact('presupuesto', 'items'));

            DB::table('appointments')
                ->where('id', $presupuestoId)
                ->update(['presupuesto_enviado' => true]);

            return $pdf->download($nombreArchivo);
        } catch (HttpException $e) {
            throw $e;
        } catch (\Exception $e) {
            Log::error('[PresupuestoController] Error en descargarPDF', [
                'presupuesto_id' => $presupuestoId,
                'error'          => $e->getMessage(),
            ]);
            return redirect()->back()->with('error', 'Error al generar el PDF.');
        }
    }

    public function descargarPDFPublico(Request $request, $presupuestoId)
    {
        $token = (string) $request->query('token', '');

        // Sin código no se abre: las citas pedidas por la web no lo tienen
        abort_if($token === '', 403, 'Este enlace no es válido o el presupuesto ya no existe.');

        try {
            $presupuesto = DB::table('appointments')
                ->join('bikes', 'appointments.bike_id', '=', 'bikes.id')
                ->join('users', 'bikes.user_id', '=', 'users.id')
                ->where('appointments.id', $presupuestoId)
                ->where('appointments.token_presupuesto', $token)
                ->select('appointments.*', 'bikes.nombre as bicicleta_nombre', 'bikes.marca as marca', 'users.name as usuario_nombre')
                ->first();

            if (!$presupuesto) {
                Log::warning('[PresupuestoController] PDF publico no autorizado', [
                    'presupuesto_id' => $presupuestoId,
                ]);

                abort(403, 'Este enlace no es válido o el presupuesto ya no existe.');
            }

            $items = DB::table('appointment_component')
                ->join('components', 'appointment_component.componente_id', '=', 'components.id')
                ->where('appointment_component.appointment_id', $presupuestoId)
                ->select('appointment_component.*', 'components.nombre as componente_nombre')
                ->get();

            $limpiarNombre = fn($texto) => preg_replace('/[^A-Za-z0-9_\-]/', '_', $texto);
            $usuarioLimpio = $limpiarNombre($presupuesto->usuario_nombre);
            $bicicletaLimpia = $limpiarNombre($presupuesto->bicicleta_nombre);
            $fecha = date('Y-m-d', strtotime($presupuesto->created_at));
            $nombreArchivo = "Presupuesto_{$usuarioLimpio}_{$bicicletaLimpia}_{$fecha}.pdf";

            Log::info('[PresupuestoController] Generando PDF publico para WhatsApp', [
                'presupuesto_id' => $presupuestoId,
                'items_count' => $items->count(),
            ]);

            $pdf = Pdf::loadView('pdf.presupuesto', compact('presupuesto', 'items'));

            return response($pdf->output(), 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'inline; filename="' . $nombreArchivo . '"',
                'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
                'Pragma' => 'no-cache',
                'Expires' => '0',
            ]);
        } catch (HttpException $e) {
            throw $e;
        } catch (\Exception $e) {
            Log::error('[PresupuestoController] Error en descargarPDFPublico', [
                'presupuesto_id' => $presupuestoId,
                'error' => $e->getMessage(),
            ]);

            abort(500, 'Error al generar el PDF público.');
        }
    }

    public function edit($id)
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
                'appointment_component.total_precio', // Ahora obtenemos el precio del presupuesto_item
                'appointment_component.horas_trabajo', // Ahora obtenemos las horas de trabajo editadas
                'components.nombre as componente_nombre',
                'appointment_component.descuento',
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

        return view('presupuestos.edit', compact('presupuesto', 'bikes', 'components', 'presupuesto_items', 'usuariosTaller'));
    }



    public function update(Request $request, $id)
    {
        $presupuesto = Appointment::findOrFail($id);
        $campos = ['mano' => 'precio', 'material' => 'precio_material', 'descuento' => 'descuento'];

        $request->validate(
            ['bike_id' => 'required|exists:bikes,id'] + $this->reglasTrabajos($campos),
            [],
            $this->nombresTrabajos($campos)
        );

        $trabajos = $this->leerTrabajos($request, $campos);
        $aprobado = !in_array($presupuesto->estado, self::EN_LISTADO, true);

        // Mientras se editaba se ha podido aprobar, e incluso terminar
        if ($presupuesto->estado === 'completada') {
            return redirect()->route('presupuestos.index', $this->buildIndexContextFromRequest($request))
                ->with('error', 'Este trabajo ya está terminado: los cambios no se han guardado.');
        }

        try {
            DB::transaction(function () use ($request, $presupuesto, $trabajos) {
                $presupuesto->fill([
                    'bike_id' => $request->bike_id,
                    'prioridad' => $request->prioridad ?: 'normal',
                    'asignacion_taller' => $request->asignacion_taller ?? [],
                    'idprograma' => $request->idprograma,
                    'calendario' => $request->calendario,
                ]);

                // Uno que se guardó sin trabajos, o que se había denegado, queda por enviar al cambiarlo
                if (in_array($presupuesto->estado, ['vacia', 'denegado'], true) && $trabajos) {
                    $presupuesto->estado = 'presupuesto';
                    $presupuesto->presupuesto_enviado = false;
                }

                $presupuesto->guardarTrabajos($trabajos);
            });
        } catch (\Exception $e) {
            Log::error('[PresupuestoController] Error en update', [
                'presupuesto_id' => $id,
                'error'          => $e->getMessage(),
            ]);
            return redirect()->back()->withInput()->with('error', 'Error al actualizar el presupuesto. Inténtalo de nuevo.');
        }

        [$tipo, $mensaje] = $aprobado
            ? ['warning', 'Cambios guardados, pero este presupuesto ya estaba aprobado: está en Órdenes. Si ha cambiado el precio, avisa al cliente.']
            : ['success', 'Presupuesto actualizado correctamente.'];

        return redirect()->route('presupuestos.index', $this->buildIndexContextFromRequest($request))
            ->with($tipo, $mensaje);
    }

    /** Aprobar o denegar desde el listado del taller */
    public function actualizarEstado(Request $request, $id)
    {
        $request->validate(['estado' => 'required|in:aprobado,denegado']);

        $aprobado = $request->estado === 'aprobado';

        // Solo lo que sigue siendo presupuesto: un listado abierto hace rato no devuelve
        // al principio una orden que ya está en marcha. Uno denegado sí se puede aprobar.
        $guardado = Appointment::whereKey($id)
            ->whereIn('estado', self::EN_LISTADO)
            ->update(['estado' => $aprobado ? 'pendiente' : 'denegado']);

        [$tipo, $mensaje] = match (true) {
            !$guardado => ['error', self::YA_NO_ESTA],
            $aprobado => ['success', 'Presupuesto aprobado. Ya está en Órdenes.'],
            default => ['success', 'Presupuesto denegado.'],
        };

        return redirect()->route('presupuestos.index', $this->buildIndexContextFromRequest($request))
            ->with($tipo, $mensaje);
    }

    /** Página que abre el cliente desde el enlace del WhatsApp o del correo */
    public function confirmarPresupuesto(Request $request, $presupuestoId)
    {
        $presupuesto = Appointment::porEnlace($presupuestoId, $request->query('token'));

        if (!$presupuesto) {
            return $this->enlaceNoValido();
        }

        if (!in_array($presupuesto->estado, Appointment::SIN_RESPONDER, true)) {
            return $this->paginaRespuesta($presupuesto, true);
        }

        return view('presupuestos.confirmacion', [
            'presupuesto' => $presupuesto,
            'lineas' => $presupuesto->lineas(),
        ]);
    }

    public function procesarConfirmacion(Request $request, $presupuestoId)
    {
        $presupuesto = Appointment::porEnlace($presupuestoId, $request->query('token'));

        if (!$presupuesto) {
            return $this->enlaceNoValido();
        }

        $accion = $request->input('accion');

        if (!in_array($accion, ['aprobado', 'denegado'], true) || $presupuesto->lineas()->isEmpty()) {
            return redirect()->route('presupuesto.confirmar', [
                'presupuestoId' => $presupuesto->id,
                'token' => $presupuesto->token_presupuesto,
            ]);
        }

        $yaRespondido = !$presupuesto->responder($accion === 'aprobado');

        return $this->paginaRespuesta($presupuesto, $yaRespondido);
    }

    private function enlaceNoValido()
    {
        return response()->view('presupuestos.error', [
            'mensaje' => 'Este enlace no es válido o el presupuesto ya no existe.',
        ], 403);
    }

    /** Lo que ve el cliente después de responder, o al volver a abrir un enlace ya respondido */
    private function paginaRespuesta(Appointment $presupuesto, bool $yaRespondido)
    {
        if ($presupuesto->estado === 'denegado') {
            return view('presupuestos.denegada', compact('presupuesto', 'yaRespondido'));
        }

        return view('presupuestos.aprobada', compact('presupuesto', 'yaRespondido'));
    }

    public function destroy(Request $request, $id)
    {
        try {
            // Solo si sigue siendo un presupuesto: si el cliente ya lo ha aceptado, es una orden del taller
            $eliminado = DB::transaction(function () use ($id) {
                $presupuesto = Appointment::whereIn('estado', self::EN_LISTADO)->lockForUpdate()->find($id);

                if (!$presupuesto) {
                    return false;
                }

                DB::table('appointment_component')->where('appointment_id', $id)->delete();

                return $presupuesto->delete();
            });

            [$tipo, $mensaje] = $eliminado
                ? ['success', 'Presupuesto eliminado correctamente.']
                : ['error', self::YA_NO_ESTA];

            return redirect()->route('presupuestos.index', $this->buildIndexContextFromRequest($request))
                ->with($tipo, $mensaje);
        } catch (\Exception $e) {
            Log::error('[PresupuestoController] Error en destroy', [
                'presupuesto_id' => $id,
                'error'          => $e->getMessage(),
            ]);
            return redirect()->route('presupuestos.index', $this->buildIndexContextFromRequest($request))
                ->with('error', 'No se ha podido eliminar el presupuesto. Inténtalo de nuevo.');
        }
    }
}
