@extends('layouts.app')

@push('head')
    @include('layouts.librerias.select2')
@endpush

@php
    $campo = 'w-full rounded-lg border border-slate-300 px-3 py-2 text-base';
    $etiqueta = 'mb-1 block font-medium text-slate-700';
    $opcional = old('tipo_fecha') === 'opcional';
    $volver = route('bikes.revisions.index', array_filter(['bike' => $bike->id, 'from' => old('from', request('from'))]));
@endphp

@section('content')
<x-breadcrumbs :items="[
    ['name' => 'Inicio', 'url' => route('dashboard')],
    ['name' => 'Revisiones', 'url' => $volver],
    ['name' => 'Nueva revisión']
]" />
<h1 class="app-title mt-4">Nueva revisión</h1>
<p class="mb-4 text-slate-600">{{ trim($bike->marca . ' ' . $bike->nombre) }}@if ($bike->user) · {{ $bike->user->name }}@endif</p>

<form action="{{ route('bikes.revisions.store', $bike->id) }}" method="POST" class="app-panel p-4 sm:p-6">
    @csrf
    <input type="hidden" name="from" value="{{ old('from', request('from')) }}">
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
        <div class="sm:col-span-2">
            <label for="componentes" class="{{ $etiqueta }}">Componentes revisados</label>
            <select name="componentes[]" id="componentes" class="{{ $campo }}" multiple required>
                @foreach ($componentes as $componente)
                    <option value="{{ $componente->id }}" @selected(in_array((string) $componente->id, array_map('strval', (array) old('componentes', [])), true))>{{ $componente->nombre }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="fecha_revision" class="{{ $etiqueta }}">Fecha de la revisión</label>
            <input type="date" name="fecha_revision" id="fecha_revision" class="{{ $campo }}" value="{{ old('fecha_revision', now()->toDateString()) }}" required>
        </div>
        <fieldset>
            <legend class="{{ $etiqueta }}">Próxima revisión</legend>
            <div class="flex flex-wrap items-center gap-x-5 gap-y-2">
                <label class="flex items-center gap-2"><input type="radio" name="tipo_fecha" value="fija" @checked(!$opcional)> Según cada componente</label>
                <label class="flex items-center gap-2"><input type="radio" name="tipo_fecha" value="opcional" @checked($opcional)> Otra fecha</label>
            </div>
            <input type="date" name="proxima_revision" id="proxima_revision" aria-label="Fecha de la próxima revisión" class="{{ $campo }} mt-2 {{ $opcional ? '' : 'hidden' }}" value="{{ old('proxima_revision') }}" @required($opcional)>
        </fieldset>
        <div class="sm:col-span-2">
            <label for="descripcion" class="{{ $etiqueta }}">Qué se ha hecho</label>
            <textarea name="descripcion" id="descripcion" rows="3" maxlength="1000" class="{{ $campo }}" required>{{ old('descripcion') }}</textarea>
        </div>
    </div>
    <div class="mt-6 flex items-center justify-between gap-3">
        <a href="{{ $volver }}" class="app-act">Cancelar</a>
        <button type="submit" class="app-btn app-btn-success">Guardar revisión</button>
    </div>
</form>

<script>
    $(function () {
        $('#componentes').select2({ placeholder: 'Busca y añade uno o varios componentes', width: '100%' });
    });
    document.querySelectorAll('[name="tipo_fecha"]').forEach((radio) => radio.addEventListener('change', () => {
        const fecha = document.getElementById('proxima_revision');
        fecha.required = radio.value === 'opcional';
        fecha.classList.toggle('hidden', !fecha.required);
    }));
</script>
@endsection
