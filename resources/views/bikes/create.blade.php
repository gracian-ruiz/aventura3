@extends('layouts.app')

@push('head')
    @include('layouts.librerias.select2')
@endpush

@section('content')
<x-breadcrumbs :items="[
    ['name' => 'Inicio', 'url' => route('dashboard')],
    ['name' => 'Bicicletas', 'url' => route('bikes.index')],
    ['name' => 'Crear Bicicleta']
]" />
<div class="w-full mt-8">
    <h1 class="text-2xl font-bold text-center mb-4">Añadir Bicicleta</h1>

    <form action="{{ route('bikes.store') }}" method="POST" class="bg-white shadow-md rounded-lg p-6">
        @csrf
        
        <div class="mb-4">
            <label for="user_id" class="block text-gray-700">Usuario</label>
            <select name="user_id" id="user_id" class="w-full border px-4 py-2 rounded-md">
                <option value="">Seleccionar Usuario</option>
                @foreach ($users as $user)
                    <option value="{{ $user->id }}">{{ $user->name }}</option>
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
            <input type="text" name="nombre" id="nombre" class="w-full border px-4 py-2 rounded-md" required>
        </div>

        <div class="mb-4">
            <label for="marca" class="block text-gray-700">Marca</label>
            <input type="text" name="marca" id="marca" class="w-full border px-4 py-2 rounded-md" required>
        </div>

        <div class="mb-4">
            <label for="color" class="block text-gray-700">Color</label>
            <input type="text" name="color" id="color" class="w-full border px-4 py-2 rounded-md" required>
        </div>

        <div class="mb-4">
            <label for="anio_modelo" class="block text-gray-700">Año Modelo</label>
            <input type="number" name="anio_modelo" id="anio_modelo" class="w-full border px-4 py-2 rounded-md" required min="1900" max="{{ date('Y') }}">
        </div>

        <!-- Nuevo campo de Kilómetros -->
        <div class="mb-4">
            <label for="kilometros" class="block text-gray-700">Kilómetros</label>
            <input type="number" name="kilometros" id="kilometros" class="w-full border px-4 py-2 rounded-md" min="0" step="1">
        </div>

        <div class="flex justify-end">
            <button type="submit" class="px-4 py-2 bg-green-500 text-white rounded-md hover:bg-green-600">Guardar</button>
        </div>
    </form>
</div>
@endsection
