@extends('layouts.app')

@push('head')
    @include('layouts.librerias.select2')
@endpush

@section('content')
@php
    $desdeCliente = request('from') === 'user_bikes' || old('redirect_to') === 'user.bikes';
    $volver = $desdeCliente ? route('users.bikes', $bike->user_id) : route('bikes.index');
@endphp

<x-breadcrumbs :items="[
    ['name' => 'Inicio', 'url' => route('dashboard')],
    ['name' => $desdeCliente ? 'Bicicletas del cliente' : 'Bicicletas', 'url' => $volver],
    ['name' => 'Editar bicicleta']
]" />
<h1 class="app-title mt-4 mb-4">Editar bicicleta</h1>

<form action="{{ route('bikes.update', $bike->id) }}" method="POST" class="app-panel p-4 sm:p-6">
    @csrf
    @method('PUT')
    @if ($desdeCliente)
        <input type="hidden" name="redirect_to" value="user.bikes">
    @endif
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
        @include('bikes.partials.cliente', ['elegido' => old('user_id', $bike->user_id)])
        @include('bikes.partials.campos')
    </div>
    <div class="mt-6 flex items-center justify-between gap-3">
        <a href="{{ $volver }}" class="app-act">Cancelar</a>
        <button type="submit" class="app-btn app-btn-success">Guardar cambios</button>
    </div>
</form>
@endsection
