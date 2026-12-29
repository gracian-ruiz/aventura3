@extends('layouts.app')

@section('content')
<div class="w-full">
    <x-cabecera titulo="Órdenes terminadas" :buscar="route('appointments.historico')" :lista="$completedAppointments" :nombres="['orden', 'órdenes']"
        ayuda="Buscar por cliente, teléfono, bicicleta, trabajo o ID…" />

    @php
        $mecanicos = \App\Models\User::whereIn('id', $completedAppointments->pluck('usuario_taller_id')->filter()->unique())->pluck('name', 'id');
    @endphp
    <div class="app-list-wrap">
        <table class="app-list">
            <thead>
                <tr>
                    <th scope="col" class="app-list-id">ID</th>
                    <th scope="col">Bicicleta</th>
                    <th scope="col">Trabajos</th>
                    <th scope="col">Mecánico</th>
                    <th scope="col">Prioridad</th>
                    <th scope="col" class="app-list-num">Tiempo</th>
                    <th scope="col" class="whitespace-nowrap">Creada</th>
                    <th scope="col" class="whitespace-nowrap">Completada</th>
                    <th scope="col" class="app-list-actions">Acciones</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($completedAppointments as $appointment)
                    <tr>
                        <td data-label="ID" class="app-list-id">
                            {{ $appointment->id }}
                        </td>
                        <td data-label="Bicicleta">
                            <span class="app-list-main">{{ trim(($appointment->bike->marca ?? '') . ' ' . ($appointment->bike->nombre ?? '')) ?: 'Sin bicicleta' }}</span>
                            <span class="app-list-sub">{{ $appointment->bike->user->name ?? 'Sin cliente' }}</span>
                        </td>
                        <td data-label="Trabajos">
                            <span class="app-list-text">{{ $appointment->componentes->pluck('nombre')->join(', ') ?: '—' }}</span>
                        </td>
                        <td data-label="Mecánico">
                            {{ $mecanicos[$appointment->usuario_taller_id] ?? '—' }}
                        </td>
                        <td data-label="Prioridad">
                            <span class="app-badge app-badge-priority-{{ $appointment->prioridad ?: 'normal' }}">{{ ucfirst($appointment->prioridad ?: 'normal') }}</span>
                        </td>
                        <td data-label="Tiempo" class="app-list-num">
                            {{ (int) $appointment->horas_total }} min
                        </td>
                        <td data-label="Creada" class="whitespace-nowrap">
                            {{ $appointment->created_at?->format('d/m/Y') ?? '—' }}
                        </td>
                        <td data-label="Completada" class="whitespace-nowrap">
                            <span class="block">{{ $appointment->updated_at?->format('d/m/Y') ?? '—' }}</span>
                            @if ($noEntregados->contains($appointment->id) && !$appointment->reparacion_enviado)
                                <span class="mt-1 block text-sm font-semibold text-red-700">WhatsApp no entregado</span>
                            @endif
                        </td>
                        <td data-label="Acciones" class="app-list-actions">
                            <div class="app-acts">
                                <a href="{{ route('appointments.show', ['appointment' => $appointment->id, 'return_url' => request()->fullUrl()]) }}" class="app-act app-act-primary">Ver</a>
                                @if (Auth::user()->isAdmin())
                                    <form action="{{ route('appointments.destroy', $appointment->id) }}" method="POST" onsubmit="return confirm('¿Seguro que quieres eliminar esta orden del histórico?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="app-act app-act-danger">Eliminar</button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="app-list-empty">{{ $search ? 'No hay órdenes terminadas que coincidan.' : 'Todavía no hay órdenes terminadas.' }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <!-- Paginación -->
    <div class="mt-4 sm:mt-6">
        {{ $completedAppointments->links() }}
    </div>
</div>
@endsection
