@extends('layouts.app')

@section('content')
<div class="w-full">
    <x-cabecera titulo="Gestión de Usuarios" :buscar="route('users.index')" :lista="$users" :nombres="['usuario', 'usuarios']"
        ayuda="Buscar por nombre, teléfono, correo o DNI…">
        <x-slot:acciones>
            <a href="{{ route('users.create') }}" class="app-btn app-btn-success">+ Nuevo Usuario</a>
        </x-slot:acciones>
    </x-cabecera>

    <div class="app-list-wrap">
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
                                    @if (Auth::user()->isAdmin() && $user->isNot(Auth::user()))
                                        <form action="{{ route('users.destroy', $user->id) }}" method="POST" onsubmit="return confirm('¿Seguro que quieres eliminar este usuario? Se borran también sus bicicletas y sus revisiones.')">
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
