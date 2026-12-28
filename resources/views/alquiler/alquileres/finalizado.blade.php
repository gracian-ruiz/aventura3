@extends('layouts.app2')

@section('content')
<div class="w-full mt-8">
    <h1 class="text-2xl font-bold text-center mb-6">Listado de Alquileres Finalizado</h1>

    <!-- Mensaje de éxito -->
    @if (session('success'))
        <div class="mt-4 p-3 bg-green-100 border border-green-400 text-green-700 rounded">
            {{ session('success') }}
        </div>
    @endif

        <!-- Formulario de búsqueda -->
        <form method="GET" action="{{ route('alquileres.finalizado') }}" class="mb-4">
            <div class="flex justify-between">
                <input type="search" name="search" aria-label="Buscar" value="{{ request('search') }}" 
                    placeholder="Buscar usuario de alquiler por nombre o teléfono..."
                    class="border px-4 py-2 rounded-md w-2/3">
    
                <button type="submit" class="px-4 py-2 bg-blue-500 text-white rounded-md hover:bg-blue-600">
                    Buscar
                </button>
            </div>
        </form>

    <!-- Tabla de Alquileres -->
    <div class="app-list-wrap mt-6">
        <table class="app-list">
            <thead>
                <tr>
                    <th scope="col" class="app-list-id">ID</th>
                    <th scope="col">Cliente</th>
                    <th scope="col" class="whitespace-nowrap">Desde</th>
                    <th scope="col" class="whitespace-nowrap">Hasta</th>
                    <th scope="col" class="app-list-num">Días</th>
                    <th scope="col">Estado</th>
                    <th scope="col" class="app-list-num">Total</th>
                    <th scope="col" class="app-list-actions">Acciones</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($alquileres as $alquiler)
                    <tr>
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
                        <td data-label="Días" class="app-list-num">
                            {{ $alquiler->total_dias }}
                        </td>
                        <td data-label="Estado">
                            <span class="app-status">{{ ucfirst($alquiler->estado) }}</span>
                        </td>
                        <td data-label="Total" class="app-list-num">
                            {{ number_format((float) $alquiler->total_precio, 2, ',', '.') }} €
                        </td>
                        <td data-label="Acciones" class="app-list-actions">
                            <div class="app-acts">
                                <a href="{{ route('alquileres.show', $alquiler->id) }}" class="app-act app-act-primary">Ver</a>
                                <a href="{{ route('alquileres.edit', $alquiler) }}" class="app-act">Editar</a>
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
