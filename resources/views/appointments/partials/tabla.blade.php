{{-- Listado de órdenes, común a las dos zonas. Recibe $zona ('appointments' | 'mecanico'). --}}
    <div class="app-list-wrap">
        <table class="app-list app-list-strong">
            <thead>
                <tr>
                    <th scope="col">Bicicleta</th>
                    <th scope="col">Trabajos</th>
                    <th scope="col">Prioridad</th>
                    <th scope="col">Estado</th>
                    <th scope="col" class="whitespace-nowrap">Tiempo</th>
                    <th scope="col">{{ $zona === 'mecanico' ? 'Mecánico' : 'Fecha asignada' }}</th>
                    <th scope="col" class="app-list-actions">Acciones</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($appointments as $appointment)
                    <tr @class(['app-row-danger' => filled($appointment->descripcion_problema), 'app-row-warning' => blank($appointment->descripcion_problema) && $appointment->estado === 'en proceso'])>
                        <td data-label="Bicicleta">
                            <span class="app-list-main">{{ trim("{$appointment->bike?->marca} {$appointment->bike?->nombre} {$appointment->bike?->color}") ?: 'Sin bicicleta' }}</span>
                            <span class="app-list-sub">{{ $appointment->bike?->user?->name ?? 'Sin cliente' }}@if (filled($appointment->idprograma)) · ID {{ $appointment->idprograma }}@endif</span>
                        </td>
                        <td data-label="Trabajos">
                            <span class="app-list-text">{{ $appointment->componentes->pluck('nombre')->join(', ') ?: 'Sin trabajos' }}</span>
                            @if (filled($appointment->descripcion_problema))
                                <span class="app-list-issue">Incidencia: {{ $appointment->descripcion_problema }}</span>
                            @endif
                        </td>
                        <td data-label="Prioridad">
                            <span class="app-badge app-badge-priority-{{ $appointment->prioridad ?: 'normal' }}">{{ ucfirst($appointment->prioridad ?: 'normal') }}</span>
                        </td>
                        <td data-label="Estado">
                            @if (filled($appointment->descripcion_problema))
                                <span class="app-status app-status-danger">Con incidencia</span>
                            @elseif ($appointment->estado === 'en proceso')
                                <span class="app-status app-status-warning">En proceso</span>
                            @else
                                <span class="app-status">Sin empezar</span>
                            @endif
                        </td>
                        <td data-label="Tiempo" class="whitespace-nowrap">
                            {{ (int) $appointment->horas_total }} min
                        </td>
                        <td data-label="{{ $zona === 'mecanico' ? 'Mecánico' : 'Fecha asignada' }}">
                            @if ($zona === 'mecanico')
                                {{ $appointment->usuarios_asignados->pluck('name')->join(', ') ?: 'Sin asignar' }}
                            @else
                                <span class="block whitespace-nowrap">{{ $appointment->fecha_asignada ? \Carbon\Carbon::parse($appointment->fecha_asignada)->format('d/m/Y') : 'Pendiente' }}</span>
                                <span class="app-list-sub whitespace-nowrap">Creada el {{ \Carbon\Carbon::parse($appointment->created_at)->format('d/m/Y') }}</span>
                            @endif
                        </td>
                        <td data-label="Acciones" class="app-list-actions">
                            <div class="app-acts">
                                @if ($appointment->estado === 'pendiente')
                                    <form action="{{ route($zona . '.updateEstado', $appointment->id) }}" method="POST">
                                        @csrf
                                        @method('PUT')
                                        <input type="hidden" name="estado" value="en proceso">
                                        <input type="hidden" name="return_page" value="{{ request('page') }}">
                                        <input type="hidden" name="return_search" value="{{ request('search') }}">
                                        <input type="hidden" name="return_filtro" value="{{ request('filtro') }}">
                                        <input type="hidden" name="return_url" value="{{ $returnUrl }}">
                                        <button type="submit" class="app-act app-act-primary">Revisar</button>
                                    </form>
                                @elseif ($appointment->estado === 'en proceso')
                                    <a href="{{ route($zona . '.reparacion.show', array_merge(['appointment' => $appointment->id, 'return_url' => $returnUrl], $indexContext)) }}" class="app-act app-act-primary">Reparación</a>
                                    <a href="{{ route($zona . '.confirmCompletion', array_merge(['appointment' => $appointment->id, 'return_url' => $returnUrl], $indexContext)) }}" class="app-act app-act-success">{{ $zona === 'mecanico' ? 'Finalizar' : 'Completar' }}</a>
                                @endif
                                @if ($zona === 'mecanico')
                                    <a href="{{ route('mecanico.show', array_merge(['appointment' => $appointment->id, 'return_url' => $returnUrl], $indexContext)) }}" class="app-act">Ver</a>
                                @else
                                    <button type="button" class="app-act app-act-more" popovertarget="orden-{{ $appointment->id }}" aria-label="Más acciones de la orden {{ $appointment->id }}">Más</button>
                                    <div popover id="orden-{{ $appointment->id }}" class="app-row-menu app-row-menu-inline">
                                        <a href="{{ route('appointments.show', array_merge(['appointment' => $appointment->id, 'return_url' => $returnUrl], $indexContext)) }}" class="app-row-menu-item">Ver</a>
                                        <a href="{{ route('appointments.edit', array_merge(['appointment' => $appointment->id, 'return_url' => $returnUrl], $indexContext)) }}" class="app-row-menu-item">Editar</a>
                                        @if (Auth::user()->isAdmin())
                                            <form action="{{ route('appointments.destroy', $appointment->id) }}" method="POST" onsubmit="return confirm('¿Seguro que quieres eliminar esta orden?')">
                                                @csrf
                                                @method('DELETE')
                                                <input type="hidden" name="return_page" value="{{ request('page') }}">
                                                <input type="hidden" name="return_search" value="{{ request('search') }}">
                                                <input type="hidden" name="return_filtro" value="{{ request('filtro') }}">
                                                <input type="hidden" name="return_url" value="{{ $returnUrl }}">
                                                <button type="submit" class="app-row-menu-item app-row-menu-danger">Eliminar</button>
                                            </form>
                                        @endif
                                    </div>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="app-list-empty">No hay órdenes con estos filtros.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
