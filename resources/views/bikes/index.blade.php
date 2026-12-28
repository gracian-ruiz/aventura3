@extends('layouts.app')

@section('content')
<div class="w-full mt-8">
    <h1 class="text-2xl font-bold text-center mb-4">Gestión de Bicicletas</h1>
    
    <!-- Formulario de Búsqueda -->
    <form method="GET" action="{{ route('bikes.index') }}" class="mb-4">
        <div class="flex flex-col sm:flex-row gap-2 sm:items-center">
            <input type="search" name="search" aria-label="Buscar" value="{{ request('search') }}" 
                placeholder="Buscar bicicleta por nombre o marca..."
                class="border px-4 py-2 rounded-md w-full sm:flex-1">
            <button type="submit" class="px-4 py-2 bg-blue-500 text-white rounded-md hover:bg-blue-600">
                Buscar
            </button>
        </div>
    </form>

    <!-- Botón para Añadir Nueva Bicicleta -->
    <div class="flex justify-end">
        <a href="{{ route('bikes.create') }}" class="px-4 py-2 bg-green-500 text-white rounded-md shadow-md hover:bg-green-600">
            + Nueva Bicicleta
        </a>
    </div>

    <!-- Tabla de Bicicletas -->
    <div class="app-list-wrap mt-6">
        <table class="app-list">
            <thead>
                <tr>
                    <th scope="col" class="app-list-id">ID</th>
                    <th scope="col">Bicicleta</th>
                    <th scope="col">Año</th>
                    <th scope="col">Color</th>
                    <th scope="col" class="app-list-num">Kilómetros</th>
                    <th scope="col" class="app-list-actions">Acciones</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($bikes as $bike)
                    <tr>
                        <td data-label="ID" class="app-list-id">
                            {{ $bike->id }}
                        </td>
                        <td data-label="Bicicleta">
                            <span class="app-list-main">{{ $bike->nombre }}</span>
                            <span class="app-list-sub">{{ $bike->marca }}</span>
                        </td>
                        <td data-label="Año">
                            {{ $bike->anio_modelo ?: '—' }}
                        </td>
                        <td data-label="Color">
                            {{ $bike->color ?: '—' }}
                        </td>
                        <td data-label="Kilómetros" class="app-list-num">
                            {{ filled($bike->kilometros) ? number_format((float) $bike->kilometros, 0, ',', '.') . ' km' : '—' }}
                        </td>
                        <td data-label="Acciones" class="app-list-actions">
                            <div class="app-acts">
                                <a href="{{ route('bikes.revisions.index', $bike->id) }}" class="app-act app-act-primary">Revisiones</a>
                                <a href="{{ route('bikes.edit', $bike->id) }}" class="app-act">Editar</a>
                                @if (Auth::user()->isAdmin())
                                    <form action="{{ route('bikes.destroy', $bike->id) }}" method="POST" onsubmit="return confirm('¿Seguro que quieres eliminar esta bicicleta?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="app-act app-act-danger">Eliminar</button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="app-list-empty">No hay bicicletas.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <!-- Paginación -->
    <div class="mt-6">
        {{ $bikes->appends(['search' => request('search')])->links() }}
    </div>
</div>
@endsection
