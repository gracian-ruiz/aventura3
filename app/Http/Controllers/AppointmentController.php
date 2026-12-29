<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\WhatsAppMessage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class AppointmentController extends OrdenController
{
    protected function zona(): string
    {
        return 'appointments';
    }

    protected function urlListado(): string
    {
        return '/citas';
    }

    protected function datosAlCompletar(): array
    {
        return ['calendario' => null];
    }

    protected function despuesDeCompletar(Appointment $appointment): void
    {
        // Enviar correo fuera de la transacción para no revertir si falla el mail
        try {
            $correoController = new EnviarCorreosController();
            $correoController->enviarCompletado($appointment->id);
        } catch (\Exception $mailEx) {
            Log::warning('[AppointmentController] Cita completada pero fallo al enviar correo', [
                'appointment_id' => $appointment->id,
                'error' => $mailEx->getMessage(),
            ]);
        }
    }

    protected function origenAviso(): string
    {
        return 'appointment.complete';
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

        return view('appointments.index', compact('appointments', 'search', 'filtro') + ['sinAvisar' => $this->sinAvisar()]);
    }

    public function historico(Request $request)
    {
        $search = $request->input('search');

        $completedAppointments = Appointment::with('bike.user', 'componentes')
            ->where('estado', 'completada')
            ->buscar($search)
            ->orderBy('updated_at', 'desc')
            ->paginate(10)
            ->appends(['search' => $search]);

        $noEntregados = WhatsAppMessage::noEntregados($completedAppointments->pluck('id'));

        return view('appointments.historico', compact('completedAppointments', 'search', 'noEntregados'));
    }

    public function calendariocitas()
    {
        try {
            $hoy = now()->toDateString();

            DB::table('appointments')
                ->whereNotNull('calendario')
                ->whereIn('estado', Appointment::ABIERTAS)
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
                ->whereIn('appointments.estado', Appointment::ABIERTAS)
                ->get();

            $eventos = $resultados->map(function ($item) {
                $color = match ($item->estado) {
                    'pendiente'  => '#facc15',
                    'en proceso' => '#60a5fa',
                    default      => '#a1a1aa',
                };

                $titulo = '<b>' . e($item->usuario) . '</b><br>' . e("{$item->bike_marca} - {$item->bike_nombre}");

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
        if (!in_array($appointment->estado, self::EN_TALLER, true)) {
            return $this->volverAlListado($request)
                ->with('error', 'Esta orden ha cambiado mientras tanto y ya no está en el taller.');
        }

        $appointment->update(['estado' => 'presupuesto']);

        return $this->volverAlListado($request)
            ->with('success', '✅ La orden ha vuelto a Presupuestos.');
    }

    /** Se le ha avisado por otro medio: deja de salir en la lista de clientes a los que llamar */
    public function avisado(Appointment $appointment)
    {
        $appointment->timestamps = false; // en el histórico, la fecha sigue siendo la del día que se terminó
        $appointment->update(['reparacion_enviado' => true]);

        return back()->with('success', 'Apuntado: el cliente ya está avisado.');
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
            $titulo = '<b>' . e($item->bike?->user?->name ?? 'Sin cliente') . '</b><br>' . e(trim("{$item->bike?->marca} {$item->bike?->nombre}") ?: 'Sin bicicleta');

            // 🛠️ Añadir texto si hay problema
            if (!empty($item->descripcion_problema) && strtolower(trim($item->descripcion_problema)) !== 'nada') {
                $titulo .= "<br><small style='font-weight:600;'>🛠️ Problema para terminar</small>";
            }

            // 🔧 Mostrar estado (pendiente o en proceso)
            if ($item->estado === 'pendiente') {
                $titulo .= "<br><small style='font-weight:600;'>⏳ Pendiente</small>";
            } elseif ($item->estado === 'en proceso') {
                $titulo .= "<br><small style='font-weight:600;'>🔧 En proceso</small>";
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
