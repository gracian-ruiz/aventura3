@extends('layouts.app')

@section('content')
<div class="w-full">
    <x-cabecera titulo="Gestión de Componentes" :buscar="route('components.index')" :lista="$components" :nombres="['componente', 'componentes']"
        :conservar="['per_page' => $perPage]" ayuda="Buscar por nombre o descripción…">
        @if (Auth::user()->isAdmin())
            <x-slot:acciones>
                <a href="{{ route('components.create') }}" class="app-btn app-btn-success">+ Nuevo Componente</a>
            </x-slot:acciones>
        @endif
        <form method="GET" class="flex items-center gap-2">
            @if (request('search'))
                <input type="hidden" name="search" value="{{ request('search') }}">
            @endif
            <label for="per_page" class="text-sm font-medium text-slate-600">Resultados por página</label>
            <select id="per_page" name="per_page" onchange="this.form.submit()" class="rounded-lg border border-slate-300 py-2 pl-3 pr-9 text-sm">
                @foreach ([10, 50, 100, 200] as $cuantos)
                    <option value="{{ $cuantos }}" @selected((int) $perPage === $cuantos)>{{ $cuantos }}</option>
                @endforeach
            </select>
        </form>
    </x-cabecera>

    <div class="app-list-wrap">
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
