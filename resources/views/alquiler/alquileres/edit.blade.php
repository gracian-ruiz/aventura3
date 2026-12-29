@extends('layouts.app2')

@section('content')
@php
    $campo = 'w-full rounded-lg border border-slate-300 px-3 py-2 text-base';
    $etiqueta = 'mb-1 block text-sm font-medium text-slate-600';
    $abierto = $alquiler->estaAbierto();
    $fecha = fn ($dia) => \Carbon\Carbon::parse($dia)->format('d/m/Y');
    $euros = fn ($importe) => number_format((float) $importe, 2, ',', '.') . ' €';
    $conIncidencia = $alquiler->web || $alquiler->fallo || filled($alquiler->incidencia);
@endphp
<div class="mb-5">
    <h1 class="app-title">Editar alquiler <span class="text-slate-500">#{{ $alquiler->id }}</span></h1>
    <p class="text-slate-600">{{ collect([$alquiler->usuario?->nombre ?? 'Sin cliente', $alquiler->usuario?->telefono])->filter()->implode(' · ') }}</p>
</div>

<form action="{{ route('alquileres.update', $alquiler) }}" method="POST" enctype="multipart/form-data" class="app-panel p-4 sm:p-6">
    @csrf
    @method('PUT')
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
        <div>
            <label for="estado" class="{{ $etiqueta }}">Estado</label>
            @if ($abierto)
                <select name="estado" id="estado" class="{{ $campo }}">
                    <option value="reservado" @selected(old('estado', $alquiler->estado) === 'reservado')>Reserva</option>
                    <option value="activo" @selected(old('estado', $alquiler->estado) === 'activo')>Activo (se lo ha llevado)</option>
                </select>
            @else
                <p class="py-2 font-semibold">{{ ucfirst($alquiler->estado) }}</p>
            @endif
        </div>
        <div>
            <label for="total_precio" class="{{ $etiqueta }}">Total a cobrar (€)</label>
            <input type="number" name="total_precio" id="total_precio" value="{{ old('total_precio', $alquiler->total_precio ?? 0) }}" min="0" step="0.01" inputmode="decimal" class="{{ $campo }}" required>
        </div>
        <div>
            <label for="descuento" class="{{ $etiqueta }}">Descuento ya aplicado (€)</label>
            <input type="number" name="descuento" id="descuento" value="{{ old('descuento', $alquiler->descuento ?? 0) }}" min="0" step="0.01" inputmode="decimal" class="{{ $campo }}">
            <p class="mt-1 text-sm text-slate-600">Es solo informativo: el total ya lo lleva restado.</p>
        </div>
        <div class="sm:col-span-3">
            <label for="observaciones" class="{{ $etiqueta }}">Notas (opcional)</label>
            <textarea name="observaciones" id="observaciones" rows="3" maxlength="5000" class="{{ $campo }}">{{ old('observaciones', $alquiler->observaciones) }}</textarea>
        </div>
        @if ($conIncidencia)
            <div class="sm:col-span-3">
                <label for="incidencia" class="{{ $etiqueta }}">Incidencia de la reserva web</label>
                <textarea name="incidencia" id="incidencia" rows="3" maxlength="5000" class="{{ $campo }}">{{ old('incidencia', $alquiler->incidencia) }}</textarea>
                <label class="mt-2 inline-flex items-center gap-2">
                    <input type="hidden" name="fallo" value="0">
                    <input type="checkbox" name="fallo" value="1" class="rounded border-slate-300" @checked(old('fallo', $alquiler->fallo))>
                    Hay un problema de stock sin resolver
                </label>
            </div>
        @endif
        @if ($abierto)
            <div class="sm:col-span-3">
                @include('alquiler.alquileres.partials.fotos', ['rotulo' => $alquiler->fotos->isEmpty() ? 'Fotos del DNI (opcional)' : 'Añadir más fotos del DNI (ya hay ' . $alquiler->fotos->count() . ')'])
            </div>
        @endif
    </div>
    <div class="mt-6 flex items-center justify-between gap-3">
        <a href="{{ route($abierto ? 'alquileres.index' : 'alquileres.finalizado') }}" class="app-act">Cancelar</a>
        <button type="submit" class="app-btn app-btn-success">Guardar cambios</button>
    </div>
</form>

<h2 class="mb-3 mt-8 text-lg font-semibold">Material de este alquiler</h2>
<div class="app-list-wrap">
    <table class="app-list">
        <thead>
            <tr>
                <th scope="col">Material</th>
                <th scope="col" class="whitespace-nowrap">Desde</th>
                <th scope="col" class="whitespace-nowrap">Hasta</th>
                <th scope="col" class="app-list-num">Importe</th>
                <th scope="col" class="app-list-num">Reserva</th>
                @if ($abierto)<th scope="col" class="app-list-actions">Acciones</th>@endif
            </tr>
        </thead>
        <tbody>
            @forelse ($alquiler->materiales as $material)
                <tr>
                    <td data-label="Material"><span class="app-list-main">{{ $material->nombre_completo }}</span><span class="app-list-sub">{{ $material->tipo_texto }}</span></td>
                    <td data-label="Desde" class="whitespace-nowrap">{{ $fecha($material->pivot->fecha_inicio) }}</td>
                    <td data-label="Hasta" class="whitespace-nowrap">{{ $fecha($material->pivot->fecha_fin) }}</td>
                    <td data-label="Importe" class="app-list-num">{{ $euros($material->pivot->subtotal) }}</td>
                    <td data-label="Reserva" class="app-list-num">{{ $euros($material->pivot->reserva_precio) }}</td>
                    @if ($abierto)
                        <td data-label="Acciones" class="app-list-actions">
                            <div class="app-acts">
                                <form action="{{ route('alquileres.materiales.destroy', $material->pivot->id) }}" method="POST" onsubmit="return confirm('¿Quitar este material del alquiler?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="app-act app-act-danger">Quitar</button>
                                </form>
                            </div>
                        </td>
                    @endif
                </tr>
            @empty
                <tr><td colspan="6" class="app-list-empty">Todavía no tiene material.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

@if ($abierto)
    <details class="mt-5" @if ($alquiler->materiales->isEmpty() || old('materiales')) open @endif>
        <summary class="app-act cursor-pointer">+ Añadir material</summary>
        <form action="{{ route('alquileres.addMateriales', $alquiler) }}" method="POST" class="mt-4 space-y-5">
            @csrf
            @include('alquiler.alquileres.partials.material', [
                'inicio' => old('fecha_inicio', $alquiler->fecha_inicio),
                'fin' => old('fecha_fin', $alquiler->fecha_fin),
            ])
            @include('alquiler.alquileres.partials.total', ['boton' => 'Añadir material'])
        </form>
    </details>
@endif
@endsection
