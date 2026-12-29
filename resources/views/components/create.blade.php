@extends('layouts.app')

@section('content')
<x-breadcrumbs :items="[
    ['name' => 'Inicio', 'url' => route('dashboard')],
    ['name' => 'Componentes', 'url' => route('components.index')],
    ['name' => 'Nuevo componente']
]" />
<h1 class="app-title mt-4 mb-4">Nuevo componente</h1>

<form action="{{ route('components.store') }}" method="POST" class="app-panel p-4 sm:p-6">
    @csrf
    @include('components.partials.campos', ['component' => null])
    <div class="mt-6 flex items-center justify-between gap-3">
        <a href="{{ route('components.index') }}" class="app-act">Cancelar</a>
        <button type="submit" class="app-btn app-btn-success">Guardar componente</button>
    </div>
</form>
@endsection
