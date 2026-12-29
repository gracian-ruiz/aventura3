<?php

namespace App\Http\Controllers;

use App\Models\AvisoEnviado;
use App\Models\Appointment;
use App\Models\Revision;
use App\Models\Component;
use Illuminate\Http\Request;
use Twilio\Rest\Client;
use Carbon\Carbon;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Log;

class RecordatorioController extends Controller
{
    public function enviarRecordatorios()
    {
        // Toca avisar cuando faltan justo los días de preaviso del componente
        $revisiones = Revision::with('componente', 'bike.user')
            ->whereDate('proxima_revision', '>=', today())
            ->get()
            ->filter(fn ($revision) => $revision->componente && $revision->bike?->user
                && Carbon::parse($revision->proxima_revision)->subDays($revision->componente->fecha_preaviso)->isToday())
            ->reject(fn ($revision) => AvisoEnviado::where('revision_id', $revision->id)->whereDate('enviado_en', today())->exists());

        $enviados = $fallidos = 0;

        foreach ($revisiones as $revision) {
            try {
                $this->enviarMensajeWhatsApp($revision);
                $enviados++;
            } catch (\Throwable $e) {
                $fallidos++;
                Log::error('No se pudo enviar el recordatorio de revisión', ['revision_id' => $revision->id, 'error' => $e->getMessage()]);
            }
        }

        [$tipo, $mensaje] = match (true) {
            $fallidos > 0 => ['error', "Recordatorios enviados: $enviados. No se han podido enviar: $fallidos."],
            $enviados > 0 => ['success', $enviados === 1 ? '📩 Se ha enviado 1 recordatorio.' : "📩 Se han enviado $enviados recordatorios."],
            default => ['success', 'Hoy no hay ningún recordatorio que enviar.'],
        };

        if (app()->runningInConsole() && !app()->runningUnitTests()) {
            return response()->json(['message' => $mensaje]);
        }

        return redirect()->route('avisos.index')->with($tipo, $mensaje);
    }

    private function enviarMensajeWhatsApp($revision)
    {
        // Obtener información de la bicicleta y del componente
        $bike = $revision->bike;
        $componente = $revision->componente;
        $user = $bike->user; // Obtener el dueño de la bicicleta
    
        // Verificar que existan datos
        if (!$bike || !$componente) {
            return;
        }
    
        // Configuración de Twilio desde .env
        $sid    = Config::get('services.twilio.sid');
        $token  = Config::get('services.twilio.token');
        $twilio = new Client($sid, $token);
    
        // 📩 Mensaje
        $mensaje = "🚴 ¡Hola {$user->name}! Recuerda que tienes una revisión programada para el {$revision->proxima_revision}.\n\n"
                 . "🔧 Componente a revisar: *{$componente->nombre}*\n"
                 . "🚲 Bicicleta: *{$bike->nombre}* ({$bike->marca} - {$bike->anio_modelo})\n\n"
                 . "¡No olvides acudir a tu revisión! 📆";       
    
        // Enviar el mensaje por WhatsApp
        $message = $twilio->messages->create(
            "whatsapp:+34{$user->telefono}", // ⚠ Aquí debes cambiarlo por el número del usuario
            [
                "from" => Config::get('services.twilio.whatsapp_from'),
                "body" => $mensaje
            ]
        );

        // Guardar en la base de datos
        AvisoEnviado::create([
            'user_id' => $user->id,
            'bike_id' => $bike->id,
            'revision_id' => $revision->id,
            'componente_id' => $componente->id,
            'telefono' => $user->telefono,
            'mensaje' => $mensaje,
            'enviado_en' => now(),
        ]);
    
        return $message->sid;
    }
    
    public function enviarMensajeFinalizacionCita(Appointment $appointment)
    {
        $bike = $appointment->bike;
        $user = $bike->user;
    
        if (!$bike || !$user) {
            return;
        }
    
        $sid    = Config::get('services.twilio.sid');
        $token  = Config::get('services.twilio.token');
        $twilio = new Client($sid, $token);
    
        $mensaje = "✅ ¡Hola {$user->name}! Tu bicicleta {$bike->nombre} ya está lista.
\n"
                 . " Puedes pasar a recogerla en nuestro horario habitual. Gracias! 🚴";
    
        $message = $twilio->messages->create(
            "whatsapp:+34{$user->telefono}", 
            [
                "from" => Config::get('services.twilio.whatsapp_from'),
                "body" => $mensaje
            ]
        );
    
        return $message->sid;
    }
}
