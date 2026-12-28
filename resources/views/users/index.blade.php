@extends('layouts.app')

@section('content')
<div class="w-full mt-8">
    <h1 class="app-title text-center mb-4">Gestión de Usuarios</h1>
    
    <!-- Formulario de Búsqueda -->
    <div class="app-toolbar">
        <form method="GET" action="{{ route('users.index') }}" class="mb-2">
            <div class="app-search-row">
                <input type="search" name="search" aria-label="Buscar" value="{{ request('search') }}" 
                    placeholder="Buscar usuario por nombre o email..."
                    class="app-search-input sm:flex-1">

                <button type="submit" class="app-btn app-btn-primary">
                    Buscar
                </button>
            </div>
        </form>
        <div class="text-sm text-slate-600">
            Mostrando {{ $users->count() }} de {{ $users->total() }} usuarios
        </div>
    </div>

    <!-- Botón para Añadir Nuevo Usuario (Solo Admins) -->
    @if(in_array(Auth::user()->role, ['admin', 'taller', 'mecanico'], true))
        <div class="flex justify-end">
            <a href="{{ route('users.create') }}" 
               class="px-4 py-2 bg-green-500 text-white rounded-md shadow-md hover:bg-green-600 transition duration-200">
                + Nuevo Usuario
            </a>
        </div>
    @endif

    @if (session('success'))
        <div class="mt-4 p-3 bg-green-100 border border-green-400 text-green-700 rounded">
            {{ session('success') }}
        </div>
    @endif

    <!-- Tabla de Usuarios -->
    <div class="app-list-wrap mt-6">
        <table class="app-list">
            <thead>
                <tr>
                    <th scope="col" class="app-list-id">ID</th>
                    <th scope="col">Cliente</th>
                    <th scope="col">Teléfono</th>
                    <th scope="col">Bicicletas</th>
                    <th scope="col" class="app-list-actions">Acciones</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($users as $user)
                    <tr>
                        <td data-label="ID" class="app-list-id">
                            {{ $user->id }}
                        </td>
                        <td data-label="Cliente">
                            <span class="app-list-main">{{ $user->name }}</span>
                            <span class="app-list-sub">{{ $user->email }}</span>
                        </td>
                        <td data-label="Teléfono">
                            {{ $user->telefono ?: '—' }}
                        </td>
                        <td data-label="Bicicletas">
                            <a href="{{ route('users.bikes', $user->id) }}" class="app-act">
                                {{ $user->bikes->isEmpty() ? 'Añadir bicicleta' : ($user->bikes->count() === 1 ? 'Ver 1 bicicleta' : 'Ver ' . $user->bikes->count() . ' bicicletas') }}
                            </a>
                        </td>
                        <td data-label="Acciones" class="app-list-actions">
                            <div class="app-acts">
                                <a href="{{ route('presupuestos.create', $user->id) }}" class="app-act app-act-primary">Crear presupuesto</a>
                                @if (in_array(Auth::user()->role, ['admin', 'taller', 'mecanico'], true))
                                    @if (Auth::user()->isAdmin() || !$user->esPersonal())
                                        <a href="{{ route('users.edit', $user->id) }}" class="app-act">Editar</a>
                                    @endif
                                    @if (Auth::user()->isAdmin())
                                        <form action="{{ route('users.destroy', $user->id) }}" method="POST" onsubmit="return confirm('¿Seguro que quieres eliminar este usuario?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="app-act app-act-danger">Eliminar</button>
                                        </form>
                                    @endif
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="app-list-empty">No se ha encontrado ningún usuario.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <!-- Paginación -->
    <div class="mt-6">
        {{ $users->appends(['search' => request('search')])->links() }}
    </div>

</div>
@endsection
