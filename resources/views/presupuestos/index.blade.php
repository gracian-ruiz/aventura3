@extends('layouts.app')

@section('content')
<!-- 🔹 Contenedor a pantalla completa -->
<div class="w-full mt-8">

    <h1 class="app-title text-center mb-4">Listado de Presupuestos</h1>

    @php
        $indexContext = request()->only(['page', 'search', 'origen', 'prioridad']);
        $filtrosUrl = array_filter($indexContext, fn ($v) => $v !== null && $v !== '');
        // Pulsar un filtro activo lo quita
        $urlFiltro = fn ($campo, $valor) => route('presupuestos.index', array_filter([
            'search' => request('search'),
            'origen' => request('origen'),
            'prioridad' => request('prioridad'),
            $campo => request($campo) === $valor ? null : $valor,
        ]));
    @endphp

    <!-- Formulario de Búsqueda + Filtros -->
    <div class="app-toolbar">
    <form method="GET" action="{{ route('presupuestos.index') }}" class="mb-4">
        <div class="app-search-row">
            <input type="search" name="search" aria-label="Buscar" value="{{ request('search') }}" 
                placeholder="Buscar presupuesto por cliente o bicicleta..."
                class="app-search-input sm:flex-1">
            <button type="submit" class="app-btn app-btn-primary">
                Buscar
            </button>
        </div>
    </form>

    <div class="flex flex-wrap items-center gap-x-6 gap-y-3">
        <a href="{{ route('presupuestos.index', ['search' => request('search')]) }}" class="app-filter {{ !request('origen') && !request('prioridad') ? 'app-filter-active' : '' }}">Todos</a>
        @foreach (['prioridad' => ['Prioridad', ['premium' => 'Premium', 'urgente' => 'Urgente', 'normal' => 'Normal']], 'origen' => ['Origen', ['web' => 'Web', 'tienda' => 'Tienda']]] as $campo => [$titulo, $valores])
            <div class="flex flex-wrap items-center gap-2">
                <span class="text-sm font-medium text-slate-600">{{ $titulo }}</span>
                @foreach ($valores as $valor => $texto)
                    <a href="{{ $urlFiltro($campo, $valor) }}" class="app-filter {{ request($campo) === $valor ? 'app-filter-active' : '' }}" @if (request($campo) === $valor) aria-current="true" @endif>{{ $texto }}</a>
                @endforeach
            </div>
        @endforeach
    </div>
    <div class="mt-2 text-sm text-slate-600">
        Mostrando {{ $presupuestos->count() }} de {{ $presupuestos->total() }} presupuestos
    </div>
    </div>

    <!-- Mensajes de éxito -->
    @if (session('success'))
        <div class="mt-4 p-3 bg-green-100 border border-green-400 text-green-700 rounded">
            {{ session('success') }}
        </div>
    @endif

    @if (session('error'))
        <div class="mt-4 p-3 bg-red-100 border border-red-400 text-red-700 rounded">
            {{ session('error') }}
        </div>
    @endif

    <!-- 🔹 Tabla a ancho completo -->
    <div class="app-list-wrap mt-6">
        <table class="app-list">
            <thead>
                <tr>
                    <th scope="col" class="app-list-id">Nº</th>
                    <th scope="col">Cliente</th>
                    <th scope="col" class="whitespace-nowrap">Fecha</th>
                    <th scope="col" class="app-list-num">Importe</th>
                    <th scope="col">Prioridad</th>
                    <th scope="col">Origen</th>
                    <th scope="col">Estado</th>
                    <th scope="col" class="app-list-actions">Acciones</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($presupuestos as $presupuesto)
                    <tr @class(['app-row-danger' => $presupuesto->estado === 'denegado', 'app-row-warning' => in_array($presupuesto->estado, ['vacia', 'vacía'], true)])>
                        <td data-label="Nº" class="app-list-id">
                            <span class="app-list-main">{{ $presupuesto->id }}</span>
                            <span class="app-list-sub">{{ $presupuesto->idprograma }}</span>
                        </td>
                        <td data-label="Cliente">
                            <span class="app-list-main">{{ $presupuesto->user_nombre ?? 'Sin cliente' }}</span>
                            <span class="app-list-sub">{{ trim(($presupuesto->bike_marca ?? '') . ' ' . ($presupuesto->bike_nombre ?? '')) ?: 'Sin bicicleta' }}</span>
                        </td>
                        <td data-label="Fecha" class="whitespace-nowrap">
                            {{ $presupuesto->created_at ? \Carbon\Carbon::parse($presupuesto->created_at)->format('d/m/Y') : '—' }}
                        </td>
                        <td data-label="Importe" class="app-list-num">
                            {{ number_format((float) $presupuesto->precio_total, 2, ',', '.') }} €
                        </td>
                        <td data-label="Prioridad">
                            <span class="app-badge app-badge-priority-{{ $presupuesto->prioridad ?: 'normal' }}">{{ ucfirst($presupuesto->prioridad ?: 'normal') }}</span>
                        </td>
                        <td data-label="Origen">
                            {{ $presupuesto->web ? 'Web' : 'Tienda' }}
                        </td>
                        <td data-label="Estado">
                            @if ($presupuesto->estado === 'denegado')
                                <span class="app-status app-status-danger">Denegado</span>
                            @elseif (in_array($presupuesto->estado, ['vacia', 'vacía'], true))
                                <span class="app-status app-status-warning">Sin trabajos</span>
                            @elseif ($presupuesto->presupuesto_enviado)
                                <span class="app-status app-status-success">Enviado al cliente</span>
                            @else
                                <span class="app-status">Sin enviar</span>
                            @endif
                        </td>
                        <td data-label="Acciones" class="app-list-actions">
                            <div class="app-acts">
                                <a href="{{ route('presupuestos.factura', array_merge(['id' => $presupuesto->id], $indexContext)) }}" class="app-act app-act-primary">Ver</a>
                                <a href="{{ route('presupuestos.edit', array_merge(['presupuesto' => $presupuesto->id], $indexContext)) }}" class="app-act">Editar</a>
                                <form action="{{ route('presupuestos.actualizarEstado', $presupuesto->id) }}" method="POST">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="estado" value="aprobado">
                                    <input type="hidden" name="return_page" value="{{ request('page') }}">
                                    <input type="hidden" name="return_search" value="{{ request('search') }}">
                                    <input type="hidden" name="return_origen" value="{{ request('origen') }}">
                                    <input type="hidden" name="return_prioridad" value="{{ request('prioridad') }}">
                                    <button type="submit" class="app-act app-act-success">Aprobar</button>
                                </form>
                                <button type="button" class="app-act" popovertarget="presupuesto-{{ $presupuesto->id }}" aria-label="Más acciones de el presupuesto {{ $presupuesto->id }}">Más</button>
                                <div popover id="presupuesto-{{ $presupuesto->id }}" class="app-row-menu">
                                    @if (!empty($presupuesto->user_id) && !empty($presupuesto->user_telefono))
                                        <a href="{{ route('presupuesto.enviar', ['clienteId' => $presupuesto->user_id, 'presupuestoId' => $presupuesto->id]) }}" data-envio class="app-row-menu-item">Enviar por WhatsApp</a>
                                        <a href="{{ route('presupuesto.reenviar', ['clienteId' => $presupuesto->user_id, 'presupuestoId' => $presupuesto->id]) }}" data-envio class="app-row-menu-item">Insistir por WhatsApp</a>
                                    @else
                                        <span class="app-row-menu-note">Sin teléfono para WhatsApp</span>
                                    @endif
                                    <a href="{{ url("/enviar/correo/presupuesto/{$presupuesto->id}") . ($filtrosUrl ? '?' . http_build_query($filtrosUrl) : '') }}" data-envio class="app-row-menu-item">Enviar por correo</a>
                                    <form action="{{ route('presupuestos.actualizarEstado', $presupuesto->id) }}" method="POST">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="estado" value="denegado">
                                        <input type="hidden" name="return_page" value="{{ request('page') }}">
                                        <input type="hidden" name="return_search" value="{{ request('search') }}">
                                        <input type="hidden" name="return_origen" value="{{ request('origen') }}">
                                        <input type="hidden" name="return_prioridad" value="{{ request('prioridad') }}">
                                        <button type="submit" class="app-row-menu-item app-row-menu-danger">Denegar</button>
                                    </form>
                                    @if (Auth::user()->isAdmin())
                                        <form action="{{ route('presupuestos.destroy', $presupuesto->id) }}" method="POST" onsubmit="return confirm('¿Estás seguro de que deseas eliminar este presupuesto?')">
                                            @csrf
                                            @method('DELETE')
                                            <input type="hidden" name="return_page" value="{{ request('page') }}">
                                            <input type="hidden" name="return_search" value="{{ request('search') }}">
                                            <input type="hidden" name="return_origen" value="{{ request('origen') }}">
                                            <input type="hidden" name="return_prioridad" value="{{ request('prioridad') }}">
                                            <button type="submit" class="app-row-menu-item app-row-menu-danger">Eliminar</button>
                                        </form>
                                    @endif
                                </div>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="app-list-empty">No se ha encontrado ningún presupuesto.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <!-- Paginación -->
    <div class="mt-6">
        {{ $presupuestos->appends(request()->query())->links() }}
    </div>
</div>
@endsection
