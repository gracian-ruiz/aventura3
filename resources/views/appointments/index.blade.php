@extends('layouts.app')

@section('content')
@if (session('error'))
    <div class="alert alert-danger text-white bg-red-500 p-3 rounded-lg">
        {{ session('error') }}
    </div>
@endif

<div class="w-full mt-6">

    @php
        $indexContext = request()->only(['page', 'search', 'filtro']);
        $returnUrl = url()->full();
    @endphp

    <h1 class="app-title text-center mb-6">Órdenes pendientes para reparar</h1>

    <!-- 🔹 Línea: Buscador + Filtros -->
    <div class="app-toolbar">
    <div class="flex flex-wrap justify-between items-center gap-3">

        <!-- 🟦 Buscador -->
        <form action="{{ route('appointments.index') }}" method="GET" class="flex flex-col sm:flex-row items-stretch sm:items-center flex-1 gap-2">
            <input type="hidden" name="filtro" value="{{ request('filtro', 'todos') }}">
            <input 
                type="search" 
                name="search" 
                aria-label="Buscar" 
                placeholder="Buscar por bicicleta, usuario o componente..." 
                class="border border-gray-300 px-4 py-2 rounded-md sm:rounded-l-md sm:rounded-r-none w-full text-base focus:outline-none focus:ring-2 focus:ring-blue-400"
                value="{{ request('search') }}"
            >
            <button 
                type="submit" 
                class="px-4 py-2 bg-blue-500 text-white rounded-md sm:rounded-l-none sm:rounded-r-md hover:bg-blue-600 whitespace-nowrap">
                Buscar
            </button>
        </form>

        <!-- 🎛️ Botones de filtro -->
        <div class="flex flex-wrap justify-end gap-2 mt-3 md:mt-0">
            @php
                $botones = [
                    'todos' => 'Todos',
                    'proceso' => 'En proceso',
                    'incidencia' => 'Incidencias',
                    'sin-hacer' => 'Sin hacer',
                    'premium' => 'Premium',
                ];
            @endphp

            @foreach ($botones as $key => $label)
                <a href="{{ route('appointments.index', ['filtro' => $key, 'search' => request('search')]) }}"
                   class="app-filter {{ request('filtro', 'todos') === $key ? 'app-filter-active' : '' }}">
                    {{ $label }}
                </a>
            @endforeach
        </div>
    </div>
    <div class="mt-2 text-sm text-slate-600">
        Mostrando {{ $appointments->count() }} de {{ $appointments->total() }} órdenes
    </div>
    </div>

    @if (session('success'))
        <div class="mt-4 p-3 bg-green-100 border border-green-400 text-green-700 rounded text-center">
            {{ session('success') }}
        </div>
    @endif

    <!-- 🔹 Tabla escritorio -->
    @include('appointments.partials.tabla', ['zona' => 'appointments'])

    <!-- 🔹 Paginación -->
    <div class="mt-6 text-center">
        {{ $appointments->appends(request()->query())->links() }}
    </div>
</div>
@endsection
