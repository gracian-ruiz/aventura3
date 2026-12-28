@extends('layouts.app')

@section('content')

@php
    $iva = 21;
    $euros = fn ($valor) => number_format((float) $valor, 2, ',', '.') . ' €';
    $lineas = collect($items)->map(function ($item) use ($iva) {
        $bruto = (float) ($item->total_precio ?? 0) + (float) ($item->precio_material ?? 0);
        $sinIva = $bruto / (1 + $iva / 100);
        $descuento = round($bruto * ((float) ($item->descuento ?? 0) / 100), 2);

        return (object) [
            'nombre' => str_contains(strtolower($item->componente_nombre), 'material') && filled($item->texto) ? $item->texto : $item->componente_nombre,
            'texto' => $item->texto,
            'sinIva' => $sinIva,
            'iva' => $bruto - $sinIva,
            'mano' => (float) ($item->total_precio ?? 0),
            'material' => (float) ($item->precio_material ?? 0),
            'porcentaje' => (float) ($item->descuento ?? 0),
            'descuento' => $descuento,
            'total' => max($bruto - $descuento, 0),
        ];
    });
@endphp

@foreach (['success' => 'border-green-300 bg-green-50 text-green-800', 'error' => 'border-red-300 bg-red-50 text-red-800'] as $tipo => $estilo)
    @if (session($tipo))
        <div class="mb-5 rounded-lg border p-4 {{ $estilo }}" role="alert">{{ session($tipo) }}</div>
    @endif
@endforeach

<div class="mb-5 flex flex-wrap items-start justify-between gap-3">
    <div>
        <h1 class="app-title">Presupuesto {{ $presupuesto->id }}</h1>
        <p class="text-slate-600">
            {{ $presupuesto->usuario_nombre }} · {{ trim(($presupuesto->bicicleta_marca ?? '') . ' ' . ($presupuesto->bicicleta_nombre ?? '')) }} · {{ $normalizedPhone ?: 'Sin teléfono válido para WhatsApp' }}
        </p>
    </div>
    <div class="flex flex-wrap gap-2">
        <a href="{{ route('presupuestos.index', $indexContext ?? []) }}" class="app-btn bg-gray-500 text-white hover:bg-gray-600">Volver</a>
        <a href="{{ route('presupuestos.pdf', $presupuesto->id) }}" class="app-btn app-btn-pdf">Descargar PDF</a>
    </div>
</div>

<div class="app-list-wrap">
    <table class="app-list">
        <thead>
            <tr>
                <th scope="col">Trabajo</th>
                <th scope="col" class="app-list-num">Sin IVA</th>
                <th scope="col" class="app-list-num">Mano de obra</th>
                <th scope="col" class="app-list-num">Material</th>
                <th scope="col" class="app-list-num">Descuento</th>
                <th scope="col" class="app-list-num">Total</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($lineas as $linea)
                <tr>
                    <td data-label="Trabajo">
                        <span class="app-list-main">{{ $linea->nombre }}</span>
                        @if (filled($linea->texto) && $linea->texto !== $linea->nombre)<span class="app-list-text app-list-sub">{{ $linea->texto }}</span>@endif
                    </td>
                    <td data-label="Sin IVA" class="app-list-num">{{ $euros($linea->sinIva) }}</td>
                    <td data-label="Mano de obra" class="app-list-num">{{ $euros($linea->mano) }}</td>
                    <td data-label="Material" class="app-list-num">{{ $euros($linea->material) }}</td>
                    <td data-label="Descuento" class="app-list-num">{{ $linea->porcentaje ? number_format($linea->porcentaje, 2, ',', '.') . ' % (−' . $euros($linea->descuento) . ')' : '—' }}</td>
                    <td data-label="Total" class="app-list-num"><strong>{{ $euros($linea->total) }}</strong></td>
                </tr>
            @empty
                <tr><td colspan="6" class="app-list-empty">Este presupuesto no tiene trabajos.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-4 text-right tabular-nums">
    <p class="text-slate-600">Sin IVA {{ $euros($lineas->sum('sinIva')) }} · IVA ({{ $iva }} %) {{ $euros($lineas->sum('iva')) }}@if ($lineas->sum('descuento') > 0) · Descuento −{{ $euros($lineas->sum('descuento')) }}@endif</p>
    <p class="mt-1 text-xl font-bold">Total a pagar: {{ $euros($lineas->sum('total')) }}</p>
</div>

<section class="app-panel mt-5 p-4 sm:p-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h2 class="text-lg font-semibold">Mensaje para el cliente</h2>
        <button type="button" class="app-act" data-copiar="mensaje-cliente">Copiar mensaje</button>
    </div>
    <div id="mensaje-cliente" class="mt-2 break-words text-slate-700">{!! nl2br(e($mensaje)) !!}</div>
</section>

@if(!empty($normalizedPhone))
    <div class="mt-5">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
            <h2 class="text-lg font-semibold">Chat de WhatsApp del cliente</h2>
        </div>

        <div class="rounded border bg-white overflow-hidden" style="width:100%;">
            <div class="px-3 py-2" style="background:#e7f7ee; border-bottom:1px solid #d1f0df;">
                <div style="font-weight:700; color:#166534;">{{ $presupuesto->usuario_nombre }}</div>
                <div style="font-size:12px; color:#4b5563;">{{ $normalizedPhone }} · {{ trim(($presupuesto->bicicleta_marca ?? '') . ' ' . ($presupuesto->bicicleta_nombre ?? '')) }}</div>
                <div style="font-size:12px; margin-top:4px; color: {{ !empty($conversationWindow['is_open']) ? '#166534' : '#92400e' }}; font-weight:600;">
                    @if(!empty($conversationWindow['is_open']))
                        Ventana 24h abierta hasta {{ optional($conversationWindow['expires_at'] ?? null)?->format('d/m H:i') }}
                    @else
                        Ventana 24h cerrada @if(!empty($conversationWindow['expires_at']))(cerro {{ optional($conversationWindow['expires_at'])?->format('d/m H:i') }})@endif
                    @endif
                </div>
            </div>

            <div class="p-3" style="background:#f0f2f5; border-bottom:1px solid #e5e7eb;">
                <div id="factura-chat-messages" class="rounded border bg-white p-3" style="height:42vh; min-height:380px; overflow-y:auto; width:100%;" data-partial-url="{{ route('whatsapp.show', ['phone' => $normalizedPhone, 'partial' => 1]) }}">
                    @include('whatsapp.partials.messages', ['messages' => $embeddedMessages])
                </div>
            </div>

            <form id="factura-chat-send-form" method="POST" action="{{ route('whatsapp.reply', ['phone' => $normalizedPhone]) }}" enctype="multipart/form-data" style="padding:14px; background:#fff;">
                @csrf
                @if(empty($conversationWindow['is_open']))
                    <div class="alert alert-warning" style="font-size:12px; margin-bottom:10px;">
                        La ventana de 24 horas esta cerrada. Para volver a abrir la conversacion debes enviar una plantilla.
                    </div>
                @endif
                <label for="factura-chat-body" style="display:block; font-weight:600; margin-bottom:6px;">Mensaje</label>
                <textarea id="factura-chat-body" name="body" rows="3" placeholder="Escribe un mensaje para este cliente..." style="width:100%; border:1px solid #d1d5db; border-radius:10px; padding:10px; resize:vertical;" {{ empty($conversationWindow['is_open']) ? 'disabled' : '' }}></textarea>

                <div style="display:flex; flex-wrap:wrap; gap:10px; align-items:end; margin-top:10px;">
                    <div style="flex:1 1 260px; min-width:220px;">
                        <label for="factura-chat-image" style="display:block; font-weight:600; margin-bottom:6px;">Imagen</label>
                        <input id="factura-chat-image" type="file" name="image" accept="image/jpeg,image/jpg,image/png,image/webp" style="width:100%;" {{ empty($conversationWindow['is_open']) ? 'disabled' : '' }}>
                    </div>
                    <div style="flex:0 0 auto;">
                        <button id="factura-chat-send-button" type="submit" class="app-btn bg-green-600 text-white hover:bg-green-700" {{ empty($conversationWindow['is_open']) ? 'disabled' : '' }}>
                            Enviar
                        </button>
                    </div>
                </div>

                <div class="mt-2 text-muted" style="font-size: 12px;">Puedes enviar texto o imagen (max 5MB).</div>
                <div id="factura-chat-send-status" class="mt-1" style="font-size:12px; color:#6b7280;"></div>
            </form>
        </div>

        <div class="mt-4">
            <form method="POST" action="{{ route('whatsapp.template', ['phone' => $normalizedPhone]) }}" class="d-inline-block mb-3">
                @csrf
                <input type="hidden" name="template_key" value="saludo">
                <input type="hidden" name="bike_id" value="{{ $presupuesto->bike_id }}">
                <button type="submit" class="app-btn bg-blue-600 text-white hover:bg-blue-700">
                    <i class="fab fa-whatsapp"></i> Avisar problema detectado
                </button>
            </form>

            <div class="flex flex-wrap gap-2">
                <a href="{{ route('presupuesto.enviar', ['clienteId' => $presupuesto->usuario_id, 'presupuestoId' => $presupuesto->id]) }}" data-envio class="app-btn bg-green-600 text-white hover:bg-green-700">
                    <i class="fab fa-whatsapp"></i> Enviar presupuesto por WhatsApp
                </a>
                <a href="{{ route('presupuesto.reenviar', ['clienteId' => $presupuesto->usuario_id, 'presupuestoId' => $presupuesto->id]) }}" data-envio class="app-btn bg-amber-600 text-white hover:bg-amber-700">
                    <i class="fab fa-whatsapp"></i> Insistir cliente
                </a>
            </div>
            <p class="mt-2 rounded-lg bg-amber-50 px-3 py-2 text-xs text-amber-900 border border-amber-200">
                Mensaje tipo plantilla insistencia: "Hola [NOMBRE_CLIENTE], te escribimos de nuevo de Aventura Bike para confirmar si seguimos con la reparacion de tu bicicleta [BICICLETA]. Puedes aceptar el presupuesto desde el enlace o respondernos por aqui. Gracias."
            </p>
        </div>
    </div>
@endif

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const chatBox = document.getElementById('factura-chat-messages');
        const sendForm = document.getElementById('factura-chat-send-form');
        const sendButton = document.getElementById('factura-chat-send-button');
        const sendStatus = document.getElementById('factura-chat-send-status');
        const bodyField = document.getElementById('factura-chat-body');
        const imageField = document.getElementById('factura-chat-image');
        if (!chatBox) {
            return;
        }

        const partialUrl = chatBox.dataset.partialUrl;
        if (!partialUrl) {
            return;
        }

        let refreshInFlight = false;
        let lastRenderedSignature = '';

        const getSignature = function (root) {
            const inner = root.querySelector('#chat-messages-inner');
            if (!inner) {
                return '';
            }

            const count = inner.dataset.count ?? '';
            const firstId = inner.dataset.firstId ?? '';
            const lastId = inner.dataset.lastId ?? '';

            return [count, firstId, lastId].join('|');
        };

        lastRenderedSignature = getSignature(chatBox);

        const refreshMessages = async function () {
            if (document.hidden || refreshInFlight) {
                return;
            }

            refreshInFlight = true;

            try {
                const url = new URL(partialUrl, window.location.origin);
                url.searchParams.set('_t', Date.now().toString());

                const response = await fetch(url.toString(), {
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    cache: 'no-store',
                });

                if (!response.ok) {
                    refreshInFlight = false;
                    return;
                }

                const html = await response.text();
                const parserHost = document.createElement('div');
                parserHost.innerHTML = html;
                const incomingSignature = getSignature(parserHost);

                if (incomingSignature === lastRenderedSignature) {
                    refreshInFlight = false;
                    return;
                }

                chatBox.innerHTML = html;
                lastRenderedSignature = incomingSignature;
            } catch (error) {
                // silencioso para reintentar en el siguiente ciclo
            } finally {
                refreshInFlight = false;
            }
        };

        refreshMessages();
        document.addEventListener('visibilitychange', function () {
            if (!document.hidden) {
                refreshMessages();
            }
        });

        setInterval(refreshMessages, 5000);

        if (!sendForm) {
            return;
        }

        let sendInFlight = false;

        sendForm.addEventListener('submit', async function (event) {
            event.preventDefault();

            if (sendInFlight) {
                return;
            }

            sendInFlight = true;
            if (sendButton) {
                sendButton.disabled = true;
                sendButton.textContent = 'Enviando...';
            }
            if (sendStatus) {
                sendStatus.textContent = 'Enviando mensaje...';
                sendStatus.style.color = '#6b7280';
            }

            try {
                const formData = new FormData(sendForm);
                const response = await fetch(sendForm.action, {
                    method: 'POST',
                    body: formData,
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    credentials: 'same-origin',
                });

                if (!response.ok) {
                    let errorMessage = 'No se pudo enviar el mensaje.';
                    try {
                        const payload = await response.json();
                        if (payload && payload.message) {
                            errorMessage = payload.message;
                        }
                    } catch (parseError) {
                        // no-op
                    }
                    throw new Error(errorMessage);
                }

                if (bodyField) {
                    bodyField.value = '';
                }
                if (imageField) {
                    imageField.value = '';
                }

                if (sendStatus) {
                    sendStatus.textContent = 'Mensaje enviado.';
                    sendStatus.style.color = '#166534';
                }

                await refreshMessages();
            } catch (error) {
                if (sendStatus) {
                    sendStatus.textContent = error && error.message ? error.message : 'No se pudo enviar el mensaje.';
                    sendStatus.style.color = '#b91c1c';
                }
            } finally {
                sendInFlight = false;
                if (sendButton) {
                    sendButton.disabled = false;
                    sendButton.textContent = 'Enviar';
                }
            }
        });
    });
</script>



@endsection
