@extends('layouts.app')

@section('content')
<div class="w-full">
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

    <x-cabecera titulo="Listado de Presupuestos" :buscar="route('presupuestos.index')" :lista="$presupuestos" :nombres="['presupuesto', 'presupuestos']"
        :conservar="request()->only(['origen', 'prioridad'])" ayuda="Buscar por cliente, teléfono, bicicleta, trabajo o ID…">
        <a href="{{ route('presupuestos.index', ['search' => request('search')]) }}" class="app-filter {{ !request('origen') && !request('prioridad') ? 'app-filter-active' : '' }}">Todos</a>
        @foreach (['prioridad' => ['Prioridad', ['premium' => 'Premium', 'urgente' => 'Urgente', 'normal' => 'Normal']], 'origen' => ['Origen', ['web' => 'Web', 'tienda' => 'Tienda']]] as $campo => [$grupo, $valores])
            <div class="flex flex-wrap items-center gap-2">
                <span class="text-sm font-medium text-slate-600">{{ $grupo }}</span>
                @foreach ($valores as $valor => $texto)
                    <a href="{{ $urlFiltro($campo, $valor) }}" class="app-filter {{ request($campo) === $valor ? 'app-filter-active' : '' }}" @if (request($campo) === $valor) aria-current="true" @endif>{{ $texto }}</a>
                @endforeach
            </div>
        @endforeach
    </x-cabecera>

    <div class="app-list-wrap">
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
                            @elseif ($noEntregados->contains($presupuesto->id))
                                <span class="app-status app-status-danger">WhatsApp no entregado</span>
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
                                <button type="button" class="app-act app-act-more" popovertarget="presupuesto-{{ $presupuesto->id }}" aria-label="Más acciones del presupuesto {{ $presupuesto->id }}">Más</button>
                                <div popover id="presupuesto-{{ $presupuesto->id }}" class="app-row-menu app-row-menu-inline">
                                    @if (!empty($presupuesto->user_id) && !empty($presupuesto->user_telefono))
                                        <a href="{{ route('presupuesto.enviar', ['clienteId' => $presupuesto->user_id, 'presupuestoId' => $presupuesto->id]) }}" data-envio title="Enviar por WhatsApp" class="app-row-menu-item"><span><span class="app-row-menu-extra">Enviar por </span>WhatsApp</span></a>
                                        <a href="{{ route('presupuesto.reenviar', ['clienteId' => $presupuesto->user_id, 'presupuestoId' => $presupuesto->id]) }}" data-envio title="Insistir por WhatsApp" class="app-row-menu-item"><span>Insistir<span class="app-row-menu-extra"> por WhatsApp</span></span></a>
                                    @else
                                        <span class="app-row-menu-note">Sin teléfono para WhatsApp</span>
                                    @endif
                                    @if ($presupuesto->user_email)
                                        <a href="{{ url("/enviar/correo/presupuesto/{$presupuesto->id}") . ($filtrosUrl ? '?' . http_build_query($filtrosUrl) : '') }}" data-envio title="Enviar por correo a {{ $presupuesto->user_email }}" class="app-row-menu-item"><span><span class="app-row-menu-extra">Enviar por </span>correo</span> <small class="block break-all font-normal text-slate-500">{{ $presupuesto->user_email }}</small></a>
                                    @else
                                        <span class="app-row-menu-note">Sin correo</span>
                                    @endif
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
