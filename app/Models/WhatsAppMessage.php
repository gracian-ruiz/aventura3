<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

class WhatsAppMessage extends Model
{
    use HasFactory;

    protected $table = 'whatsapp_messages';

    protected $fillable = [
        'user_id',
        'bike_id',
        'appointment_id',
        'wa_id',
        'from_phone',
        'to_phone',
        'direction',
        'message_type',
        'body',
        'status',
        'is_read',
        'read_at',
        'payload',
        'sent_at',
        'received_at',
    ];

    protected $casts = [
        'payload' => 'array',
        'is_read' => 'boolean',
        'read_at' => 'datetime',
        'sent_at' => 'datetime',
        'received_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $message): void {
            $direction = (string) ($message->direction ?? '');

            if ($direction === 'inbound') {
                $message->is_read = false;
                $message->read_at = null;
                return;
            }

            if ($direction === 'outbound' && $message->is_read === null) {
                $message->is_read = true;
            }

            if ($direction === 'outbound' && $message->is_read === true && $message->read_at === null) {
                $message->read_at = now();
            }
        });
    }

    /** Mensajes de un teléfono, esté guardado con el 34 o sin él. Con $soloSuyos, solo los que ha escrito él. */
    public function scopeDeTelefono($query, string $telefono, bool $soloSuyos = false)
    {
        $cifras = substr($telefono, -9);

        return $query->where(function ($q) use ($telefono, $cifras, $soloSuyos) {
            foreach ($soloSuyos ? ['from_phone'] : ['from_phone', 'to_phone'] as $campo) {
                $q->orWhere($campo, $telefono);
                if (strlen($cifras) === 9) {
                    $q->orWhere($campo, 'like', "%{$cifras}");
                }
            }
        });
    }

    public static function marcarLeidos(string $telefono): void
    {
        self::deTelefono($telefono, true)
            ->where('direction', 'inbound')
            ->where(fn ($q) => $q->where('is_read', false)->orWhereNull('read_at'))
            ->update(['is_read' => true, 'read_at' => now()]);
    }

    /** Conversación con un teléfono, lo último primero */
    public static function conversacion(string $telefono)
    {
        return self::deTelefono($telefono)
            ->orderByRaw('COALESCE(received_at, sent_at, created_at) desc')
            ->orderByDesc('id');
    }

    /** WhatsApp solo deja escribir libremente en las 24 horas siguientes al último mensaje del cliente */
    public static function ventana(string $telefono): array
    {
        $ultimo = $telefono === '' ? null : self::deTelefono($telefono, true)
            ->where('direction', 'inbound')
            ->orderByRaw('COALESCE(received_at, created_at) desc')
            ->orderByDesc('id')
            ->first();
        $recibido = $ultimo?->received_at ?? $ultimo?->created_at;
        $caduca = $recibido?->copy()->addDay();
        $abierta = $caduca !== null && now()->lt($caduca);

        return [
            'is_open' => $abierta,
            'reason' => match (true) {
                $telefono === '' => 'no_phone',
                $recibido === null => 'no_inbound',
                default => $abierta ? 'open' : 'expired',
            },
            'last_inbound_at' => $recibido,
            'expires_at' => $caduca,
            'seconds_remaining' => $abierta ? now()->diffInSeconds($caduca) : 0,
        ];
    }

    /** Cambia cuando hay algo nuevo en la conversación, aunque solo sea que un mensaje se ha leído */
    public static function firma(string $telefono): string
    {
        $datos = self::deTelefono($telefono)->toBase()->selectRaw('COUNT(*) as cuantos, MAX(id) as ultimo')->first();

        return $datos->cuantos . '-' . $datos->ultimo;
    }

    /**
     * Si ha llegado cada mensaje enviado, según los avisos que manda Meta después:
     * [wa_id => ['estado' => 'Leído', 'motivo' => null]]
     */
    public static function entregas(Collection $mensajes): Collection
    {
        return $mensajes->where('message_type', 'status')->groupBy('wa_id')->map(function ($avisos) {
            // Si el cliente tiene WhatsApp en varios aparatos puede fallar en uno y llegar a otro: eso es que ha llegado
            $llego = $avisos->contains(fn ($aviso) => in_array($aviso->status, ['delivered', 'read'], true));
            $fallo = $llego ? null : $avisos->firstWhere('status', 'failed');

            return [
                'estado' => match (true) {
                    $fallo !== null => 'No entregado',
                    $avisos->contains('status', 'read') => 'Leído',
                    $avisos->contains('status', 'delivered') => 'Entregado',
                    default => 'Enviado',
                },
                'motivo' => $fallo ? match ((int) data_get($fallo->payload, 'errors.0.code')) {
                    131026 => 'Comprueba que el teléfono está bien y que tiene WhatsApp.',
                    131047 => 'Habían pasado más de 24 horas desde su último mensaje.',
                    131053 => 'WhatsApp no ha aceptado el archivo.',
                    default => 'WhatsApp no lo ha podido entregar.',
                } : null,
            ];
        });
    }

    /**
     * De esas órdenes o presupuestos, los que tienen sin entregar su último WhatsApp.
     * Meta lo acepta al enviarlo y avisa unos segundos después de que no ha llegado.
     */
    public static function noEntregados(iterable $ids): Collection
    {
        $ultimos = self::whereIn('appointment_id', $ids)
            ->where('direction', 'outbound')
            ->where('message_type', '!=', 'status')
            ->orderBy('id')
            ->pluck('wa_id', 'appointment_id') // con varios, se queda el último
            ->filter();

        $entregas = self::entregas(self::whereIn('wa_id', $ultimos)->where('message_type', 'status')->get());

        return $ultimos->filter(fn ($waId) => ($entregas[$waId]['estado'] ?? null) === 'No entregado')->keys();
    }

    /** Foto, audio, vídeo o documento que lleva el mensaje; null si es solo texto */
    public function archivo(): ?array
    {
        // Los recibidos se piden a Meta con su id
        $recibidos = ['image' => 'foto', 'sticker' => 'foto', 'audio' => 'audio', 'voice' => 'audio', 'video' => 'video', 'document' => 'documento'];
        foreach ($recibidos as $clave => $clase) {
            if ($id = data_get($this->payload, "$clave.id")) {
                return [
                    'clase' => $clase,
                    'id' => (string) $id,
                    'ruta' => null,
                    'mime' => (string) data_get($this->payload, "$clave.mime_type"),
                    'nombre' => (string) data_get($this->payload, "$clave.filename"),
                ];
            }
        }

        // Los enviados desde aquí ya están guardados
        $ruta = data_get($this->payload, 'local_image_path') ?? data_get($this->payload, 'template_header_image.local_image_path');

        return $ruta ? ['clase' => 'foto', 'id' => null, 'ruta' => $ruta, 'mime' => '', 'nombre' => ''] : null;
    }

    /** Lo que se lee en el chat. Lo que no es texto se guarda como «[imagen] pie de foto» */
    public function texto(): string
    {
        $texto = trim((string) $this->body);
        $resto = trim(preg_replace('/^\[[^\]]*\]/u', '', $texto));
        $dato = fn (string $clave) => trim((string) data_get($this->payload, $clave));

        return match ($this->message_type) {
            'image', 'video', 'audio', 'voice', 'sticker', 'button' => $resto,
            // Con el archivo a la vista, su nombre ya sale en el enlace
            'document' => $dato('document.id') ? $dato('document.caption') : $resto,
            'interactive' => $dato('interactive.button_reply.title') ?: $dato('interactive.list_reply.title') ?: 'Ha pulsado un botón.',
            'reaction' => trim('Ha reaccionado a un mensaje ' . $dato('reaction.emoji')),
            'location' => trim('Ha compartido una ubicación. ' . $dato('location.name') . ' ' . $dato('location.address')),
            'contacts' => trim('Ha compartido un contacto. ' . $dato('contacts.0.name.formatted_name') . ' ' . $dato('contacts.0.phones.0.phone')),
            // Las fotos de un álbum llegan aparte, una a una
            'unsupported' => $dato('unsupported.type') === 'album'
                ? 'Ha enviado varias fotos juntas.'
                : 'Ha enviado algo que WhatsApp no deja ver aquí. Pídele que lo mande de otra forma.',
            'template' => $this->textoDePlantilla($texto),
            default => $texto,
        };
    }

    private function textoDePlantilla(string $texto): string
    {
        // [cliente, dónde está el problema, qué le pedimos]
        [, $problema, $peticion] = array_pad((array) data_get($this->payload, 'template_body_params'), 3, null);

        if ($problema && $peticion) {
            return "Aviso de un problema: {$problema}.\nLe pedimos: {$peticion}.";
        }

        return match (true) {
            str_contains($texto, 'aviso_tienda') => 'Aviso de que su bici está lista.',
            str_contains($texto, 'presupuesto_reparacion') => 'Presupuesto para que lo acepte o lo rechace.',
            str_contains($texto, 'repetir_envio_presupuesto') => 'Recordatorio de su presupuesto.',
            default => $texto,
        };
    }

    /** En una línea, para la lista de conversaciones: «Foto: pie de foto» */
    public function resumen(): string
    {
        $clase = [
            'image' => 'Foto', 'video' => 'Vídeo', 'audio' => 'Audio', 'voice' => 'Audio', 'sticker' => 'Sticker', 'document' => 'Documento',
        ][$this->message_type] ?? '';

        return implode(': ', array_filter([$clase, $this->texto()])) ?: 'Sin contenido';
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function bike()
    {
        return $this->belongsTo(Bike::class);
    }

    public function appointment()
    {
        return $this->belongsTo(Appointment::class);
    }
}
