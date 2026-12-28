@extends('layouts.app2')

@section('content')
<div class="w-full mt-8">
    <h1 class="text-2xl font-bold text-center mb-4">Usuarios de Alquiler</h1>

    <!-- Formulario de Búsqueda -->
    <form method="GET" action="{{ route('usuarios_alquiler.index') }}" class="mb-4">
        <div class="flex flex-col sm:flex-row gap-2 sm:items-center">
            <input type="search" name="search" aria-label="Buscar" value="{{ request('search') }}" 
                placeholder="Buscar usuario de alquiler por nombre o teléfono..."
                class="border px-4 py-2 rounded-md w-full sm:flex-1">

            <button type="submit" class="px-4 py-2 bg-blue-500 text-white rounded-md hover:bg-blue-600">
                Buscar
            </button>
        </div>
    </form>

    <!-- Botón para añadir -->
    <div class="flex justify-end mb-4">
        <a href="{{ route('usuarios_alquiler.create') }}" 
           class="px-4 py-2 bg-green-500 text-white rounded-md shadow-md hover:bg-green-600 transition duration-200">
            + Nuevo Usuario de Alquiler
        </a>
    </div>

    @if (session('success'))
        <div class="mt-4 p-3 bg-green-100 border border-green-400 text-green-700 rounded">
            {{ session('success') }}
        </div>
    @endif

    <!-- Tabla de Usuarios de Alquiler -->
    <div class="app-list-wrap mt-6">
        <table class="app-list">
            <thead>
                <tr>
                    <th scope="col" class="app-list-id">ID</th>
                    <th scope="col">Cliente</th>
                    <th scope="col">Teléfono</th>
                    <th scope="col">DNI</th>
                    <th scope="col" class="app-list-actions">Acciones</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($usuariosAlquiler as $usuario)
                    <tr>
                        <td data-label="ID" class="app-list-id">
                            {{ $usuario->id }}
                        </td>
                        <td data-label="Cliente">
                            <span class="app-list-main">{{ $usuario->nombre }}</span>
                        </td>
                        <td data-label="Teléfono">
                            {{ $usuario->telefono ?: '—' }}
                        </td>
                        <td data-label="DNI">
                            {{ $usuario->dni ?: '—' }}
                        </td>
                        <td data-label="Acciones" class="app-list-actions">
                            <div class="app-acts">
                                <a href="{{ route('alquiler.create', ['usuario_alquiler' => $usuario->id]) }}" class="app-act app-act-primary">Crear alquiler</a>
                                <a href="{{ route('usuarios_alquiler.edit', $usuario->id) }}" class="app-act">Editar</a>
                                @if (Auth::user()->isAdmin())
                                    <form action="{{ route('usuarios_alquiler.destroy', $usuario->id) }}" method="POST" onsubmit="return confirm('¿Seguro que quieres eliminar este usuario de alquiler?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="app-act app-act-danger">Eliminar</button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="app-list-empty">No hay clientes de alquiler.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <!-- Paginación -->
    <div class="mt-6">
        {{ $usuariosAlquiler->appends(['search' => request('search')])->links() }}
    </div>
</div>
@endsection
