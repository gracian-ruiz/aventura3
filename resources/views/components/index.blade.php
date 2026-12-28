@extends('layouts.app')

@section('content')
<div class="w-full mt-8">
    <h1 class="text-2xl font-bold text-center mb-4">Gestión de Componentes</h1>

    <form method="GET" action="{{ route('components.index') }}" class="mb-4">
        <input type="hidden" name="per_page" value="{{ $perPage }}">
        <div class="app-search-row">
            <input type="search" name="search" aria-label="Buscar" value="{{ request('search') }}" placeholder="Buscar componente por nombre..." class="app-search-input sm:flex-1">
            <button type="submit" class="app-btn app-btn-primary">Buscar</button>
        </div>
    </form>

    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-4">
        <div class="flex items-center gap-2">
            <label for="per_page" class="text-sm font-medium text-gray-700">Resultados por página</label>
            <form method="GET" class="inline-block">
                @if(request('search'))
                    <input type="hidden" name="search" value="{{ request('search') }}">
                @endif
                <select id="per_page" name="per_page" onchange="this.form.submit()" class="border border-gray-300 rounded-md pl-3 pr-9 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-400">
                    @foreach([10, 50, 100, 200] as $option)
                        <option value="{{ $option }}" {{ (string) $perPage === (string) $option ? 'selected' : '' }}>{{ $option }}</option>
                    @endforeach
                </select>
            </form>
        </div>

        @if (Auth::user()->isAdmin())
            <a href="{{ route('components.create') }}" class="px-4 py-2 bg-green-500 text-white rounded-md hover:bg-green-600">
            + Nuevo Componente
        </a>
        @endif
    </div>

    @if (session('success'))
        <div class="mt-4 p-3 bg-green-100 border border-green-400 text-green-700 rounded">
            {{ session('success') }}
        </div>
    @endif

    <div class="app-list-wrap mt-6">
        <table class="app-list">
            <thead>
                <tr>
                    <th scope="col" class="app-list-id">ID</th>
                    <th scope="col">Componente</th>
                    <th scope="col" class="app-list-num">Precio</th>
                    <th scope="col" class="app-list-num">Tiempo</th>
                    <th scope="col" class="app-list-num">Revisar cada</th>
                    <th scope="col" class="app-list-num">Preaviso</th>
                    <th scope="col" class="app-list-num">Orden</th>
                    <th scope="col">Envía mensaje</th>
                    <th scope="col" class="app-list-actions">Acciones</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($components as $component)
                    <tr>
                        <td data-label="ID" class="app-list-id">
                            {{ $component->id }}
                        </td>
                        <td data-label="Componente">
                            <span class="app-list-main">{{ $component->nombre }}</span>
                            <span class="app-list-sub">{{ $component->descripcion }}</span>
                        </td>
                        <td data-label="Precio" class="app-list-num">
                            {{ number_format((float) $component->precio, 2, ',', '.') }} €
                        </td>
                        <td data-label="Tiempo" class="app-list-num">
                            {{ filled($component->hora_taller) ? $component->hora_taller . ' min' : '—' }}
                        </td>
                        <td data-label="Revisar cada" class="app-list-num">
                            {{ filled($component->fecha_revision) ? $component->fecha_revision . ' días' : '—' }}
                        </td>
                        <td data-label="Preaviso" class="app-list-num">
                            {{ filled($component->fecha_preaviso) ? $component->fecha_preaviso . ' días' : '—' }}
                        </td>
                        <td data-label="Orden" class="app-list-num">
                            {{ $component->orden ?? '—' }}
                        </td>
                        <td data-label="Envía mensaje">
                            {{ $component->enviar_mensaje ? 'Sí' : 'No' }}
                        </td>
                        <td data-label="Acciones" class="app-list-actions">
                            <div class="app-acts">
                                @if (Auth::user()->isAdmin())
                                    <a href="{{ route('components.edit', $component->id) }}" class="app-act">Editar</a>
                                @endif
                                @if (Auth::user()->isAdmin())
                                    <form action="{{ route('components.destroy', $component->id) }}" method="POST" onsubmit="return confirm('¿Seguro que quieres eliminar este componente?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="app-act app-act-danger">Eliminar</button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="app-list-empty">No hay componentes.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">
        {{ $components->links() }}
    </div>
</div>
@endsection
