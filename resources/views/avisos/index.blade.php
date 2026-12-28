@extends('layouts.app')

@section('content')
@if (session('success'))
    <div class="mt-4 p-3 bg-green-100 border border-green-400 text-green-700 rounded">
        {{ session('success') }}
    </div>
@endif

<div class="w-full mt-8">
    <h1 class="text-2xl font-bold text-center mb-4">Historial de Avisos Enviados</h1>

    <!-- Botón para Enviar Mensajes -->
    <div class="flex justify-end mb-4">
        <a href="{{ route('enviar.recordatorios') }}" data-envio class="px-4 py-2 bg-green-500 text-white rounded-md shadow-md hover:bg-green-600">
            📩 Enviar Mensajes
        </a>
    </div>

    <!-- Formulario de Búsqueda -->
    <form method="GET" action="{{ route('avisos.index') }}" class="mb-4">
        <div class="flex flex-col sm:flex-row gap-2 sm:items-center">
            <input type="search" name="search" aria-label="Buscar" value="{{ request('search') }}" 
                placeholder="Buscar por usuario, teléfono, bicicleta o componente..."
                class="border px-4 py-2 rounded-md w-full sm:flex-1">
            <button type="submit" class="px-4 py-2 bg-blue-500 text-white rounded-md hover:bg-blue-600">
                Buscar
            </button>
        </div>
    </form>

    <div class="app-list-wrap mt-6">
        <table class="app-list">
            <thead>
                <tr>
                    <th scope="col">Cliente</th>
                    <th scope="col">Bicicleta</th>
                    <th scope="col">Componente</th>
                    <th scope="col" class="whitespace-nowrap">Enviado</th>
                    <th scope="col">Mensaje</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($avisos as $aviso)
                    <tr>
                        <td data-label="Cliente">
                            <span class="app-list-main">{{ $aviso->user->name ?? '—' }}</span>
                            <span class="app-list-sub">{{ $aviso->telefono }}</span>
                        </td>
                        <td data-label="Bicicleta">
                            {{ $aviso->bike->nombre ?? '—' }}
                        </td>
                        <td data-label="Componente">
                            {{ $aviso->componente->nombre ?? '—' }}
                        </td>
                        <td data-label="Enviado" class="whitespace-nowrap">
                            {{ \Carbon\Carbon::parse($aviso->enviado_en)->format('d/m/Y H:i') }}
                        </td>
                        <td data-label="Mensaje">
                            <span class="app-list-text">{{ $aviso->mensaje }}</span>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="app-list-empty">No hay mensajes enviados.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <!-- Paginación -->
    <div class="mt-4">
        {{ $avisos->appends(['search' => request('search')])->links() }}
    </div>
</div>
@endsection
