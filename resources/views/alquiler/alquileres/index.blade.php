@extends('layouts.app2')

@section('content')
<div class="w-full mt-8">
    <h1 class="app-title text-center mb-6">Listado de Alquileres</h1>

    <!-- Mensaje de éxito -->
    @if (session('success'))
        <div class="mt-4 p-3 bg-green-100 border border-green-400 text-green-700 rounded">
            {{ session('success') }}
        </div>
    @endif

    <!-- Formulario de búsqueda -->
    <div class="app-toolbar">
        <form method="GET" action="{{ route('alquileres.index') }}" class="mb-2">
            <div class="app-search-row">
                <input type="search" name="search" aria-label="Buscar" value="{{ request('search') }}" 
                    placeholder="Buscar usuario de alquiler por nombre o teléfono..."
                    class="app-search-input sm:flex-1">

                <button type="submit" class="app-btn app-btn-primary">
                    Buscar
                </button>
            </div>
        </form>
        <div class="text-sm text-slate-600">
            Mostrando {{ $alquileres->count() }} de {{ $alquileres->total() }} alquileres
        </div>
    </div>


    <!-- Tabla de Alquileres -->
    <div class="app-list-wrap mt-6">
        <table class="app-list">
            <thead>
                <tr>
                    <th scope="col" class="app-list-id">ID</th>
                    <th scope="col">Cliente</th>
                    <th scope="col" class="whitespace-nowrap">Desde</th>
                    <th scope="col" class="whitespace-nowrap">Hasta</th>
                    <th scope="col">Estado</th>
                    <th scope="col">Origen</th>
                    <th scope="col" class="app-list-num">Total</th>
                    <th scope="col" class="app-list-actions">Acciones</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($alquileres as $alquiler)
                    @php
                        $estado = strtolower(trim((string) $alquiler->estado));
                    @endphp
                    <tr @class(['app-row-warning' => (int) $alquiler->fallo === 1, 'app-row-info' => !$alquiler->fallo && $alquiler->web && $estado === 'reservado', 'app-row-danger' => !$alquiler->fallo && !$alquiler->web && $estado === 'reservado', 'app-row-success' => !$alquiler->fallo && $estado === 'activo'])>
                        <td data-label="ID" class="app-list-id">
                            {{ $alquiler->id }}
                        </td>
                        <td data-label="Cliente">
                            <span class="app-list-main">{{ $alquiler->usuario->nombre ?? '—' }}</span>
                        </td>
                        <td data-label="Desde" class="whitespace-nowrap">
                            {{ $alquiler->fecha_inicio ? \Carbon\Carbon::parse($alquiler->fecha_inicio)->format('d/m/Y') : '—' }}
                        </td>
                        <td data-label="Hasta" class="whitespace-nowrap">
                            {{ $alquiler->fecha_fin ? \Carbon\Carbon::parse($alquiler->fecha_fin)->format('d/m/Y') : '—' }}
                        </td>
                        <td data-label="Estado">
                            @if ((int) $alquiler->fallo === 1)
                                <span class="app-status app-status-warning">Con fallo</span>
                            @endif
                            <span @class(['app-status', 'app-status-danger' => $estado === 'reservado' && !$alquiler->web, 'app-status-info' => $estado === 'reservado' && $alquiler->web, 'app-status-success' => $estado === 'activo'])>{{ ucfirst($estado) }}</span>
                        </td>
                        <td data-label="Origen">
                            {{ $alquiler->web ? 'Web' : 'Presencial' }}
                        </td>
                        <td data-label="Total" class="app-list-num">
                            {{ number_format((float) ($alquiler->total_precio - $alquiler->reserva_precio), 2, ',', '.') }} €
                        </td>
                        <td data-label="Acciones" class="app-list-actions">
                            <div class="app-acts">
                                <a href="{{ route('alquileres.show', $alquiler->id) }}" class="app-act app-act-primary">Ver</a>
                                <a href="{{ route('alquileres.edit', $alquiler) }}" class="app-act">Editar</a>
                                @if (Auth::user()->isAdmin())
                                    <form action="{{ route('alquileres.destroy', $alquiler->id) }}" method="POST" onsubmit="return confirm('¿Estás seguro de que deseas eliminar este alquiler?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="app-act app-act-danger">Eliminar</button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="app-list-empty">No hay alquileres registrados.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <!-- Paginación -->
    <div class="mt-6">
        {{ $alquileres->links() }}
    </div>
</div>
@endsection
