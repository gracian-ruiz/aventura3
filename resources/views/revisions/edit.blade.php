@extends('layouts.app')

@push('head')
    @include('layouts.librerias.select2')
@endpush

@php
    $campo = 'w-full rounded-lg border border-slate-300 px-3 py-2 text-base';
    $etiqueta = 'mb-1 block font-medium text-slate-700';
    $dia = fn ($fecha) => $fecha ? substr($fecha, 0, 10) : null;
    $volver = route('bikes.revisions.index', array_filter(['bike' => $bike->id, 'from' => old('from', request('from'))]));
@endphp

@section('content')
<x-breadcrumbs :items="[
    ['name' => 'Inicio', 'url' => route('dashboard')],
    ['name' => 'Revisiones', 'url' => $volver],
    ['name' => 'Editar revisión']
]" />
<h1 class="app-title mt-4">Editar revisión</h1>
<p class="mb-4 text-slate-600">{{ trim($bike->marca . ' ' . $bike->nombre) }}@if ($bike->user) · {{ $bike->user->name }}@endif</p>

<form action="{{ route('bikes.revisions.update', [$bike->id, $revision->id]) }}" method="POST" class="app-panel p-4 sm:p-6">
    @csrf
    @method('PUT')
    <input type="hidden" name="from" value="{{ old('from', request('from')) }}">
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
        <div class="sm:col-span-2">
            <label for="componente_id" class="{{ $etiqueta }}">Componente</label>
            <select name="componente_id" id="componente_id" class="{{ $campo }}" required>
                <option value=""></option>
                @foreach ($componentes as $componente)
                    <option value="{{ $componente->id }}" @selected((string) old('componente_id', $revision->componente_id) === (string) $componente->id)>{{ $componente->nombre }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="fecha_revision" class="{{ $etiqueta }}">Fecha de la revisión</label>
            <input type="date" name="fecha_revision" id="fecha_revision" class="{{ $campo }}" value="{{ old('fecha_revision', $dia($revision->fecha_revision)) }}" required>
        </div>
        <div>
            <label for="proxima_revision" class="{{ $etiqueta }}">Próxima revisión (opcional)</label>
            <input type="date" name="proxima_revision" id="proxima_revision" class="{{ $campo }}" value="{{ old('proxima_revision', $dia($revision->proxima_revision)) }}">
        </div>
        <div class="sm:col-span-2">
            <label for="descripcion" class="{{ $etiqueta }}">Qué se ha hecho</label>
            <textarea name="descripcion" id="descripcion" rows="3" maxlength="1000" class="{{ $campo }}" required>{{ old('descripcion', $revision->descripcion) }}</textarea>
        </div>
    </div>
    <div class="mt-6 flex items-center justify-between gap-3">
        <a href="{{ $volver }}" class="app-act">Cancelar</a>
        <button type="submit" class="app-btn app-btn-success">Guardar cambios</button>
    </div>
</form>

<script>
    $(function () {
        $('#componente_id').select2({ placeholder: 'Busca un componente', width: '100%' });
    });
</script>
@endsection
