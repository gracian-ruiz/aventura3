@extends('layouts.app')

@section('content')
<div class="w-full py-4 sm:py-6">
    <h1 class="text-xl sm:text-2xl lg:text-3xl font-bold mb-4 sm:mb-6">Histórico de Citas</h1>

    @if (session('success'))
        <div class="mt-4 p-3 bg-green-100 border border-green-400 text-green-700 rounded text-sm sm:text-base">
            {{ session('success') }}
        </div>
    @endif

    @php
        $mecanicos = \App\Models\User::whereIn('id', $completedAppointments->pluck('usuario_taller_id')->filter()->unique())->pluck('name', 'id');
    @endphp
    <div class="app-list-wrap mt-6">
        <table class="app-list">
            <thead>
                <tr>
                    <th scope="col" class="app-list-id">ID</th>
                    <th scope="col">Bicicleta</th>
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
                            {{ \Carbon\Carbon::parse($appointment->created_at)->format('d/m/Y H:i') }}
                        </td>
                        <td data-label="Completada" class="whitespace-nowrap">
                            {{ \Carbon\Carbon::parse($appointment->updated_at)->format('d/m/Y H:i') }}
                        </td>
                        <td data-label="Acciones" class="app-list-actions">
                            <div class="app-acts">
                                <a href="{{ route('appointments.show', $appointment->id) }}" class="app-act app-act-primary">Ver</a>
                                @if (Auth::user()->isAdmin())
                                    <form action="{{ route('appointments.destroy', $appointment->id) }}" method="POST" onsubmit="return confirm('¿Seguro que quieres eliminar esta cita del historial?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="app-act app-act-danger">Eliminar</button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="app-list-empty">Todavía no hay citas completadas.</td></tr>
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
