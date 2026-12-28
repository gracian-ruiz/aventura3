<?php

namespace App\Http\Controllers;

use App\Models\WhatsAppMessage;
use App\Models\User;
use App\Models\Bike;
use App\Models\Appointment;
use App\Services\WhatsAppCloudApiService;
use Carbon\Carbon;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Database\Schema\Blueprint;

class WhatsAppInboxController extends Controller
{
    /** @var array<int, array{0: string, 1: User}>|null */
    private ?array $usersWithPhone = null;

    /** @var array<string, User|null> */
    private array $usersByPhone = [];

    public function __construct(private readonly WhatsAppCloudApiService $whatsAppCloudApiService)
    {
    }

    public function index(Request $request)
    {
        $this->ensureMessagesTableExists();

        $search = (string) $request->input('search', '');

        $messages = WhatsAppMessage::query()
            ->select('id', 'user_id', 'bike_id', 'from_phone', 'to_phone', 'direction', 'message_type', 'body', 'sent_at', 'received_at', 'created_at')
            ->with(['user', 'bike'])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($subQuery) use ($search) {
                    $subQuery->where('body', 'like', '%' . $search . '%')
                        ->orWhere('from_phone', 'like', '%' . $search . '%')
                        ->orWhere('to_phone', 'like', '%' . $search . '%')
                        ->orWhereHas('user', function ($userQuery) use ($search) {
                            $userQuery->where('name', 'like', '%' . $search . '%')
                                ->orWhere('email', 'like', '%' . $search . '%');
                        });
                });
            })
            ->orderByRaw('COALESCE(received_at, sent_at, created_at) desc')
            ->get();

        $unreadByConversationKey = WhatsAppMessage::query()
            ->selectRaw('from_phone, COUNT(*) as unread_count')
            ->where('direction', 'inbound')
            ->where(function ($query) {
                $query->where('is_read', false)
                    ->orWhereNull('is_read')
                    ->orWhereNull('read_at');
            })
            ->groupBy('from_phone')
            ->get()
            ->groupBy(fn ($row) => $this->conversationKey((string) $row->from_phone))
            ->map(fn ($rows) => $rows->sum('unread_count'));

        // Última bici de cada cliente, en una sola consulta
        $latestBikes = Bike::query()->whereIn('id', Bike::query()->selectRaw('MAX(id)')->groupBy('user_id'))->get()->keyBy('user_id');

        $conversations = $messages->groupBy(function (WhatsAppMessage $message) {
            if (!empty($message->user_id)) {
                return 'user_' . $message->user_id;
            }

            $candidatePhone = $message->direction === 'inbound'
                ? ($message->from_phone ?? '')
                : ($message->to_phone ?? '');

            $candidatePhone = self::normalizePhone((string) $candidatePhone);

            if ($candidatePhone !== '') {
                $relatedUser = $this->resolveUserByPhone($candidatePhone);
                if ($relatedUser) {
                    return 'user_' . $relatedUser->id;
                }
            }

            return 'phone_' . $this->conversationKey($candidatePhone !== '' ? $candidatePhone : ($message->from_phone ?? $message->to_phone ?? ''));
        })->map(function ($group) use ($unreadByConversationKey, $latestBikes) {
            // Los avisos de "entregado" o "leído" no son mensajes: se muestra el último mensaje de verdad
            $latest = $group->first(fn (WhatsAppMessage $message) => $message->message_type !== 'status') ?? $group->first();
            $latestInbound = $group->first(fn (WhatsAppMessage $message) => $message->direction === 'inbound') ?? $latest;
            $sortTimestamp = optional($latestInbound->received_at ?? $latestInbound->sent_at ?? $latestInbound->created_at)?->timestamp ?? 0;
            $lastActivityTimestamp = optional($latest->received_at ?? $latest->sent_at ?? $latest->created_at)?->timestamp ?? 0;
            $conversationUser = $group->first(fn (WhatsAppMessage $message) => !empty($message->user))?->user ?? $this->resolveUserByPhone((string) ($latestInbound->from_phone ?? ($latest->direction === 'inbound' ? ($latest->from_phone ?? '') : ($latest->to_phone ?? ''))));
            $conversationPhone = $conversationUser?->telefono
                ? self::normalizePhone((string) $conversationUser->telefono)
                : (self::normalizePhone((string) (($latestInbound->direction === 'inbound' ? ($latestInbound->from_phone ?? '') : ($latestInbound->to_phone ?? '')))) ?: self::normalizePhone((string) ($latest->from_phone ?? $latest->to_phone ?? '')));
            $conversationKey = $this->conversationKey($conversationPhone);
            $unreadCount = (int) ($unreadByConversationKey[$conversationKey] ?? 0);
            $conversationBike = $group->first(fn (WhatsAppMessage $message) => !empty($message->bike))?->bike ?? ($conversationUser ? $latestBikes->get($conversationUser->id) : null);
            $displayName = $this->resolveConversationDisplayName($conversationUser, $conversationPhone);

            return [
                'phone' => $conversationPhone,
                'user' => $conversationUser,
                'bike' => $conversationBike,
                'display_name' => $displayName,
                'last_message' => $latest,
                'delivery_failed' => $group->first()->message_type === 'status' && $group->first()->body === 'failed',
                'last_inbound_message' => $latestInbound,
                'sort_timestamp' => $sortTimestamp,
                'last_activity_timestamp' => $lastActivityTimestamp,
                'unread_count' => $unreadCount,
                'has_unread' => $unreadCount > 0,
                'count' => $group->count(),
            ];
        })->sort(function (array $a, array $b) {
            if ($a['has_unread'] !== $b['has_unread']) {
                return $a['has_unread'] ? -1 : 1;
            }

            return $b['last_activity_timestamp'] <=> $a['last_activity_timestamp'];
        })->values();

        return view('whatsapp.index', compact('conversations', 'search'));
    }

    public function unreadStatus()
    {
        $this->ensureMessagesTableExists();

        $unreadCount = WhatsAppMessage::query()
            ->where('direction', 'inbound')
            ->where(function ($query) {
                $query->where('is_read', false)
                    ->orWhereNull('is_read')
                    ->orWhereNull('read_at');
            })
            ->count();

        return response()->json([
            'has_unread' => $unreadCount > 0,
            'unread_count' => $unreadCount,
        ]);
    }

    public function show(Request $request, string $phone)
    {
        $this->ensureMessagesTableExists();

        $normalizedPhone = $this->normalizePhone($phone);
        $conversationKey = $this->conversationKey($normalizedPhone);
        $last9 = substr($conversationKey, -9);
        $messageSearch = trim((string) $request->input('q', ''));

        $query = WhatsAppMessage::query()
            ->with(['user', 'bike', 'appointment'])
            ->where(function ($query) use ($normalizedPhone, $last9) {
                $query->where('from_phone', $normalizedPhone)
                    ->orWhere('to_phone', $normalizedPhone)
                    ->orWhereRaw('RIGHT(COALESCE(from_phone, ""), 9) = ?', [$last9])
                    ->orWhereRaw('RIGHT(COALESCE(to_phone, ""), 9) = ?', [$last9]);
            })
            ->orderByRaw('COALESCE(received_at, sent_at, created_at) desc')
            ->orderBy('id', 'desc');

        if ($messageSearch !== '') {
            $query->where(function ($subQuery) use ($messageSearch) {
                $subQuery->where('body', 'like', '%' . $messageSearch . '%')
                    ->orWhere('status', 'like', '%' . $messageSearch . '%')
                    ->orWhere('message_type', 'like', '%' . $messageSearch . '%');
            });
        }

        // Al abrir la conversación completa, marca entrantes como leídos en base de datos.
        if (!$request->boolean('partial')) {
            WhatsAppMessage::query()
                ->where('direction', 'inbound')
                ->where(function ($query) use ($normalizedPhone, $last9) {
                    $query->where('from_phone', $normalizedPhone)
                        ->orWhereRaw('RIGHT(COALESCE(from_phone, ""), 9) = ?', [$last9]);
                })
                ->where(function ($query) {
                    $query->where('is_read', false)
                        ->orWhereNull('read_at');
                })
                ->update([
                    'is_read' => true,
                    'read_at' => now(),
                    'updated_at' => now(),
                ]);
        }

        $messages = $query->get();

        $conversationUser = $messages->firstWhere('user_id', '!=', null)?->user;
        if (!$conversationUser) {
            $conversationUser = $this->resolveUserByPhone($normalizedPhone);
        }

        $conversationBike = $messages->firstWhere('bike_id', '!=', null)?->bike;
        if (!$conversationBike && $conversationUser) {
            $conversationBike = Bike::query()->where('user_id', $conversationUser->id)->latest('id')->first();
        }

        $conversationAppointment = $messages->firstWhere('appointment_id', '!=', null)?->appointment;
        if (!$conversationAppointment && $conversationBike) {
            $conversationAppointment = Appointment::query()->where('bike_id', $conversationBike->id)->latest('id')->first();
        }

        $conversationTitle = $this->resolveConversationDisplayName($conversationUser, $normalizedPhone);
        $starterTemplates = $this->conversationStarterTemplates();
        $conversationWindow = $this->resolveConversationWindow($normalizedPhone);

        if ($request->boolean('partial')) {
            return view('whatsapp.partials.messages', compact('messages'));
        }

        return view('whatsapp.show', compact(
            'messages',
            'normalizedPhone',
            'messageSearch',
            'conversationUser',
            'conversationBike',
            'conversationAppointment',
            'conversationTitle',
            'starterTemplates',
            'conversationWindow'
        ));
    }

    public function sendStarterTemplate(Request $request, string $phone)
    {
        $this->ensureMessagesTableExists();

        $data = $request->validate([
            'template_key' => ['required', 'string', 'max:120'],
            'bike_id' => ['nullable', 'integer', 'exists:bikes,id'],
            'issue_area' => ['nullable', 'string', 'max:190'],
            'customer_reply_request' => ['nullable', 'string', 'max:250'],
            'template_image' => ['nullable', 'image', 'mimes:jpeg,jpg,png,webp', 'max:5120'],
        ]);

        $template = collect($this->conversationStarterTemplates())
            ->firstWhere('key', (string) $data['template_key']);

        if (!$template) {
            return back()->with('error', 'Plantilla no valida para iniciar conversacion.');
        }

        $normalizedPhone = $this->normalizePhone($phone);
        $conversationUser = $this->resolveUserByPhone($normalizedPhone);
        $selectedBikeId = (int) ($data['bike_id'] ?? 0);
        $conversationBike = null;

        if ($selectedBikeId > 0) {
            $conversationBike = Bike::query()->find($selectedBikeId);

            if ($conversationUser && $conversationBike && (int) $conversationBike->user_id !== (int) $conversationUser->id) {
                return back()->with('error', 'La bicicleta seleccionada no pertenece al cliente de la conversacion.');
            }
        }

        if (!$conversationBike && $conversationUser) {
            $conversationBike = Bike::query()->where('user_id', $conversationUser->id)->latest('id')->first();
        }

        $customerName = trim((string) ($conversationUser?->name ?? 'cliente'));
        $bikeDisplayName = trim((string) (($conversationBike?->marca ?? '') . ' ' . ($conversationBike?->nombre ?? '')));
        if ($bikeDisplayName === '') {
            $bikeDisplayName = 'bicicleta';
        }

        $bodyParams = [];
        if (!empty($template['uses_customer_name'])) {
            $bodyParams[] = $customerName;
        }

        if (!empty($template['uses_bike_name'])) {
            $bodyParams[] = $bikeDisplayName;
        }

        $issueArea = trim((string) ($data['issue_area'] ?? ''));
        $customerReplyRequest = trim((string) ($data['customer_reply_request'] ?? ''));

        if (!empty($template['uses_issue_area'])) {
            if ($issueArea === '') {
                return back()->withInput()->with('error', 'Debes indicar en que parte de la bicicleta se detecto el problema.');
            }

            $bodyParams[] = $issueArea;
        }

        if (!empty($template['uses_customer_reply_request'])) {
            if ($customerReplyRequest === '') {
                return back()->withInput()->with('error', 'Debes indicar que respuesta esperas del cliente.');
            }

            $bodyParams[] = $customerReplyRequest;
        }

        $headerImage = null;
        $templateImagePayload = [];
        $hasTemplateImage = $request->hasFile('template_image');

        if (!empty($template['requires_header_image']) && !$hasTemplateImage) {
            return back()->withInput()->with('error', 'Esta plantilla requiere imagen. Adjunta una para poder enviarla.');
        }

        if ($hasTemplateImage && empty($template['allows_header_image'])) {
            return back()->withInput()->with('error', 'La plantilla seleccionada no admite imagen en cabecera.');
        }

        if ($hasTemplateImage) {
            $templateImage = $request->file('template_image');
            $storedImagePath = $templateImage->store('public/whatsapp_template_headers');
            $storedImageUrl = asset('storage/' . ltrim(str_replace('public/', '', $storedImagePath), '/'));

            $uploadedMedia = $this->whatsAppCloudApiService->uploadImageMediaFromFile(
                $templateImage->getRealPath(),
                $templateImage->getClientOriginalName()
            );

            $headerImage = [
                'id' => (string) ($uploadedMedia['media_id'] ?? ''),
            ];

            $templateImagePayload = [
                'template_header_image' => [
                    'local_image_url' => $storedImageUrl,
                    'local_image_path' => $storedImagePath,
                    'mime_type' => (string) ($uploadedMedia['mime_type'] ?? ''),
                    'filename' => (string) ($uploadedMedia['filename'] ?? ''),
                    'media_id' => (string) ($uploadedMedia['media_id'] ?? ''),
                ],
            ];
        }

        try {
            $response = $this->whatsAppCloudApiService->sendTemplateMessage(
                $normalizedPhone,
                (string) ($template['template_name'] ?? ''),
                (string) ($template['language'] ?? 'es'),
                $bodyParams,
                null,
                null,
                $headerImage
            );
        } catch (\Throwable $exception) {
            $metaError = [];

            if ($exception instanceof RequestException && $exception->response !== null) {
                $error = $exception->response->json('error');
                $metaError = is_array($error)
                    ? [
                        'http_status' => $exception->response->status(),
                        'message' => $error['message'] ?? null,
                        'type' => $error['type'] ?? null,
                        'code' => $error['code'] ?? null,
                        'error_subcode' => $error['error_subcode'] ?? null,
                        'details' => data_get($error, 'error_data.details'),
                        'fbtrace_id' => $error['fbtrace_id'] ?? null,
                    ]
                    : ['http_status' => $exception->response->status()];
            }

            Log::error('WhatsApp inbox: fallo al enviar plantilla de inicio', [
                'phone' => $normalizedPhone,
                'template_key' => $template['key'] ?? null,
                'template_name' => $template['template_name'] ?? null,
                'error' => $exception->getMessage(),
                'meta_error' => $metaError,
            ]);

            return back()->with('error', 'No se pudo enviar la plantilla. Revisa nombre/aprobacion de la plantilla en Meta.');
        }

        WhatsAppMessage::create([
            'user_id' => $conversationUser?->id,
            'bike_id' => $conversationBike?->id,
            'appointment_id' => null,
            'wa_id' => data_get($response, 'messages.0.id'),
            'from_phone' => (string) config('services.whatsapp.phone_number_id'),
            'to_phone' => $normalizedPhone,
            'direction' => 'outbound',
            'message_type' => 'template',
            'body' => (string) ($template['label'] ?? 'Plantilla de inicio enviada'),
            'status' => 'sent',
            'is_read' => true,
            'read_at' => now(),
            'payload' => array_merge($response, [
                'template_key' => (string) ($template['key'] ?? ''),
                'template_name' => (string) ($template['template_name'] ?? ''),
                'template_language' => (string) ($template['language'] ?? 'es'),
                'template_body_params' => $bodyParams,
            ], $templateImagePayload),
            'sent_at' => now(),
        ]);

        return back()->with('success', 'Plantilla enviada correctamente.');
    }

    public function reply(Request $request, string $phone)
    {
        $this->ensureMessagesTableExists();

        $data = $request->validate([
            'body' => ['nullable', 'string', 'max:4096', 'required_without:image'],
            'image' => ['nullable', 'image', 'mimes:jpeg,jpg,png,webp', 'max:5120', 'required_without:body'],
        ]);

        $normalizedPhone = $this->normalizePhone($phone);
        $body = trim((string) ($data['body'] ?? ''));
        $isImage = $request->hasFile('image');
        $isAjaxRequest = $request->expectsJson()
            || $request->ajax()
            || strtolower((string) $request->header('X-Requested-With')) === 'xmlhttprequest';

        $conversationWindow = $this->resolveConversationWindow($normalizedPhone);
        if (empty($conversationWindow['is_open'])) {
            $closedMessage = 'No se puede enviar mensaje normal: la ventana de 24 horas esta cerrada. Envia una plantilla para reabrir la conversacion.';

            if ($isAjaxRequest) {
                return response()->json([
                    'message' => $closedMessage,
                    'conversation_window' => $conversationWindow,
                ], 422);
            }

            return back()->with('error', $closedMessage);
        }

        Log::info('WhatsApp inbox: intento de envio desde chat', [
            'to' => $normalizedPhone,
            'body_length' => mb_strlen($body),
            'body_preview' => mb_substr($body, 0, 120),
            'has_image' => $isImage,
            'user_id' => auth()->id(),
        ]);

        try {
            $messageType = 'text';
            $storedBody = $body;
            $storedPayload = [];

            if ($isImage) {
                $image = $request->file('image');
                $storedImagePath = $image->store('public/whatsapp_outbound');
                $storedImageUrl = asset('storage/' . ltrim(str_replace('public/', '', $storedImagePath), '/'));

                $response = $this->whatsAppCloudApiService->sendImageMessageFromFile(
                    $normalizedPhone,
                    $body !== '' ? $body : null,
                    $image->getRealPath(),
                    $image->getClientOriginalName()
                );
                $messageType = 'image';
                $storedBody = $body !== '' ? '[imagen] ' . $body : '[imagen]';
                $storedPayload = array_merge($response, [
                    'local_image_url' => $storedImageUrl,
                    'local_image_path' => $storedImagePath,
                ]);
            } else {
                $response = $this->whatsAppCloudApiService->sendTextMessage($normalizedPhone, $body);
                $storedPayload = $response;
            }

            Log::info('WhatsApp inbox: respuesta de Meta al envio desde chat', [
                'to' => $normalizedPhone,
                'message_type' => $messageType,
                'response' => $response,
            ]);
        } catch (\Throwable $exception) {
            $metaError = [];

            if ($exception instanceof RequestException && $exception->response !== null) {
                $error = $exception->response->json('error');
                $metaError = is_array($error)
                    ? [
                        'http_status' => $exception->response->status(),
                        'message' => $error['message'] ?? null,
                        'type' => $error['type'] ?? null,
                        'code' => $error['code'] ?? null,
                        'error_subcode' => $error['error_subcode'] ?? null,
                        'details' => data_get($error, 'error_data.details'),
                        'fbtrace_id' => $error['fbtrace_id'] ?? null,
                    ]
                    : ['http_status' => $exception->response->status()];
            }

            Log::error('WhatsApp inbox: fallo al responder', [
                'phone' => $normalizedPhone,
                'error' => $exception->getMessage(),
                'meta_error' => $metaError,
            ]);

            if ($isAjaxRequest) {
                return response()->json([
                    'message' => 'No se ha podido enviar la respuesta. Revisa las credenciales o la ventana de 24 horas.',
                    'meta_error' => $metaError,
                ], 422);
            }

            return back()->with('error', 'No se ha podido enviar la respuesta. Revisa las credenciales o la ventana de 24 horas.');
        }

        WhatsAppMessage::create([
            'from_phone' => config('services.whatsapp.phone_number_id'),
            'to_phone' => $normalizedPhone,
            'direction' => 'outbound',
            'message_type' => $messageType,
            'body' => $storedBody,
            'status' => 'sent',
            'is_read' => true,
            'read_at' => now(),
            'payload' => $storedPayload,
            'sent_at' => now(),
        ]);

        Log::info('WhatsApp inbox: mensaje guardado como enviado', [
            'to' => $normalizedPhone,
            'status' => 'sent',
            'user_id' => auth()->id(),
        ]);

        if ($isAjaxRequest) {
            return response()->json([
                'status' => 'ok',
                'message' => 'Respuesta enviada correctamente.',
                'conversation_window' => $this->resolveConversationWindow($normalizedPhone),
            ]);
        }

        return back()->with('success', 'Respuesta enviada correctamente.');
    }

    public function media(WhatsAppMessage $message)
    {
        if (!in_array($message->message_type, ['image', 'document', 'audio', 'voice'], true)) {
            abort(404);
        }

        $payload = is_array($message->payload) ? $message->payload : [];
        $mediaId = (string) data_get($payload, 'image.id')
            ?: (string) data_get($payload, 'document.id')
            ?: (string) data_get($payload, 'audio.id')
            ?: (string) data_get($payload, 'voice.id');
        $mimeTypeFromPayload = (string) data_get($payload, 'image.mime_type', '')
            ?: (string) data_get($payload, 'document.mime_type', '')
            ?: (string) data_get($payload, 'audio.mime_type', '')
            ?: (string) data_get($payload, 'voice.mime_type', '');

        // Para archivos enviados desde el panel servimos el archivo local directamente.
        $localPath = (string) data_get($payload, 'local_image_path', '');
        if ($localPath === '') {
            $localPath = (string) data_get($payload, 'local_document_path', '');
        }
        if ($mediaId === '' && $localPath !== '') {
            if (!Storage::exists($localPath)) {
                abort(404);
            }

            $absolutePath = storage_path('app/' . ltrim($localPath, '/'));
            $mimeType = Storage::mimeType($localPath) ?: ($message->message_type === 'document' ? 'application/pdf' : 'image/jpeg');

            if (!is_file($absolutePath)) {
                abort(404);
            }

            return response()->file($absolutePath, [
                'Content-Type' => $mimeType,
                'Cache-Control' => 'private, max-age=300',
            ]);
        }

        if ($mediaId === '') {
            $publicUrl = (string) data_get($payload, 'document_public_url', '');
            if ($publicUrl !== '') {
                return redirect()->away($publicUrl);
            }

            abort(404);
        }

        $accessToken = (string) config('services.whatsapp.access_token');
        if ($accessToken === '') {
            abort(503);
        }

        try {
            $meta = Http::withToken($accessToken)
                ->acceptJson()
                ->get("https://graph.facebook.com/v23.0/{$mediaId}")
                ->throw()
                ->json();

            $downloadUrl = (string) ($meta['url'] ?? '');
            $mimeType = (string) ($meta['mime_type'] ?? ($mimeTypeFromPayload !== '' ? $mimeTypeFromPayload : 'image/jpeg'));

            if ($downloadUrl === '') {
                abort(404);
            }

            $binary = Http::withToken($accessToken)
                ->get($downloadUrl)
                ->throw();

            return response($binary->body(), 200, [
                'Content-Type' => $mimeType,
                'Cache-Control' => 'private, max-age=300',
            ]);
        } catch (\Throwable $exception) {
            Log::warning('WhatsApp inbox: no se pudo recuperar media de Meta', [
                'message_id' => $message->id,
                'media_id' => $mediaId,
                'error' => $exception->getMessage(),
            ]);

            abort(404);
        }
    }

    private function resolveConversationDisplayName(?User $user, string $normalizedPhone): string
    {
        $businessPhone = self::normalizePhone((string) config('services.whatsapp.phone_number_id', ''));

        if ($businessPhone !== '' && $normalizedPhone === $businessPhone) {
            return 'Aventurabike';
        }

        $name = trim((string) ($user?->name ?? ''));

        return $name !== '' ? $name : $normalizedPhone;
    }

    private function resolveUserByPhone(string $normalizedPhone): ?User
    {
        if ($normalizedPhone === '') {
            return null;
        }

        $businessPhone = self::normalizePhone((string) config('services.whatsapp.phone_number_id', ''));
        if ($businessPhone !== '' && $normalizedPhone === $businessPhone) {
            return null;
        }

        // La lista de teléfonos se lee una vez por petición, no una por mensaje
        $this->usersWithPhone ??= User::query()
            ->select('id', 'name', 'email', 'telefono')
            ->whereNotNull('telefono')
            ->get()
            ->map(fn (User $user) => [self::normalizePhone((string) $user->telefono), $user])
            ->all();

        if (!array_key_exists($normalizedPhone, $this->usersByPhone)) {
            $this->usersByPhone[$normalizedPhone] = null;

            foreach ($this->usersWithPhone as [$userPhone, $user]) {
                if ($this->phoneMatches($normalizedPhone, $userPhone)) {
                    $this->usersByPhone[$normalizedPhone] = $user;
                    break;
                }
            }
        }

        return $this->usersByPhone[$normalizedPhone];
    }

    private function phoneMatches(string $a, string $b): bool
    {
        if ($a === '' || $b === '') {
            return false;
        }

        if ($a === $b) {
            return true;
        }

        $aLast9 = substr($a, -9);
        $bLast9 = substr($b, -9);

        return $aLast9 !== false
            && $bLast9 !== false
            && $aLast9 === $bLast9;
    }

    public static function storeIncoming(array $message, array $context = []): WhatsAppMessage
    {
        self::ensureMessagesTableExistsStatic();

        return WhatsAppMessage::create([
            'user_id' => $context['user_id'] ?? null,
            'bike_id' => $context['bike_id'] ?? null,
            'appointment_id' => $context['appointment_id'] ?? null,
            'wa_id' => $message['id'] ?? null,
            'from_phone' => self::normalizePhone($message['from'] ?? ''),
            'to_phone' => self::normalizePhone($context['to_phone'] ?? ''),
            'direction' => 'inbound',
            'message_type' => $message['type'] ?? 'text',
            'body' => data_get($message, 'text.body'),
            'status' => $message['status'] ?? 'received',
            'is_read' => false,
            'read_at' => null,
            'payload' => $message,
            'received_at' => now(),
        ]);
    }

    public static function storeStatus(array $status, array $context = []): WhatsAppMessage
    {
        self::ensureMessagesTableExistsStatic();

        return WhatsAppMessage::create([
            'user_id' => $context['user_id'] ?? null,
            'bike_id' => $context['bike_id'] ?? null,
            'appointment_id' => $context['appointment_id'] ?? null,
            'wa_id' => $status['id'] ?? null,
            'from_phone' => self::normalizePhone($context['from_phone'] ?? ''),
            'to_phone' => self::normalizePhone($status['recipient_id'] ?? ''),
            'direction' => 'outbound',
            'message_type' => 'status',
            'body' => $status['status'] ?? null,
            'status' => $status['status'] ?? null,
            'is_read' => true,
            'read_at' => now(),
            'payload' => $status,
            'sent_at' => now(),
        ]);
    }

    private function conversationKey(string $phone): string
    {
        $normalized = self::normalizePhone($phone);

        if ($normalized === '') {
            return '';
        }

        $last9 = substr($normalized, -9);

        return $last9 !== false && $last9 !== '' ? $last9 : $normalized;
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

    public static function normalizePhone(string $phone): string
    {
        $normalized = preg_replace('/\D+/', '', $phone) ?? '';

        if (strlen($normalized) === 9) {
            return '34' . $normalized;
        }

        if (str_starts_with($normalized, '0034')) {
            return '34' . substr($normalized, 4);
        }

        return $normalized;
    }

    private function ensureMessagesTableExists(): void
    {
        self::ensureMessagesTableExistsStatic();
    }

    private function conversationStarterTemplates(): array
    {
        $templates = config('services.whatsapp.conversation_templates', []);

        if (!is_array($templates)) {
            return [];
        }

        return array_values(array_filter(array_map(static function ($template): ?array {
            if (!is_array($template)) {
                return null;
            }

            $key = trim((string) ($template['key'] ?? ''));
            $label = trim((string) ($template['label'] ?? ''));
            $templateName = trim((string) ($template['template_name'] ?? ''));
            $language = trim((string) ($template['language'] ?? 'es'));

            if ($key === '' || $label === '' || $templateName === '') {
                return null;
            }

            return [
                'key' => $key,
                'label' => $label,
                'template_name' => $templateName,
                'language' => $language,
                'uses_customer_name' => (bool) ($template['uses_customer_name'] ?? true),
                'uses_bike_name' => (bool) ($template['uses_bike_name'] ?? false),
                'uses_issue_area' => (bool) ($template['uses_issue_area'] ?? false),
                'uses_customer_reply_request' => (bool) ($template['uses_customer_reply_request'] ?? false),
                'allows_header_image' => (bool) ($template['allows_header_image'] ?? false),
                'requires_header_image' => (bool) ($template['requires_header_image'] ?? false),
            ];
        }, $templates)));
    }

    private static function ensureMessagesTableExistsStatic(): void
    {
        if (Schema::hasTable('whatsapp_messages')) {
            return;
        }

        Schema::create('whatsapp_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable();
            $table->foreignId('bike_id')->nullable();
            $table->foreignId('appointment_id')->nullable();
            $table->string('wa_id')->nullable()->index();
            $table->string('from_phone')->nullable()->index();
            $table->string('to_phone')->nullable()->index();
            $table->string('direction', 20)->default('inbound');
            $table->string('message_type', 30)->default('text');
            $table->text('body')->nullable();
            $table->string('status', 30)->nullable();
            $table->boolean('is_read')->default(false)->index();
            $table->timestamp('read_at')->nullable();
            $table->json('payload')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('received_at')->nullable();
            $table->timestamps();
        });
    }
}