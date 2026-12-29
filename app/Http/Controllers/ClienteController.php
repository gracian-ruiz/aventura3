<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Bike;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Barryvdh\DomPDF\Facade\Pdf;

class ClienteController extends Controller
{
    /**
     * Mostrar el perfil del cliente autenticado con sus bicicletas.
     */
    public function perfil()
    {
        $user = Auth::user();

        // De cada bici interesa la última cita; las rechazadas no se enseñan
        $bikes = Bike::where('user_id', $user->id)
            ->with(['appointments' => fn ($q) => $q
                ->whereIn('estado', ['presupuesto', 'pendiente', 'en proceso', 'reparacion', 'completada'])
                ->withCount('componentes')
                ->orderByDesc('id')])
            ->get();

        // (limit() dentro de with() dejaría una para todas las bicis)
        $bikes->each(fn ($bike) => $bike->setRelation('cita', $bike->appointments->first()));

        return view('cliente.perfil', compact('user', 'bikes'));
    }



    /**
     * Mostrar las revisiones de una bicicleta específica del cliente autenticado.
     */
    public function revisiones($bike_id)
    {
        // Obtener la bicicleta que pertenece al cliente autenticado
        $bike = Bike::where('id', $bike_id)
            ->where('user_id', Auth::id()) // seguridad: solo sus propias bicis
            ->firstOrFail();

        $revisiones = $bike->revisions()->with('componente')->latest('fecha_revision')->get();

        return view('cliente.revisiones', compact('bike', 'revisiones'));
    }

    // 🔹 Mostrar historial (todas las reparaciones de su bicicleta)
    public function historial($bike_id)
    {
        $bike = Bike::where('id', $bike_id)
            ->where('user_id', Auth::id())
            ->firstOrFail();

        $historial = Appointment::with('componentes')
            ->where('bike_id', $bike->id)
            ->orderByDesc('id')
            ->get();

        return view('cliente.historial', compact('bike', 'historial'));
    }

    /** Cita de una de sus bicis; las de otros clientes no se pueden abrir */
    private function miCita($appointment_id): Appointment
    {
        $appointment = Appointment::with('bike')->findOrFail($appointment_id);

        abort_unless($appointment->bike?->user_id === Auth::id(), 403, 'Esta cita no es de una de tus bicicletas.');

        return $appointment;
    }

    // 🔹 Mostrar reparación completa (igual que en showReparacion del taller)
    public function reparacionCompleta($appointment_id)
    {
        $appointment = $this->miCita($appointment_id);

        return view('cliente.reparacion_completa', [
            'appointment' => $appointment,
            'lineas' => $appointment->lineas(),
        ]);
    }

    public function cita($bike_id)
    {
        $bike = Bike::where('id', $bike_id)
            ->where('user_id', Auth::id()) // seguridad: solo sus bicis
            ->firstOrFail();

        $fechasDisponibles = $this->fechasParaCita();

        return view('cliente.cita', compact('bike', 'fechasDisponibles'));
    }

    /**
     * Días que se pueden elegir al pedir cita: los premium desde hoy y el resto
     * dos días después de lo último que el taller tiene repartido. Nunca domingos.
     *
     * @return string[]
     */
    private function fechasParaCita(): array
    {
        if (Auth::user()->isPremium()) {
            $fecha = now()->startOfDay();
            $dias = 30;
        } else {
            // Los días que eligió otro cliente no cuentan: solo el reparto automático
            $ultima = Appointment::whereIn('estado', ['pendiente', 'en proceso'])
                ->where('fecha_fija', false)
                ->max('fecha_asignada');
            $fecha = now()->startOfDay()->max($ultima ?? now()->startOfDay())->addDays(2);
            $dias = 14;
        }

        return collect(range(0, $dias - 1))
            ->map(fn ($i) => $fecha->copy()->addDays($i))
            ->reject(fn ($dia) => $dia->isSunday())
            ->map(fn ($dia) => $dia->toDateString())
            ->values()
            ->all();
    }

    public function guardarCita(Request $request)
    {
        $request->validate([
            'bike_id' => ['required', Rule::exists('bikes', 'id')->where('user_id', Auth::id())],
            'fecha' => ['required', Rule::in($this->fechasParaCita())],
            'descripcion_problema' => 'required|string|max:1000',
        ], [
            'bike_id.*' => 'Esa bicicleta no está en tu perfil.',
            'fecha.in' => 'Ese día ya no está disponible. Elige otro de la lista.',
        ], [
            'descripcion_problema' => 'descripción del problema',
        ]);

        Appointment::create([
            'bike_id' => $request->bike_id,
            'user_id' => Auth::id(),
            'descripcion_cliente' => $request->descripcion_problema,
            'estado' => 'presupuesto',
            'prioridad' => Auth::user()->isPremium() ? 'premium' : 'normal',
            'estimacion_reparacion' => 0,
            'calendario' => $request->fecha,
            'fecha_fija' => true,
            'web' => true, // 🌐 Marca que viene desde la web (cliente)
        ]);

        $fechaElegida = \Carbon\Carbon::parse($request->fecha)->format('d/m/Y');
        return redirect()->route('cliente.perfil')->with('success', '✅ Cita creada correctamente para el día ' . $fechaElegida . '.');
    }

    public function verPresupuesto($appointment_id)
    {
        $appointment = $this->miCita($appointment_id);

        return view('cliente.presupuesto', [
            'appointment' => $appointment,
            'lineas' => $appointment->lineas(),
            'porResponder' => in_array($appointment->estado, Appointment::SIN_RESPONDER, true),
        ]);
    }

    public function aprobarPresupuesto($appointment_id)
    {
        return $this->responderPresupuesto($appointment_id, true);
    }

    public function denegarPresupuesto($appointment_id)
    {
        return $this->responderPresupuesto($appointment_id, false);
    }

    private function responderPresupuesto($appointment_id, bool $acepta)
    {
        $appointment = $this->miCita($appointment_id);

        if ($appointment->lineas()->isEmpty()) {
            return redirect()->route('cliente.presupuesto', $appointment->id)
                ->with('error', 'El taller todavía no ha preparado este presupuesto.');
        }

        // Si ya estaba respondido o en el taller, se queda como está
        if (!$appointment->responder($acepta)) {
            return redirect()->route('cliente.perfil')
                ->with('error', 'Este presupuesto ya estaba respondido. Si quieres cambiar algo, llama al taller.');
        }

        return redirect()->route('cliente.perfil')->with('success', $acepta
            ? '✅ Presupuesto aprobado. Tu bicicleta entrará en reparación próximamente.'
            : 'Presupuesto rechazado. La cita queda cancelada.');
    }

    public function descargarPresupuestoPDF($appointment_id)
    {
        $this->miCita($appointment_id);

        // Obtener los datos igual que en el presupuesto del taller
        $presupuesto = DB::table('appointments')
            ->join('bikes', 'appointments.bike_id', '=', 'bikes.id')
            ->join('users', 'bikes.user_id', '=', 'users.id')
            ->where('appointments.id', $appointment_id)
            ->select('appointments.*', 'bikes.nombre as bicicleta_nombre', 'bikes.marca as marca', 'users.name as usuario_nombre')
            ->first();

        $items = DB::table('appointment_component')
            ->join('components', 'appointment_component.componente_id', '=', 'components.id')
            ->where('appointment_component.appointment_id', $appointment_id)
            ->select('appointment_component.*', 'components.nombre as componente_nombre')
            ->get();

        if (!$presupuesto) {
            abort(404, 'Presupuesto no encontrado');
        }

        // Función para limpiar nombres de archivo
        $limpiarNombre = fn($texto) => preg_replace('/[^A-Za-z0-9_\-]/', '_', $texto);

        $usuarioLimpio = $limpiarNombre($presupuesto->usuario_nombre);
        $bicicletaLimpia = $limpiarNombre($presupuesto->bicicleta_nombre);
        $fecha = date('Y-m-d', strtotime($presupuesto->created_at));

        $nombreArchivo = "Presupuesto_{$usuarioLimpio}_{$bicicletaLimpia}_{$fecha}.pdf";

        $pdf = Pdf::loadView('pdf.presupuesto', compact('presupuesto', 'items'));

        return $pdf->download($nombreArchivo);
    }
}
