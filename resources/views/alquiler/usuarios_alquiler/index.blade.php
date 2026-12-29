@extends('layouts.app2')

@section('content')
<div class="w-full">
    <x-cabecera titulo="Usuarios de Alquiler" :buscar="route('usuarios_alquiler.index')" :lista="$usuariosAlquiler" :nombres="['usuario', 'usuarios']"
        ayuda="Buscar por nombre, teléfono, DNI o correo…">
        <x-slot:acciones>
            <a href="{{ route('usuarios_alquiler.create') }}" class="app-btn app-btn-success">+ Nuevo Usuario de Alquiler</a>
        </x-slot:acciones>
    </x-cabecera>

    <div class="app-list-wrap">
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
                            <span class="app-list-sub">{{ $usuario->email }}</span>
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
                                    <form action="{{ route('usuarios_alquiler.destroy', $usuario->id) }}" method="POST" onsubmit="return confirm('¿Eliminar a ' + @js($usuario->nombre) + '?')">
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
        {{ $usuariosAlquiler->links() }}
    </div>
</div>
@endsection
