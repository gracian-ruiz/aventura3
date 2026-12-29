@extends('layouts.app2')

@section('content')
@php
    $campo = 'w-full rounded-lg border border-slate-300 px-3 py-2 text-base';
    $etiqueta = 'mb-1 block text-sm font-medium text-slate-600';
@endphp
<div class="mb-5">
    <h1 class="app-title">Nuevo alquiler</h1>
    <p class="text-slate-600">{{ collect([$usuario_alquiler->nombre, $usuario_alquiler->telefono, $usuario_alquiler->dni])->filter()->implode(' · ') }}</p>
</div>

<form action="{{ route('alquiler.store', $usuario_alquiler) }}" method="POST" enctype="multipart/form-data">
    @csrf
    <div class="grid grid-cols-1 items-start gap-5 lg:grid-cols-3">
        <div class="min-w-0 space-y-5 lg:col-span-2">
            @include('alquiler.alquileres.partials.material', [
                'inicio' => old('fecha_inicio', today()->toDateString()),
                'fin' => old('fecha_fin', today()->toDateString()),
            ])
        </div>
        <section class="app-panel space-y-5 p-4 sm:p-6">
            <h2 class="text-lg font-semibold">Datos del alquiler</h2>
            <fieldset>
                <legend class="{{ $etiqueta }}">¿Se lo lleva ya?</legend>
                <div class="grid grid-cols-2 gap-2">
                    @foreach (['reservado' => 'No, es una reserva', 'activo' => 'Sí, se lo lleva'] as $valor => $texto)
                        <label class="cursor-pointer">
                            <input type="radio" name="estado" value="{{ $valor }}" class="peer sr-only" @checked(old('estado', 'reservado') === $valor)>
                            <span class="flex h-full items-center justify-center rounded-lg border border-slate-300 px-2 py-2 text-center text-sm font-semibold hover:border-sky-400 peer-checked:border-sky-700 peer-checked:bg-sky-700 peer-checked:text-white peer-focus-visible:ring-2 peer-focus-visible:ring-sky-500 peer-focus-visible:ring-offset-2">{{ $texto }}</span>
                        </label>
                    @endforeach
                </div>
            </fieldset>
            <div>
                <label for="observaciones" class="{{ $etiqueta }}">Notas (opcional)</label>
                <textarea name="observaciones" id="observaciones" rows="3" maxlength="1000" class="{{ $campo }}">{{ old('observaciones') }}</textarea>
            </div>
            <div>
                @include('alquiler.alquileres.partials.fotos')
            </div>
        </section>
    </div>
    @include('alquiler.alquileres.partials.total', ['boton' => 'Guardar alquiler'])
</form>
@endsection
