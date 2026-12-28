@extends('layouts.app')

@section('content')
<x-breadcrumbs :items="[
    ['name' => 'Inicio', 'url' => route('dashboard')],
    ['name' => 'Usuarios', 'url' => route('users.index')],
    ['name' => 'Editar Usuario']
]" />
<div class="w-full mt-8 bg-white shadow-md rounded-lg p-4 sm:p-6">
    <h1 class="text-2xl font-bold text-center mb-6">Editar Usuario</h1>

    @if ($errors->any())
        <div class="mb-4 p-4 bg-red-200 text-red-700 rounded">
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('users.update', $user->id) }}" method="POST">
        @csrf
        @method('PUT')

        <!-- Nombre -->
        <div class="mb-4">
            <label for="name" class="block text-gray-700 font-semibold mb-2">Nombre</label>
            <input type="text" id="name" name="name" value="{{ old('name', $user->name) }}" 
                class="w-full px-4 py-2 border rounded-md focus:outline-none focus:ring-2 focus:ring-blue-400" required>
        </div>

        <!-- Email -->
        <div class="mb-4">
            <label for="email" class="block text-gray-700 font-semibold mb-2">Correo Electrónico</label>
            <input type="email" id="email" name="email" value="{{ old('email', $user->email) }}" 
                class="w-full px-4 py-2 border rounded-md focus:outline-none focus:ring-2 focus:ring-blue-400" required>
        </div>
        <div class="mb-4">
            <label for="telefono" class="block text-gray-700">Número de Teléfono</label>
            <input type="text" name="telefono" id="telefono" value="{{ old('telefono', $user->telefono ?? '') }}"
                   class="w-full border px-4 py-2 rounded-md" placeholder="Ejemplo: 612345678" required>
        </div>

        <!-- DNI -->
        <div class="mb-4">
            <label for="dni" class="block text-gray-700 font-semibold mb-2">DNI (opcional)</label>
            <input type="text" id="dni" name="dni" value="{{ old('dni', $user->dni) }}" maxlength="20" autocomplete="off" class="w-full px-4 py-2 border rounded-md focus:outline-none focus:ring-2 focus:ring-blue-400" placeholder="Ejemplo: 12345678Z">
        </div>

        <!-- Contraseña -->
        <div class="mb-4">
            <label for="password" class="block text-gray-700 font-semibold mb-2">Nueva contraseña (opcional)</label>
            <input type="password" id="password" name="password" minlength="6" autocomplete="new-password" class="w-full px-4 py-2 border rounded-md focus:outline-none focus:ring-2 focus:ring-blue-400">
            <p class="text-sm text-gray-600 mt-1">Déjala en blanco para mantener la actual.</p>
        </div>
        <div class="mb-4">
            <label for="password_confirmation" class="block text-gray-700 font-semibold mb-2">Repetir nueva contraseña</label>
            <input type="password" id="password_confirmation" name="password_confirmation" autocomplete="new-password" class="w-full px-4 py-2 border rounded-md focus:outline-none focus:ring-2 focus:ring-blue-400">
        </div>

        <!-- Rol -->
        <div class="mb-4">
            <label for="role" class="block text-gray-700 font-semibold mb-2">Rol</label>
            @if (Auth::user()->isAdmin())
            <select id="role" name="role" class="w-full px-4 py-2 border rounded-md focus:outline-none focus:ring-2 focus:ring-blue-400" required>
                <option value="user" {{ $user->role === 'user' ? 'selected' : '' }}>Cliente</option>
                <option value="taller" {{ $user->role === 'taller' ? 'selected' : '' }}>Taller (mecánico)</option>
                <option value="admin" {{ $user->role === 'admin' ? 'selected' : '' }}>Administrador</option>
                <option value="premium" {{ $user->role === 'premium' ? 'selected' : '' }}>Premium</option>
            </select>
            @else
                <input type="hidden" name="role" value="{{ $user->role }}">
                <p>{{ $user->role === 'premium' ? 'Premium' : 'Cliente' }}</p>
            @endif
        </div>

        <!-- Botones -->
        <div class="flex justify-between mt-6">
            <a href="{{ route('users.index') }}" class="px-4 py-2 bg-gray-500 text-white rounded-md hover:bg-gray-600">
                Cancelar
            </a>
            <button type="submit" class="px-6 py-2 bg-yellow-500 text-black rounded-md hover:bg-yellow-600 font-semibold">
                Actualizar Usuario
            </button>
        </div>
    </form>
</div>

@endsection
