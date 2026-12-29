<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Carbon\Carbon;
use App\Models\Appointment;
use App\Mail\PresupuestoMail;
use App\Mail\CitaCompletadaMail;
use App\Mail\RecordatorioRevisionMail;
use App\Models\Revision;
use Illuminate\Support\Facades\Log;


class EnviarCorreosController extends Controller
{
    public function enviarPresupuestoCorreo($id)
    {
        // Obtener el presupuesto

        $presupuesto = DB::table('appointments')
            ->join('bikes', 'appointments.bike_id', '=', 'bikes.id')
            ->join('users', 'bikes.user_id', '=', 'users.id')
            ->where('appointments.id', $id)
            ->select(
                'appointments.*',
                'bikes.nombre as bicicleta_nombre',
                'bikes.marca as marca',
                'users.name as usuario_nombre',
                'users.email as usuario_email'
            )
            ->first();


        if (!$presupuesto) {
            return redirect()->back()->with('error', 'Presupuesto no encontrado');
        }

        // Obtener los items del presupuesto
        $items = DB::table('appointment_component')
            ->join('components', 'appointment_component.componente_id', '=', 'components.id')
            ->where('appointment_component.appointment_id', $id)
            ->select('appointment_component.*', 'components.nombre as componente_nombre')
            ->get();

        if (blank($presupuesto->usuario_email)) {
            return redirect()->back()->with('error', 'Este cliente no tiene correo electrónico.');
        }

        try {
            Mail::to($presupuesto->usuario_email)
                ->send(new PresupuestoMail($presupuesto, $items));
        } catch (\Throwable $e) {
            Log::error('[EnviarCorreosController] No se pudo enviar el presupuesto', [
                'presupuesto_id' => $id,
                'error' => $e->getMessage(),
            ]);

            return redirect()->back()->with('error', 'No se ha podido enviar el correo. Inténtalo de nuevo en unos minutos.');
        }

        Appointment::marcarEnviado($id);

        return redirect()->back()->with('success', "📧 Presupuesto enviado a {$presupuesto->usuario_email}.");
    }

    public function enviarRecordatorios(): int
    {
        $enviados = 0;
        $hoy = now()->toDateString(); // Europe/Madrid si lo tienes en config

        // 1) Filtra en BD: solo candidatas de HOY
        $ids = DB::table('revisions as r')
            ->join('components as c', 'r.componente_id', '=', 'c.id')
            ->where('r.enviado', false)
            ->whereNotNull('r.proxima_revision')
            ->whereBetween('c.fecha_preaviso', [0, 60]) // 0..60 días de preaviso
            ->where(function ($q) {
                $q->whereNull('r.descripcion')
                    ->orWhereRaw('LOWER(r.descripcion) NOT LIKE ?', ['%material%']); // excluir "material"
            })
            // Día de aviso = HOY  ⇔  DATEDIFF(proxima_revision, HOY) = fecha_preaviso
            ->whereRaw('DATEDIFF(r.proxima_revision, ?) = c.fecha_preaviso', [$hoy])
            ->pluck('r.id');

        if ($ids->isEmpty()) {
            return 0;
        }

        // 2) Carga modelos + relaciones SOLO de esos IDs
        $revisiones = \App\Models\Revision::with(['componente', 'bike.user'])
            ->whereIn('id', $ids)
            ->get();

        // 3) Envía y marca "enviado" de forma atómica
        foreach ($revisiones as $revision) {
            $email = data_get($revision, 'bike.user.email');
            if (!$email) continue;

            Mail::to($email)->send(new \App\Mail\RecordatorioRevisionMail($revision));

            $updated = \App\Models\Revision::whereKey($revision->id)
                ->where('enviado', false)
                ->update(['enviado' => true, 'updated_at' => now()]);

            if ($updated) {
                $enviados++;
            }
        }

        return $enviados;
    }
    public function enviarCompletado($id): void
    {
        $appointment = Appointment::with('bike.user')->findOrFail($id);

        $cliente   = $appointment->bike?->user;
        $bicicleta = $appointment->bike;

        if (blank($cliente?->email)) {
            return;
        }

        $mensaje = "✅ ¡Hola {$cliente->name}! Tu bicicleta {$bicicleta->nombre} ya está lista.\n";
        $mensaje .= "Puedes pasar a recogerla en nuestro horario habitual. ¡Gracias! 🚴\n\n";
        $mensaje .= "📞 Teléfono: {$cliente->telefono}\n";
        $mensaje .= "👤 Cliente: {$cliente->name}";

        try {
            Mail::to($cliente->email)->send(new CitaCompletadaMail($mensaje));
        } catch (\Throwable $e) {
            Log::error('Error al enviar correo de cita completada: ' . $e->getMessage());
        }
    }
}
