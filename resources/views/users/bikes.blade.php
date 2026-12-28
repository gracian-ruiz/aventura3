@extends('layouts.app')

@section('content')
<div class="w-full mt-8">
    <!-- Encabezado -->
    <div class="mb-6">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-3xl font-bold text-gray-800">
                    <i class="bi bi-bicycle"></i> Bicicletas de {{ $user->name }}
                </h1>
                <p class="text-gray-600 mt-1">
                    <i class="bi bi-envelope"></i> {{ $user->email }} 
                    @if($user->telefono)
                        | <i class="bi bi-telephone"></i> {{ $user->telefono }}
                    @endif
                </p>
            </div>
            <a href="{{ route('users.index') }}" class="px-4 py-2 bg-gray-500 text-white rounded-md hover:bg-gray-600 transition">
                <i class="bi bi-arrow-left"></i> Volver a Usuarios
            </a>
        </div>
    </div>

    <!-- Mensaje de éxito -->
    @if(session('success'))
        <div class="mb-4 p-4 bg-green-100 border border-green-400 text-green-700 rounded-md flex items-center">
            <i class="bi bi-check-circle-fill mr-2"></i>
            {{ session('success') }}
        </div>
    @endif

    <!-- Sección: Añadir Nueva Bicicleta -->
    <div class="bg-white shadow-md rounded-lg p-6 mb-6 border-l-4 border-green-500">
        <h2 class="text-xl font-bold text-gray-800 mb-4">
            <i class="bi bi-plus-circle"></i> Añadir Nueva Bicicleta
        </h2>

        <form method="POST" action="{{ route('users.bikes.store', $user->id) }}" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            @csrf

            <div>
                <label for="nombre" class="block text-sm font-medium text-gray-700 mb-1">Nombre *</label>
                <input type="text" name="nombre" id="nombre" required
                       class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-green-500 focus:border-green-500"
                       placeholder="Ej: Mountain Bike Pro"
                       value="{{ old('nombre') }}">
                @error('nombre')
                    <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="marca" class="block text-sm font-medium text-gray-700 mb-1">Marca *</label>
                <input type="text" name="marca" id="marca" required
                       class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-green-500 focus:border-green-500"
                       placeholder="Ej: Trek, Specialized..."
                       value="{{ old('marca') }}">
                @error('marca')
                    <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="anio_modelo" class="block text-sm font-medium text-gray-700 mb-1">Año del Modelo *</label>
                <input type="number" name="anio_modelo" id="anio_modelo" required
                       min="1900" max="{{ date('Y') }}"
                       class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-green-500 focus:border-green-500"
                       placeholder="{{ date('Y') }}"
                       value="{{ old('anio_modelo') }}">
                @error('anio_modelo')
                    <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="color" class="block text-sm font-medium text-gray-700 mb-1">Color</label>
                <input type="text" name="color" id="color"
                       class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-green-500 focus:border-green-500"
                       placeholder="Ej: Rojo, Azul..."
                       value="{{ old('color') }}">
                @error('color')
                    <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="kilometros" class="block text-sm font-medium text-gray-700 mb-1">Kilómetros</label>
                <input type="number" name="kilometros" id="kilometros" min="0"
                       class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-green-500 focus:border-green-500"
                       placeholder="Ej: 5000"
                       value="{{ old('kilometros') }}">
                @error('kilometros')
                    <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex items-end">
                <button type="submit" class="w-full px-4 py-2 bg-green-500 text-white rounded-md hover:bg-green-600 transition font-medium shadow-md">
                    <i class="bi bi-plus-lg"></i> Añadir Bicicleta
                </button>
            </div>
        </form>
    </div>

    <!-- Sección: Listado de Bicicletas -->
    <div class="bg-white shadow-md rounded-lg overflow-hidden">
        <div class="bg-gray-800 text-white px-6 py-4">
            <h2 class="text-xl font-bold">
                <i class="bi bi-list-ul"></i> Bicicletas Registradas ({{ $bikes->total() }})
            </h2>
        </div>

        @if($bikes->isEmpty())
            <div class="p-8 text-center text-gray-500">
                <i class="bi bi-inbox text-6xl mb-3"></i>
                <p class="text-lg">Este usuario aún no tiene bicicletas registradas.</p>
                <p class="text-sm">Usa el formulario de arriba para añadir la primera bicicleta.</p>
            </div>
        @else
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
                        <td data-label="ID" class="app-list-id">
                            {{ $bike->id }}
                        </td>
                        <td data-label="Bicicleta">
                            <span class="app-list-main">{{ $bike->nombre }}</span>
                            <span class="app-list-sub">{{ $bike->marca }}</span>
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
                                <a href="{{ route('bikes.revisions.index', ['bike' => $bike->id, 'from' => 'user_bikes']) }}" class="app-act app-act-primary">Revisiones</a>
                                <a href="{{ route('bikes.edit', ['bike' => $bike->id, 'from' => 'user_bikes']) }}" class="app-act">Editar</a>
                                @if (Auth::user()->isAdmin())
                                    <form action="{{ route('bikes.destroy', $bike->id) }}" method="POST" onsubmit="return confirm('¿Seguro que quieres eliminar esta bicicleta?')">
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
                    <tr><td colspan="6" class="app-list-empty">No hay bicicletas.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

            <!-- Paginación -->
            <div class="px-6 py-4 bg-gray-50 border-t border-gray-200">
                {{ $bikes->links() }}
            </div>
        @endif
    </div>
</div>

<style>
    @media (max-width: 768px) {
        .grid.grid-cols-1.md\:grid-cols-2.lg\:grid-cols-3 {
            grid-template-columns: 1fr;
        }
    }
</style>
@endsection
