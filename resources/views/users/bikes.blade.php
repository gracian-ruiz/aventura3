@extends('layouts.app')

@section('content')
<x-breadcrumbs :items="[
    ['name' => 'Inicio', 'url' => route('dashboard')],
    ['name' => 'Usuarios', 'url' => route('users.index')],
    ['name' => 'Bicicletas']
]" />
<div class="mt-4 mb-5 flex flex-wrap items-start justify-between gap-3">
    <div>
        <h1 class="app-title">Bicicletas de {{ $user->name }}</h1>
        <p class="break-words text-slate-600">{{ collect([$user->telefono, $user->email])->filter()->implode(' · ') }}</p>
    </div>
    <div class="flex flex-wrap gap-2">
        <a href="{{ route('users.index') }}" class="app-act">Volver a usuarios</a>
        @if ($bikes->total())
            <a href="{{ route('presupuestos.create', $user->id) }}" class="app-act app-act-primary">Crear presupuesto</a>
        @endif
    </div>
</div>

<div class="app-list-wrap">
    <table class="app-list">
        <thead>
            <tr>
                <th scope="col" class="app-list-id">ID</th>
                <th scope="col">Bicicleta</th>
                <th scope="col">Año</th>
                <th scope="col">Color</th>
                <th scope="col" class="app-list-num">Kilómetros</th>
                <th scope="col" class="app-list-actions">Acciones</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($bikes as $bike)
                <tr>
                    <td data-label="ID" class="app-list-id">{{ $bike->id }}</td>
                    <td data-label="Bicicleta">
                        <span class="app-list-main">{{ $bike->nombre }}</span>
                        <span class="app-list-sub">{{ $bike->marca }}</span>
                    </td>
                    <td data-label="Año">{{ $bike->anio_modelo ?: '—' }}</td>
                    <td data-label="Color">{{ $bike->color ?: '—' }}</td>
                    <td data-label="Kilómetros" class="app-list-num">{{ filled($bike->kilometros) ? number_format((float) $bike->kilometros, 0, ',', '.') . ' km' : '—' }}</td>
                    <td data-label="Acciones" class="app-list-actions">
                        <div class="app-acts">
                            <a href="{{ route('bikes.revisions.index', ['bike' => $bike->id, 'from' => 'user_bikes']) }}" class="app-act app-act-primary">Revisiones</a>
                            <a href="{{ route('bikes.edit', ['bike' => $bike->id, 'from' => 'user_bikes']) }}" class="app-act">Editar</a>
                            @if (Auth::user()->isAdmin())
                                <form action="{{ route('bikes.destroy', $bike->id) }}" method="POST" onsubmit="return confirm('¿Seguro que quieres eliminar esta bicicleta? Se borran también sus revisiones.')">
                                    @csrf
                                    @method('DELETE')
                                    <input type="hidden" name="redirect_to" value="user.bikes">
                                    <button type="submit" class="app-act app-act-danger">Eliminar</button>
                                </form>
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="app-list-empty">Todavía no tiene bicicletas. Añade la primera aquí debajo.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-4">{{ $bikes->links() }}</div>

<section class="app-panel mt-5 p-4 sm:p-6">
    <h2 class="mb-4 text-lg font-semibold">Añadir una bicicleta</h2>
    <form method="POST" action="{{ route('users.bikes.store', $user->id) }}">
        @csrf
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @include('bikes.partials.campos', ['bike' => null])
            <div class="flex items-end">
                <button type="submit" class="app-btn app-btn-success w-full">Añadir bicicleta</button>
            </div>
        </div>
    </form>
</section>
@endsection
