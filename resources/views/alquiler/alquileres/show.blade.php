@extends('layouts.app2')

@section('content')
@php
    $cliente = $alquiler->usuario;
    $abierto = $alquiler->estaAbierto();
    $enCurso = $alquiler->estado === 'activo';
    $dias = \App\Models\Alquiler::dias($alquiler->fecha_inicio, $alquiler->fecha_fin);
    $fecha = fn ($dia) => \Carbon\Carbon::parse($dia)->format('d/m/Y');
    $euros = fn ($importe) => number_format((float) $importe, 2, ',', '.') . ' €';
@endphp

<div class="mb-5 flex flex-wrap items-start justify-between gap-4">
    <div>
        <h1 class="app-title">{{ $cliente->nombre ?? 'Sin cliente' }}</h1>
        <p class="mt-1 flex flex-wrap items-center gap-2 text-slate-600">
            Alquiler #{{ $alquiler->id }} · {{ $alquiler->web ? 'Web' : 'Tienda' }} · {{ $alquiler->created_at?->format('d/m/Y') }}
            @include('alquiler.alquileres.partials.estado')
        </p>
    </div>
    <div class="flex flex-wrap items-center gap-2">
        <a href="{{ route('alquileres.edit', $alquiler) }}" class="app-act">Editar</a>
        @if ($abierto)
            <form action="{{ route('alquileres.finalizar', $alquiler) }}" method="POST"
                onsubmit="return confirm(@js($enCurso ? '¿Finalizar el alquiler? Todo el material queda como devuelto y se borran las fotos del DNI.' : '¿El cliente se lleva ya el material? La reserva pasa a estar activa.'))">
                @csrf
                @method('PATCH')
                <input type="hidden" name="nuevo" value="{{ $enCurso ? 'finalizado' : 'activo' }}">
                <button type="submit" class="app-btn {{ $enCurso ? 'app-btn-danger' : 'app-btn-success' }}">{{ $enCurso ? 'Finalizar alquiler' : 'Entregar material' }}</button>
            </form>
        @endif
    </div>
</div>

@if (filled($alquiler->observaciones))
    <div class="mb-5 rounded-lg border border-amber-300 bg-amber-50 p-4 text-amber-900">
        <p class="font-semibold">Notas</p>
        <p class="mt-1 whitespace-pre-line break-words">{{ $alquiler->observaciones }}</p>
    </div>
@endif
@if ($alquiler->fallo && filled($alquiler->incidencia))
    <div class="mb-5 rounded-lg border border-red-300 bg-red-50 p-4 text-red-800">
        <p class="font-semibold">Problema de stock en la reserva</p>
        <p class="mt-1 whitespace-pre-line break-words">{{ $alquiler->incidencia }}</p>
        @if ($abierto)<p class="mt-2 text-sm">Cuando esté resuelto, desmárcalo en Editar.</p>@endif
    </div>
@endif

<div class="mb-6 grid grid-cols-1 gap-5 md:grid-cols-2">
    <section class="app-panel p-4 sm:p-6">
        <h2 class="mb-3 text-lg font-semibold">Cliente</h2>
        @if ($cliente)
            <dl class="grid grid-cols-[auto,1fr] gap-x-4 gap-y-2">
                <dt class="text-slate-600">Teléfono</dt>
                <dd><a href="tel:{{ preg_replace('/[^\d+]/', '', $cliente->telefono) }}" class="font-semibold text-sky-700 underline">{{ $cliente->telefono }}</a></dd>
                <dt class="text-slate-600">Correo</dt>
                <dd class="break-all">{{ $cliente->email ?: '—' }}</dd>
                <dt class="text-slate-600">DNI</dt>
                <dd>{{ $cliente->dni ?: '—' }}</dd>
                <dt class="text-slate-600">Dirección</dt>
                <dd class="break-words">{{ $cliente->direccion ?: '—' }}</dd>
            </dl>
        @else
            <p class="text-slate-600">Este alquiler ya no tiene cliente.</p>
        @endif
    </section>
    <section class="app-panel p-4 sm:p-6">
        <h2 class="mb-3 text-lg font-semibold">Fechas e importe</h2>
        <dl class="grid grid-cols-[auto,1fr] gap-x-4 gap-y-2">
            <dt class="text-slate-600">Fechas</dt>
            <dd>{{ $fecha($alquiler->fecha_inicio) }}@if ($dias > 1) – {{ $fecha($alquiler->fecha_fin) }}@endif ({{ $dias }} {{ $dias === 1 ? 'día' : 'días' }})</dd>
            <dt class="text-slate-600">Total</dt>
            <dd class="text-lg font-bold tabular-nums">{{ $euros($alquiler->total_precio) }}</dd>
            @if ($alquiler->descuento > 0)
                <dt class="text-slate-600">Descuento</dt>
                <dd class="tabular-nums">{{ $euros($alquiler->descuento) }} (ya restado)</dd>
            @endif
            @if ($alquiler->reserva_precio > 0)
                <dt class="text-slate-600">Reserva</dt>
                <dd class="tabular-nums">{{ $euros($alquiler->reserva_precio) }}</dd>
                <dt class="text-slate-600">Quedan</dt>
                <dd class="font-semibold tabular-nums">{{ $euros($alquiler->total_precio - $alquiler->reserva_precio) }}</dd>
            @endif
        </dl>
    </section>
</div>

<h2 class="mb-3 text-lg font-semibold">Material</h2>
<div class="app-list-wrap">
    <table class="app-list">
        <thead>
            <tr>
                <th scope="col">Material</th>
                <th scope="col" class="whitespace-nowrap">Desde</th>
                <th scope="col" class="whitespace-nowrap">Hasta</th>
                <th scope="col" class="app-list-num">Descuento</th>
                <th scope="col" class="app-list-num">Importe</th>
                <th scope="col" class="app-list-num">Reserva</th>
                @if ($enCurso)<th scope="col" class="app-list-actions">Devolución</th>@endif
            </tr>
        </thead>
        <tbody>
            @forelse ($alquiler->materiales as $material)
                <tr>
                    <td data-label="Material"><span class="app-list-main">{{ $material->nombre_completo }}</span><span class="app-list-sub">{{ $material->tipo_texto }}</span></td>
                    <td data-label="Desde" class="whitespace-nowrap">{{ $fecha($material->pivot->fecha_inicio) }}</td>
                    <td data-label="Hasta" class="whitespace-nowrap">{{ $fecha($material->pivot->fecha_fin) }}</td>
                    <td data-label="Descuento" class="app-list-num">{{ $euros($material->pivot->descuento) }}</td>
                    <td data-label="Importe" class="app-list-num">{{ $euros($material->pivot->subtotal) }}</td>
                    <td data-label="Reserva" class="app-list-num">{{ $euros($material->pivot->reserva_precio) }}</td>
                    @if ($enCurso)
                        <td data-label="Devolución" class="app-list-actions">
                            <div class="app-acts">
                                @if ($material->pivot->estado === 'finalizado')
                                    <span class="app-status app-status-success">Devuelto</span>
                                @else
                                    <form action="{{ route('alquileres.material.devolver', $material->pivot->id) }}" method="POST" onsubmit="return confirm('¿Marcar como devuelto?')">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="app-act app-act-success">Marcar devuelto</button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    @endif
                </tr>
            @empty
                <tr><td colspan="7" class="app-list-empty">
                    {{ $abierto ? 'Todavía no tiene material.' : 'El material de este alquiler ya no está en la aplicación.' }}
                    @if ($abierto) <a href="{{ route('alquileres.edit', $alquiler) }}" class="font-semibold text-sky-700 underline">Añadirlo</a>@endif
                </td></tr>
            @endforelse
        </tbody>
    </table>
</div>

@if ($abierto)
    <h2 class="mb-3 mt-6 text-lg font-semibold">Fotos del DNI</h2>
    @if ($alquiler->fotos->isEmpty())
        <p class="text-slate-600">No hay ninguna. Se pueden subir en Editar.</p>
    @else
        <div class="flex flex-wrap gap-3">
            @foreach ($alquiler->fotos as $foto)
                <a href="{{ route('admin.dni.mostrar', $foto->id) }}" target="_blank" rel="noopener" title="Ver en grande">
                    <img src="{{ route('admin.dni.mostrar', $foto->id) }}" alt="Foto {{ $loop->iteration }} del DNI" class="h-32 rounded-lg border border-slate-300" loading="lazy">
                </a>
            @endforeach
        </div>
    @endif
@endif

<a href="{{ route($abierto ? 'alquileres.index' : 'alquileres.finalizado') }}" class="app-act mt-6">← Volver al listado</a>
@endsection
