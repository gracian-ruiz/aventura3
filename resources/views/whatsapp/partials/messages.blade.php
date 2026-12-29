{{-- Mensajes de una conversación, lo último arriba.
     Recibe $messages, $telefono y $ventana (WhatsAppMessage::ventana). --}}
@php
    $entregas = \App\Models\WhatsAppMessage::entregas($messages);
    $visibles = $messages->where('message_type', '!=', 'status');
    // Con las direcciones web convertidas en enlaces
    $conEnlaces = fn (string $texto) => preg_replace('~https?://[^\s<]+~', '<a href="$0" target="_blank" rel="noopener noreferrer" class="break-all underline">$0</a>', e($texto));
@endphp
<div id="chat-messages-inner" class="space-y-3" data-firma="{{ \App\Models\WhatsAppMessage::firma($telefono) }}"
    data-abierta="{{ $ventana['is_open'] ? 1 : '' }}" data-hasta="{{ $ventana['expires_at']?->format('d/m \a \l\a\s H:i') }}">
    @forelse ($visibles as $mensaje)
        @php
            $nuestro = $mensaje->direction === 'outbound';
            $archivo = $mensaje->archivo();
            $url = $archivo ? route('whatsapp.media', $mensaje) : null;
            $pdf = data_get($mensaje->payload, 'document_public_url');
            $texto = $mensaje->texto();
            $entrega = $nuestro && $mensaje->wa_id ? $entregas->get($mensaje->wa_id) : null;
            $fallo = $entrega['motivo'] ?? null;
        @endphp
        <div class="flex {{ $nuestro ? 'justify-end' : 'justify-start' }}">
            <div class="max-w-[88%] rounded-2xl px-4 py-3 text-slate-900 shadow-sm sm:max-w-[78%] {{ $fallo ? 'bg-red-50 ring-1 ring-red-300' : ($nuestro ? 'bg-[#d9fdd3]' : 'bg-white') }}">
                <p class="mb-1 flex justify-between gap-4 text-xs text-slate-600">
                    <span class="font-semibold">{{ $nuestro ? 'Taller' : 'Cliente' }}</span>
                    <span>{{ ($mensaje->received_at ?? $mensaje->sent_at ?? $mensaje->created_at)?->format('d/m/Y H:i') }}</span>
                </p>
                @if ($archivo && $archivo['clase'] === 'foto')
                    <a href="{{ $url }}" target="_blank" rel="noopener" class="my-1 block">
                        <img src="{{ $url }}" loading="lazy" alt="Foto {{ $nuestro ? 'enviada por el taller' : 'enviada por el cliente' }}" class="max-h-72 w-auto max-w-full rounded-xl object-contain"
                            onerror="this.closest('a').replaceWith('Esta foto ya no está disponible.')">
                    </a>
                @elseif ($archivo && $archivo['clase'] === 'audio')
                    <audio controls preload="none" src="{{ $url }}" class="my-1 w-64 max-w-full"></audio>
                @elseif ($archivo && $archivo['clase'] === 'video')
                    <video controls preload="none" src="{{ $url }}" class="my-1 max-h-72 w-full rounded-xl bg-black"></video>
                @elseif ($archivo)
                    <a href="{{ $url }}" target="_blank" rel="noopener" class="my-1 block break-all font-semibold text-sky-800 underline">Abrir {{ $archivo['nombre'] ?: 'documento' }}</a>
                @endif
                @if ($texto !== '')
                    <p class="whitespace-pre-line break-words">{!! $conEnlaces($texto) !!}</p>
                @endif
                @if ($pdf)
                    <a href="{{ $pdf }}" target="_blank" rel="noopener" class="mt-1 inline-block font-semibold text-sky-800 underline">Ver el PDF</a>
                @endif
                @if ($entrega)
                    <p class="mt-1 text-right text-xs {{ $fallo ? 'font-semibold text-red-800' : 'text-slate-600' }}">{{ $entrega['estado'] }}{{ $fallo ? ". $fallo" : '' }}</p>
                @endif
            </div>
        </div>
    @empty
        <p class="rounded-lg bg-white p-6 text-center text-slate-600">No hay mensajes con este número todavía.</p>
    @endforelse
</div>
