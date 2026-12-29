@extends('layouts.app')

@section('content')
<div class="w-full">
    <x-cabecera titulo="Gestión de Bicicletas" :buscar="route('bikes.index')" :lista="$bikes" :nombres="['bicicleta', 'bicicletas']"
        ayuda="Buscar por marca, modelo o cliente…">
        <x-slot:acciones>
            <a href="{{ route('bikes.create') }}" class="app-btn app-btn-success">+ Nueva Bicicleta</a>
        </x-slot:acciones>
    </x-cabecera>

    <div class="app-list-wrap">
        <table class="app-list">
            <thead>
                <tr>
                    <th scope="col" class="app-list-id">ID</th>
                    <th scope="col">Bicicleta</th>
                    <th scope="col">Cliente</th>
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
                        <td data-label="Cliente">
                            @if ($bike->user)
                                <a href="{{ route('users.bikes', $bike->user_id) }}" class="text-sky-700 hover:underline">{{ $bike->user->name }}</a>
                            @else
                                —
                            @endif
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
                                    <form action="{{ route('bikes.destroy', $bike->id) }}" method="POST" onsubmit="return confirm('¿Seguro que quieres eliminar esta bicicleta? Se borran también sus revisiones.')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="app-act app-act-danger">Eliminar</button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="app-list-empty">No hay bicicletas.</td></tr>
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
