<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Bike;
use App\Models\User;
use App\Models\WhatsAppMessage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class WhatsAppWebhookController extends Controller
{
    private function extractInboundBody(array $message): ?string
    {
        $type = (string) ($message['type'] ?? '');

        return match ($type) {
            'text' => data_get($message, 'text.body'),
            'image' => '[imagen] ' . (string) (data_get($message, 'image.caption') ?? ''),
            'video' => '[video] ' . (string) (data_get($message, 'video.caption') ?? ''),
            'document' => '[documento] ' . (string) (data_get($message, 'document.filename') ?? ''),
            'audio' => data_get($message, 'audio.voice') ? '[nota de voz]' : '[audio]',
            'voice' => '[nota de voz]',
            'sticker' => '[sticker]',
            'location' => '[ubicacion]',
            'contacts' => '[contacto compartido]',
            'button' => '[boton] ' . (string) (data_get($message, 'button.text') ?? ''),
            'interactive' => '[interactivo]',
            default => '[' . ($type !== '' ? $type : 'mensaje') . ']',
        };
    }

    private function normalizeWebhookErrors(mixed $errors): array
    {
        if (!is_array($errors)) {
            return [];
        }

        $normalized = [];

        foreach ($errors as $error) {
            if (is_array($error)) {
                $normalized[] = [
                    'code' => $error['code'] ?? null,
                    'title' => $error['title'] ?? null,
                    'message' => $error['message'] ?? null,
                    'error_data' => $error['error_data'] ?? null,
                    'details_json' => json_encode($error, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                ];
                continue;
            }

            $normalized[] = [
                'message' => (string) $error,
            ];
        }

        return $normalized;
    }

    /**
     * Verificación del webhook por Meta (GET).
     * Meta llama a esta URL cuando configuras el webhook en el panel de Meta for Developers.
     */
    public function verify(Request $request)
    {
        $mode = $request->query('hub.mode', $request->query('hub_mode'));
        $token = $request->query('hub.verify_token', $request->query('hub_verify_token'));
        $challenge = $request->query('hub.challenge', $request->query('hub_challenge'));

        $expectedToken = (string) config('services.whatsapp.verify_token');

        if ($mode === 'subscribe' && $expectedToken !== '' && hash_equals($expectedToken, (string) $token)) {
            return response($challenge, 200)->header('Content-Type', 'text/plain');
        }

        return response('Token de verificación no válido', 403);
    }

    /**
     * Recibe eventos/mensajes entrantes de Meta (POST).
     */
    public function receive(Request $request)
    {
        try {
            $payload = $request->all();
            $entries = $payload['entry'] ?? [];

            Log::info('WhatsApp webhook recibido', [
                'object' => $payload['object'] ?? null,
                'entry_count' => count($entries),
            ]);

            // Iterar sobre los mensajes entrantes y estados
            foreach ($entries as $entry) {
                $changes = $entry['changes'] ?? [];

                foreach ($changes as $change) {
                    $value    = $change['value'] ?? [];
                    $messages = $value['messages'] ?? [];
                    $statuses = $value['statuses'] ?? [];

                    foreach ($messages as $message) {
                        $from = $message['from'] ?? null; // número del remitente
                        $type = $message['type'] ?? null;

                        $waId = $message['id'] ?? null;
                        $bodyPreview = $this->extractInboundBody($message);

                        try {
                            // Meta repite el aviso si no le llega la respuesta a tiempo
                            if ($waId && WhatsAppMessage::where('wa_id', $waId)->where('direction', 'inbound')->exists()) {
                                continue;
                            }

                            WhatsAppMessage::create($this->clientePorTelefono((string) $from) + [
                                'wa_id' => $waId,
                                'from_phone' => WhatsAppInboxController::normalizePhone($message['from'] ?? ''),
                                'to_phone' => WhatsAppInboxController::normalizePhone((string) data_get($value, 'metadata.display_phone_number')),
                                'direction' => 'inbound',
                                'message_type' => $message['type'] ?? 'text',
                                'body' => $bodyPreview,
                                'status' => $message['status'] ?? 'received',
                                'is_read' => false,
                                'read_at' => null,
                                'payload' => $message,
                                'received_at' => now(),
                            ]);
                        } catch (\Throwable $exception) {
                            Log::warning('WhatsApp webhook no pudo guardar el mensaje entrante', [
                                'type' => $type,
                                'error' => $exception->getMessage(),
                            ]);
                        }
                    }

                    foreach ($statuses as $status) {
                        $statusValue = $status['status'] ?? null;
                        $statusContext = [
                            'message_id' => $status['id'] ?? null,
                            'status' => $statusValue,
                            'recipient_id' => $status['recipient_id'] ?? null,
                            'recipient_user_id' => $status['recipient_user_id'] ?? null,
                            'timestamp' => $status['timestamp'] ?? null,
                            'errors' => $this->normalizeWebhookErrors($status['errors'] ?? []),
                        ];

                        if ($statusValue === 'failed') {
                            Log::warning('WhatsApp webhook status fallido', $statusContext);
                        } else {
                            Log::info('WhatsApp webhook status', $statusContext);
                        }

                        try {
                            WhatsAppMessage::create($this->clientePorTelefono((string) data_get($status, 'recipient_id', '')) + [
                                'wa_id' => $status['id'] ?? null,
                                'from_phone' => WhatsAppInboxController::normalizePhone((string) data_get($value, 'metadata.display_phone_number')),
                                'to_phone' => WhatsAppInboxController::normalizePhone((string) data_get($status, 'recipient_id', '')),
                                'direction' => 'outbound',
                                'message_type' => 'status',
                                'body' => $status['status'] ?? null,
                                'status' => $status['status'] ?? null,
                                'is_read' => true,
                                'read_at' => now(),
                                'payload' => $status,
                                'sent_at' => now(),
                            ]);
                        } catch (\Throwable $exception) {
                            Log::warning('WhatsApp webhook no pudo guardar el estado', [
                                'message_id' => $status['id'] ?? null,
                                'error' => $exception->getMessage(),
                            ]);
                        }
                    }
                }
            }
        } catch (\Throwable $exception) {
            Log::error('WhatsApp webhook fallo procesando payload', [
                'error' => $exception->getMessage(),
            ]);
        }

        // Meta espera siempre HTTP 200
        return response()->json(['status' => 'ok'], 200);
    }

    /**
     * Cliente de ese teléfono, con su última bici y su última orden. Se comparan las
     * 9 últimas cifras: Meta manda el 34 delante y en las fichas casi nunca está.
     */
    private function clientePorTelefono(string $telefono): array
    {
        $cifras = substr(preg_replace('/\D+/', '', $telefono), -9);
        $userId = strlen($cifras) === 9
            ? User::whereRaw("REPLACE(REPLACE(REPLACE(REPLACE(telefono, ' ', ''), '-', ''), '(', ''), ')', '') LIKE ?", ["%{$cifras}"])->orderBy('id')->value('id')
            : null;
        $bikeId = $userId ? Bike::where('user_id', $userId)->max('id') : null;

        return [
            'user_id' => $userId,
            'bike_id' => $bikeId,
            'appointment_id' => $bikeId ? Appointment::where('bike_id', $bikeId)->max('id') : null,
        ];
    }
}
