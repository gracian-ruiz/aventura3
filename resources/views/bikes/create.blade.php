@extends('layouts.app')

@push('head')
    @include('layouts.librerias.select2')
@endpush

@section('content')
<x-breadcrumbs :items="[
    ['name' => 'Inicio', 'url' => route('dashboard')],
    ['name' => 'Bicicletas', 'url' => route('bikes.index')],
    ['name' => 'Nueva bicicleta']
]" />
<h1 class="app-title mt-4 mb-4">Nueva bicicleta</h1>

<form action="{{ route('bikes.store') }}" method="POST" class="app-panel p-4 sm:p-6">
    @csrf
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
        @include('bikes.partials.cliente', ['elegido' => old('user_id')])
        @include('bikes.partials.campos', ['bike' => null])
    </div>
    <div class="mt-6 flex items-center justify-between gap-3">
        <a href="{{ route('bikes.index') }}" class="app-act">Cancelar</a>
        <button type="submit" class="app-btn app-btn-success">Guardar bicicleta</button>
    </div>
</form>
@endsection
