@extends('layouts.app')

@push('head')
    @include('layouts.librerias.select2')
@endpush

@section('content')
@php
    $fromUserBikes = request('from') === 'user_bikes';
    $backUrl = $fromUserBikes ? route('users.bikes', $bike->user_id) : route('bikes.index');
    $breadcrumbName = $fromUserBikes ? 'Bicicletas de Usuario' : 'Bicicletas';
@endphp

<x-breadcrumbs :items="[
    ['name' => 'Inicio', 'url' => route('dashboard')],
    ['name' => $breadcrumbName, 'url' => $backUrl],
    ['name' => 'Editar Bicicleta']
]" />
<div class="w-full mt-8">
    <div class="flex items-center justify-between mb-4">
        <h1 class="text-2xl font-bold">Editar Bicicleta</h1>
        <a href="{{ $backUrl }}" class="px-4 py-2 bg-gray-500 text-white rounded-md hover:bg-gray-600 transition">
            <i class="bi bi-arrow-left"></i> Volver
        </a>
    </div>

    <form action="{{ route('bikes.update', $bike->id) }}" method="POST" class="bg-white shadow-md rounded-lg p-6">
        @csrf
        @method('PUT')

        <!-- 🔹 Campo oculto para controlar la redirección -->
        @if(request('from') === 'user_bikes')
            <input type="hidden" name="redirect_to" value="user.bikes">
        @endif

        <div class="mb-4">
            <label for="user_id" class="block text-gray-700">Usuario</label>
            <select name="user_id" id="user_id" class="w-full border px-4 py-2 rounded-md">
                <option value="">Seleccionar Usuario</option>
                @foreach ($users as $user)
                    <option value="{{ $user->id }}" {{ $bike->user_id == $user->id ? 'selected' : '' }}>
                        {{ $user->name }}
                    </option>
                @endforeach
            </select>
        </div>
        
        <!-- Activar Select2 en el Select de Usuarios -->
        <script>
            $(document).ready(function() {
                $('#user_id').select2({
                    placeholder: "Buscar usuario...",
                    allowClear: true,
                    width: '100%'
                });
            });
        </script>

        <div class="mb-4">
            <label for="nombre" class="block text-gray-700">Modelo</label>
            <input type="text" name="nombre" id="nombre" class="w-full border px-4 py-2 rounded-md" value="{{ $bike->nombre }}" required>
        </div>

        <div class="mb-4">
            <label for="marca" class="block text-gray-700">Marca</label>
            <input type="text" name="marca" id="marca" class="w-full border px-4 py-2 rounded-md" value="{{ $bike->marca }}" required>
        </div>

        <div class="mb-4">
            <label for="anio_modelo" class="block text-gray-700">Año Modelo</label>
            <input type="number" name="anio_modelo" id="anio_modelo" class="w-full border px-4 py-2 rounded-md" value="{{ $bike->anio_modelo }}" required min="1900" max="{{ date('Y') }}">
        </div>

        <!-- Campo de Color -->
        <div class="mb-4">
            <label for="color" class="block text-gray-700">Color</label>
            <input type="text" name="color" id="color" class="w-full border px-4 py-2 rounded-md" value="{{ old('color', $bike->color) }}" maxlength="100">
        </div>

        <!-- Nuevo campo de Kilómetros -->
        <div class="mb-4">
            <label for="kilometros" class="block text-gray-700">Kilómetros</label>
            <input type="number" name="kilometros" id="kilometros" class="w-full border px-4 py-2 rounded-md" value="{{ $bike->kilometros }}" min="0" step="1">
        </div>

        <div class="flex justify-end">
            <button type="submit" class="px-4 py-2 bg-green-500 text-white rounded-md hover:bg-green-600">
                Guardar Cambios
            </button>
        </div>
    </form>
</div>
@endsection
