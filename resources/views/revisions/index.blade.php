@extends('layouts.app')

@section('content')
<div class="w-full mt-8">
    <h1 class="text-2xl font-bold text-center mb-4">
        {{ isset($bike) ? "Revisiones de {$bike->nombre}" : "Todas las Revisiones" }}
    </h1>

    <!-- Formulario de Búsqueda -->
    <form method="GET" action="{{ isset($bike) ? route('bikes.revisions.index', $bike->id) : route('revisions.index') }}" class="mb-4">
        <div class="flex flex-col sm:flex-row gap-2 sm:items-center">
            <input type="search" name="search" aria-label="Buscar" value="{{ request('search') }}" 
                placeholder="Buscar revisión por descripción..."
                class="border px-4 py-2 rounded-md w-full sm:flex-1">
            <button type="submit" class="px-4 py-2 bg-blue-500 text-white rounded-md hover:bg-blue-600">
                Buscar
            </button>
        </div>
    </form>

    <!-- Mensajes de éxito -->
    @if (session('success'))
        <div class="mt-4 p-3 bg-green-100 border border-green-400 text-green-700 rounded">
            {{ session('success') }}
        </div>
    @endif

    @if (isset($bike))
        <div class="flex justify-end gap-2 mb-4">
            <!-- Botón Volver (visible si se accede desde user_bikes) -->
            @if (request('from') === 'user_bikes' && $bike->user_id)
                <a href="{{ route('users.bikes', $bike->user_id) }}" 
                   class="px-4 py-2 bg-gray-500 text-white rounded-md hover:bg-gray-600">
                    ← Volver a Bicicletas
                </a>
            @endif
            
            <!-- Botón Nueva Revisión -->
            <a href="{{ route('bikes.revisions.create', ['bike' => $bike->id, 'from' => request('from')]) }}" 
               class="px-4 py-2 bg-green-500 text-white rounded-md hover:bg-green-600">+ Nueva Revisión</a>
        </div>
    @endif

    <div class="app-list-wrap mt-6">
        <table class="app-list">
            <thead>
                <tr>
                    <th scope="col" class="app-list-id">ID</th>
                    <th scope="col">Bicicleta</th>
                    <th scope="col">Componente</th>
                    <th scope="col" class="whitespace-nowrap">Fecha</th>
                    <th scope="col">Descripción</th>
                    <th scope="col" class="whitespace-nowrap">Próxima revisión</th>
                    <th scope="col" class="app-list-actions">Acciones</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($revisions as $revision)
                    <tr>
                        <td data-label="ID" class="app-list-id">
                            {{ $revision->id }}
                        </td>
                        <td data-label="Bicicleta">
                            <span class="app-list-main">{{ $revision->bike->nombre ?? '—' }}</span>
                        </td>
                        <td data-label="Componente">
                            {{ $revision->componente->nombre ?? '—' }}
                        </td>
                        <td data-label="Fecha" class="whitespace-nowrap">
                            {{ $revision->fecha_revision ? \Carbon\Carbon::parse($revision->fecha_revision)->format('d/m/Y') : '—' }}
                        </td>
                        <td data-label="Descripción">
                            <span class="app-list-text">{{ $revision->descripcion }}</span>
                        </td>
                        <td data-label="Próxima revisión" class="whitespace-nowrap">
                            {{ $revision->proxima_revision ? \Carbon\Carbon::parse($revision->proxima_revision)->format('d/m/Y') : '—' }}
                        </td>
                        <td data-label="Acciones" class="app-list-actions">
                            @if ($revision->bike)
                                <div class="app-acts">
                                    <a href="{{ route('bikes.revisions.edit', ['bike' => $revision->bike->id, 'revision' => $revision->id, 'from' => request('from')]) }}" class="app-act">Editar</a>
                                    @if (Auth::user()->isAdmin())
                                        <form action="{{ route('bikes.revisions.destroy', [$revision->bike->id, $revision->id]) }}" method="POST" onsubmit="return confirm('¿Seguro que quieres eliminar esta revisión?')">
                                            @csrf
                                            @method('DELETE')
                                            @if (request('from'))
                                                <input type="hidden" name="from" value="{{ request('from') }}">
                                            @endif
                                            <button type="submit" class="app-act app-act-danger">Eliminar</button>
                                        </form>
                                    @endif
                                </div>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="app-list-empty">No hay revisiones.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <!-- Paginación -->
    <div class="mt-6">
        {{ $revisions->appends(['search' => request('search')])->links() }}
    </div>
</div>
@endsection
