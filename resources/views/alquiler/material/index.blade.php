@extends('layouts.app2')

@section('content')
<div class="w-full mt-8">
    <h1 class="text-2xl font-bold text-center mb-4">Materiales de Alquiler</h1>

    <!-- Formulario de Búsqueda -->
    <form method="GET" action="{{ route('material.index') }}" class="mb-4">
        <div class="flex flex-col sm:flex-row gap-2 sm:items-center">
            <input type="search" name="search" aria-label="Buscar" value="{{ request('search') }}" 
                placeholder="Buscar material por nombre o tipo..."
                class="border px-4 py-2 rounded-md w-full sm:flex-1">

            <button type="submit" class="px-4 py-2 bg-blue-500 text-white rounded-md hover:bg-blue-600">
                Buscar
            </button>
        </div>
    </form>

    <!-- Botón para añadir -->
    <div class="flex justify-end mb-4">
        <a href="{{ route('material.create') }}" 
           class="px-4 py-2 bg-green-500 text-white rounded-md shadow-md hover:bg-green-600 transition duration-200">
            + Nuevo Material
        </a>
    </div>

    @if (session('success'))
        <div class="mt-4 p-3 bg-green-100 border border-green-400 text-green-700 rounded">
            {{ session('success') }}
        </div>
    @endif

    <!-- Tabla de Materiales -->
    @php
        $tipos = [
            'mtb26' => 'MTB 26',
            'mtb29' => 'MTB 29',
            'mtb29doble' => 'MTB 29 Doble',
            'electricapaseo' => 'Eléctrica Paseo',
            'electricadoble' => 'Eléctrica Doble',
            'electricarigida' => 'Eléctrica Rígida',
            'carretera' => 'Carretera',
            'paseo' => 'Paseo',
            'niños' => 'Niños',
            'casco' => 'Casco',
            'material' => 'Material',
            'bidones' => 'Bidones',
        ];
    @endphp
    <div class="app-list-wrap mt-6">
        <table class="app-list">
            <thead>
                <tr>
                    <th scope="col" class="app-list-id">ID</th>
                    <th scope="col">Material</th>
                    <th scope="col">Talla</th>
                    <th scope="col">Estado</th>
                    <th scope="col" class="app-list-num">Precio por día</th>
                    <th scope="col" class="app-list-num">Reserva</th>
                    <th scope="col" class="app-list-num">Amortización</th>
                    <th scope="col" class="app-list-actions">Acciones</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($materials as $material)
                    <tr>
                        <td data-label="ID" class="app-list-id">
                            {{ $material->id }}
                        </td>
                        <td data-label="Material">
                            <span class="app-list-main">{{ $material->nombre }}</span>
                            <span class="app-list-sub">{{ $tipos[$material->tipo] ?? ucfirst($material->tipo) }}</span>
                        </td>
                        <td data-label="Talla">
                            {{ $material->talla ?: '—' }}
                        </td>
                        <td data-label="Estado">
                            <span class="app-status">{{ ucfirst($material->estado) }}</span>
                        </td>
                        <td data-label="Precio por día" class="app-list-num">
                            {{ number_format((float) $material->precio_dia, 2, ',', '.') }} €
                        </td>
                        <td data-label="Reserva" class="app-list-num">
                            {{ number_format((float) $material->reserva_precio, 2, ',', '.') }} €
                        </td>
                        <td data-label="Amortización" class="app-list-num">
                            {{ number_format((float) $material->amortizacion, 2, ',', '.') }} €
                        </td>
                        <td data-label="Acciones" class="app-list-actions">
                            <div class="app-acts">
                                <a href="{{ route('material.edit', $material->id) }}" class="app-act">Editar</a>
                                @if (Auth::user()->isAdmin())
                                    <form action="{{ route('material.destroy', $material->id) }}" method="POST" onsubmit="return confirm('¿Seguro que quieres eliminar este material?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="app-act app-act-danger">Eliminar</button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="app-list-empty">No hay material.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <!-- Paginación -->
    <div class="mt-6">
        {{ $materials->appends(['search' => request('search')])->links() }}
    </div>
</div>
@endsection
