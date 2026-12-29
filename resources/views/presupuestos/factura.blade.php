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
    [$estado, $color] = match (true) {
        $presupuesto->estado === 'denegado' => ['Denegado', 'app-status-danger'],
        $presupuesto->estado === 'completada' => ['Terminado', 'app-status-success'],
        !$enListado => ['Aprobado, está en Órdenes', 'app-status-success'],
        $lineas->isEmpty() => ['Sin trabajos', 'app-status-warning'],
        $noEntregado => ['WhatsApp no entregado', 'app-status-danger'],
        (bool) $presupuesto->presupuesto_enviado => ['Enviado al cliente', 'app-status-success'],
        default => ['Sin enviar', ''],
    };
    $secundario = 'app-btn border border-slate-300 bg-white text-slate-700 hover:bg-slate-50';
@endphp

<div class="mb-5 flex flex-wrap items-start justify-between gap-3">
    <div class="min-w-0">
        <div class="flex flex-wrap items-center gap-3">
            <h1 class="app-title">Presupuesto {{ $presupuesto->id }}</h1>
            <span class="app-status {{ $color }}">{{ $estado }}</span>
        </div>
        <p class="break-words text-slate-600">
            {{ $presupuesto->usuario_nombre }} · {{ trim(($presupuesto->bicicleta_marca ?? '') . ' ' . ($presupuesto->bicicleta_nombre ?? '')) }} · {{ $normalizedPhone ?: 'Sin teléfono válido para WhatsApp' }}
        </p>
    </div>
    <div class="flex flex-wrap gap-2">
        <a href="{{ route('presupuestos.index', $indexContext ?? []) }}" class="app-btn bg-gray-500 text-white hover:bg-gray-600">Volver</a>
        @if ($enListado)
            <a href="{{ route('presupuestos.edit', array_merge(['presupuesto' => $presupuesto->id], $indexContext ?? [])) }}" class="{{ $secundario }}">Editar</a>
        @endif
        <a href="{{ route('presupuestos.pdf', $presupuesto->id) }}" class="app-btn app-btn-pdf">Descargar PDF</a>
    </div>
</div>

<section class="app-panel mb-5 p-4 sm:p-6">
    <div class="flex flex-wrap items-baseline justify-between gap-x-4 gap-y-1">
        <h2 class="text-lg font-semibold">Enviar al cliente</h2>
        <p class="text-xl font-bold tabular-nums">Total: {{ $euros($lineas->sum('total')) }}</p>
    </div>
    @if ($lineas->isEmpty())
        <p class="mt-1 text-amber-800">Todavía no tiene trabajos: añádelos en «Editar» antes de enviarlo.</p>
    @elseif (!$normalizedPhone && blank($presupuesto->usuario_email))
        <p class="mt-1 text-amber-800">Este cliente no tiene teléfono ni correo. Añádelos en <a href="{{ route('users.edit', $presupuesto->usuario_id) }}" class="font-semibold underline">su ficha</a>.</p>
    @else
        @if ($presupuesto->estado === 'denegado')
            <p class="mt-1 text-amber-800">Está denegado. Si lo cambias o se lo envías otra vez con estos botones, el cliente podrá volver a contestar.</p>
        @endif
        @if ($noEntregado)
            <p class="mt-1 font-medium text-red-700">El último WhatsApp no le ha llegado. Comprueba el teléfono en <a href="{{ route('users.edit', $presupuesto->usuario_id) }}" class="underline">su ficha</a> o llámale.</p>
        @endif
        @if (preg_match('/^(34)?[89]\d{8}$/', $normalizedPhone))
            <p class="mt-1 text-amber-800">Su teléfono es un fijo, que normalmente no recibe WhatsApp: mejor por correo o llámale.</p>
        @endif
        <div class="mt-3 flex flex-wrap gap-3">
            @if ($normalizedPhone)
                <a href="{{ route('presupuesto.enviar', ['clienteId' => $presupuesto->usuario_id, 'presupuestoId' => $presupuesto->id]) }}" data-envio class="app-btn app-btn-success">Enviar por WhatsApp</a>
                <a href="{{ route('presupuesto.reenviar', ['clienteId' => $presupuesto->usuario_id, 'presupuestoId' => $presupuesto->id]) }}" data-envio class="{{ $secundario }}">Insistir por WhatsApp</a>
            @endif
            @if (filled($presupuesto->usuario_email))
                <a href="{{ route('enviar.presupuesto.correo', $presupuesto->id) }}" data-envio class="{{ $secundario }}">Enviar por correo</a>
            @endif
        </div>
        <p class="mt-2 break-words text-sm text-slate-600">
            {{ collect([$normalizedPhone ? "WhatsApp: $normalizedPhone" : 'Sin teléfono', filled($presupuesto->usuario_email) ? "Correo: $presupuesto->usuario_email" : 'Sin correo'])->join(' · ') }}.
            @if ($normalizedPhone) «Insistir» le recuerda que tiene este presupuesto pendiente y que puede aceptarlo desde el enlace.@endif
        </p>
    @endif

    <details class="mt-4 border-t border-slate-200 pt-4">
        <summary class="cursor-pointer font-semibold">Mensaje para copiar y enviarlo tú</summary>
        <div id="mensaje-cliente" class="mt-3 break-words text-slate-700">{!! nl2br(e($mensaje)) !!}</div>
        <button type="button" class="app-act mt-3" data-copiar="mensaje-cliente">Copiar mensaje</button>
    </details>
</section>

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

@if ($normalizedPhone)
    <section class="app-panel mt-5 overflow-hidden">
        <div class="flex flex-wrap items-center justify-between gap-3 px-4 pb-2 pt-4 sm:px-6">
            <h2 class="text-lg font-semibold">WhatsApp con {{ $presupuesto->usuario_nombre }}</h2>
            <form method="POST" action="{{ route('whatsapp.template', ['phone' => $normalizedPhone]) }}">
                @csrf
                <input type="hidden" name="template_key" value="saludo">
                <input type="hidden" name="bike_id" value="{{ $presupuesto->bike_id }}">
                <button type="submit" class="app-act">Avisar problema detectado</button>
            </form>
        </div>
        @include('whatsapp.partials.chat', [
            'telefono' => $normalizedPhone, 'mensajes' => $embeddedMessages, 'ventana' => $conversationWindow,
            'alto' => 'h-[45vh] min-h-[300px]', 'paraEmpezar' => 'Envíale el presupuesto',
        ])
    </section>
@endif

@endsection
