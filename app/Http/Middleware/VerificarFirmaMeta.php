<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/**
 * Solo deja pasar los avisos de WhatsApp firmados por Meta con la clave
 * secreta de la app (cabecera X-Hub-Signature-256).
 */
class VerificarFirmaMeta
{
    public function handle(Request $request, Closure $next): Response
    {
        $secret = (string) config('services.whatsapp.app_secret');

        // Sin clave no se puede comprobar nada: se rechaza en vez de aceptar a ciegas.
        if ($secret === '') {
            Log::error('Webhook de WhatsApp rechazado: falta WHATSAPP_APP_SECRET en el .env');

            return response()->json(['error' => 'Webhook no configurado'], 503);
        }

        // La firma se calcula sobre el cuerpo tal cual llega, no sobre el JSON ya leído.
        $esperada = 'sha256=' . hash_hmac('sha256', $request->getContent(), $secret);

        if (!hash_equals($esperada, (string) $request->header('X-Hub-Signature-256', ''))) {
            Log::warning('Webhook de WhatsApp rechazado: firma ausente o no válida', ['ip' => $request->ip()]);

            return response()->json(['error' => 'Firma no válida'], 403);
        }

        return $next($request);
    }
}
