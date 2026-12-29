@extends('layouts.app')

@section('content')
<x-breadcrumbs :items="[
    ['name' => 'Inicio', 'url' => route('dashboard')],
    ['name' => 'Usuarios', 'url' => route('users.index')],
    ['name' => 'Editar usuario']
]" />
<h1 class="app-title mt-4 mb-4">Editar usuario</h1>

<form action="{{ route('users.update', $user->id) }}" method="POST" class="app-panel p-4 sm:p-6">
    @csrf
    @method('PUT')
    @include('users.partials.campos')
    <div class="mt-6 flex items-center justify-between gap-3">
        <a href="{{ route('users.index') }}" class="app-act">Cancelar</a>
        <button type="submit" class="app-btn app-btn-success">Guardar cambios</button>
    </div>
</form>
@endsection
