@extends('layouts.app')

@section('content')
<div class="w-full">
    <x-cabecera :titulo="isset($bike) ? 'Revisiones de ' . $bike->nombre : 'Todas las Revisiones'" :lista="$revisions" :nombres="['revisión', 'revisiones']"
        :buscar="isset($bike) ? route('bikes.revisions.index', $bike) : route('revisions.index')" :conservar="['from' => request('from')]"
        ayuda="Buscar por componente, descripción, bicicleta o cliente…">
        @isset($bike)
            <x-slot:acciones>
                @if (request('from') === 'user_bikes' && $bike->user_id)
                    <a href="{{ route('users.bikes', $bike->user_id) }}" class="app-act">← Volver a Bicicletas</a>
                @endif
                <a href="{{ route('bikes.revisions.create', ['bike' => $bike->id, 'from' => request('from')]) }}" class="app-btn app-btn-success">+ Nueva Revisión</a>
            </x-slot:acciones>
        @endisset
    </x-cabecera>

    <div class="app-list-wrap">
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
                            <span class="app-list-main">{{ trim("{$revision->bike?->marca} {$revision->bike?->nombre}") ?: '—' }}</span>
                            @unless (isset($bike))<span class="app-list-sub">{{ $revision->bike?->user?->name }}</span>@endunless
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
        {{ $revisions->appends(request()->only(['search', 'from']))->links() }}
    </div>
</div>
@endsection
