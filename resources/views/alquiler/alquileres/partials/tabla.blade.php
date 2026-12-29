{{-- Listado de alquileres, abiertos y finalizados. Recibe $alquileres, $titulo, $ruta y $vacio. --}}
@php
    $fecha = fn ($dia) => \Carbon\Carbon::parse($dia)->format('d/m/Y');
    $euros = fn ($importe) => number_format((float) $importe, 2, ',', '.') . ' €';
@endphp
<x-cabecera :titulo="$titulo" :buscar="route($ruta)" :lista="$alquileres" :nombres="['alquiler', 'alquileres']"
    ayuda="Buscar por cliente, teléfono, DNI o bici…" />

<div class="app-list-wrap">
    <table class="app-list">
        <thead>
            <tr>
                <th scope="col" class="app-list-id">ID</th>
                <th scope="col">Cliente</th>
                <th scope="col">Material</th>
                <th scope="col" class="whitespace-nowrap">Fechas</th>
                <th scope="col">Estado</th>
                <th scope="col" class="app-list-num">Total</th>
                <th scope="col" class="app-list-actions">Acciones</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($alquileres as $alquiler)
                @php
                    $dias = \App\Models\Alquiler::dias($alquiler->fecha_inicio, $alquiler->fecha_fin);
                    $abierto = $alquiler->estaAbierto();
                @endphp
                <tr @class([
                    'app-row-warning' => $abierto && $alquiler->fallo,
                    'app-row-info' => ! $alquiler->fallo && $alquiler->web && $alquiler->estado === 'reservado',
                    'app-row-danger' => ! $alquiler->fallo && ! $alquiler->web && $alquiler->estado === 'reservado',
                    'app-row-success' => ! $alquiler->fallo && $alquiler->estado === 'activo',
                ])>
                    <td data-label="ID" class="app-list-id">{{ $alquiler->id }}</td>
                    <td data-label="Cliente">
                        <span class="app-list-main">{{ $alquiler->usuario->nombre ?? 'Sin cliente' }}</span>
                        <span class="app-list-sub">{{ $alquiler->usuario->telefono ?? '' }}</span>
                    </td>
                    <td data-label="Material">
                        <span class="app-list-text">{{ $alquiler->materiales->take(3)->map->nombre_completo->implode(', ') ?: '—' }}@if ($alquiler->materiales->count() > 3) y {{ $alquiler->materiales->count() - 3 }} más @endif</span>
                    </td>
                    <td data-label="Fechas" class="whitespace-nowrap">
                        <span class="block">{{ $fecha($alquiler->fecha_inicio) }}@if ($alquiler->fecha_fin !== $alquiler->fecha_inicio) – {{ $fecha($alquiler->fecha_fin) }}@endif</span>
                        <span class="app-list-sub">{{ $dias }} {{ $dias === 1 ? 'día' : 'días' }}</span>
                    </td>
                    <td data-label="Estado">
                        <span class="flex flex-wrap gap-1">@include('alquiler.alquileres.partials.estado')</span>
                        <span class="app-list-sub">{{ $alquiler->web ? 'Web' : 'Tienda' }}</span>
                    </td>
                    <td data-label="Total" class="app-list-num">
                        <span class="block font-semibold">{{ $euros($alquiler->total_precio) }}</span>
                        @if ($abierto && $alquiler->reserva_precio > 0)
                            <span class="app-list-sub">Reserva {{ $euros($alquiler->reserva_precio) }}</span>
                            <span class="app-list-sub">Quedan {{ $euros($alquiler->total_precio - $alquiler->reserva_precio) }}</span>
                        @endif
                    </td>
                    <td data-label="Acciones" class="app-list-actions">
                        <div class="app-acts">
                            <a href="{{ route('alquileres.show', $alquiler) }}" class="app-act app-act-primary">Ver</a>
                            <a href="{{ route('alquileres.edit', $alquiler) }}" class="app-act">Editar</a>
                            @if ($abierto && Auth::user()->isAdmin())
                                <form action="{{ route('alquileres.destroy', $alquiler) }}" method="POST" onsubmit="return confirm('¿Eliminar el alquiler de ' + @js($alquiler->usuario->nombre ?? 'este cliente') + '? No se puede deshacer.')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="app-act app-act-danger">Eliminar</button>
                                </form>
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="app-list-empty">{{ request('search') ? 'No hay ningún alquiler con esa búsqueda.' : $vacio }}</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-6">{{ $alquileres->links() }}</div>
