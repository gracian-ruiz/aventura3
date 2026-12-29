{{-- Ficha de una orden, común a las dos zonas. Recibe $zona ('appointments' | 'mecanico'). --}}
@php
    $orden = $appointment->first();
    $lineas = $appointment->filter(fn ($linea) => filled($linea->component_nombre))->map(function ($linea) {
        $bruto = (float) $linea->total_precio + (float) $linea->precio_material;
        $linea->total = max($bruto - round($bruto * (float) $linea->descuento / 100, 2), 0);

        return $linea;
    });
    $euros = fn ($valor) => number_format((float) $valor, 2, ',', '.') . ' €';
@endphp

<div class="mb-5">
    <h1 class="app-title">{{ trim($orden->bike_marca . ' ' . $orden->bike_nombre) }}</h1>
    <p class="text-slate-600">
        {{ $orden->cliente_nombre ?? 'Cliente sin asignar' }}
        · {{ $orden->appointment_fecha ? 'Fecha asignada: ' . \Carbon\Carbon::parse($orden->appointment_fecha)->format('d/m/Y') : 'Sin fecha asignada' }}
    </p>
</div>

<div class="app-list-wrap">
    <table class="app-list">
        <thead>
            <tr>
                <th scope="col">Trabajo</th>
                <th scope="col" class="app-list-num">Tiempo</th>
                <th scope="col" class="app-list-num">Mano de obra</th>
                <th scope="col" class="app-list-num">Material</th>
                <th scope="col" class="app-list-num">Descuento</th>
                <th scope="col" class="app-list-num">Total</th>
                <th scope="col">Hecho por</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($lineas as $linea)
                <tr>
                    <td data-label="Trabajo">
                        <span class="app-list-main">{{ $linea->component_nombre }}</span>
                        @if (filled($linea->texto))<span class="app-list-text app-list-sub">{{ $linea->texto }}</span>@endif
                    </td>
                    <td data-label="Tiempo" class="app-list-num">{{ (int) $linea->horas_trabajo }} min</td>
                    <td data-label="Mano de obra" class="app-list-num">{{ $euros($linea->total_precio) }}</td>
                    <td data-label="Material" class="app-list-num">{{ $euros($linea->precio_material) }}</td>
                    <td data-label="Descuento" class="app-list-num">{{ (float) $linea->descuento ? number_format((float) $linea->descuento, 2, ',', '.') . ' %' : '—' }}</td>
                    <td data-label="Total" class="app-list-num"><strong>{{ $euros($linea->total) }}</strong></td>
                    <td data-label="Hecho por">{{ $linea->mecanico_nombre ?? ($linea->checked ? 'Hecho' : 'Sin hacer') }}</td>
                </tr>
            @empty
                <tr><td colspan="7" class="app-list-empty">Esta orden no tiene trabajos.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

@if ($lineas->isNotEmpty())
    <p class="mt-4 text-right text-xl font-bold tabular-nums">
        {{ $euros($lineas->sum('total')) }} <span class="text-sm font-normal text-slate-600">IVA incl. · {{ (int) $lineas->sum('horas_trabajo') }} min</span>
    </p>
@endif

<div class="mt-6 flex flex-wrap gap-3">
    <a href="{{ $returnUrl ?: route($zona . '.index', $indexContext ?? []) }}" class="app-btn app-btn-primary">Volver</a>
    <a href="{{ route('presupuestos.pdf', $orden->appointment_id) }}" class="app-btn app-btn-pdf">Descargar PDF</a>
    @if ($zona === 'appointments' && $enTaller)
        <form action="{{ route('appointments.quitarOrdenTaller', $orden->appointment_id) }}" method="POST"
            onsubmit="return confirm('¿Seguro que quieres quitar esta orden del taller y devolverla a presupuesto?');">
            @csrf
            @method('PATCH')
            <input type="hidden" name="return_page" value="{{ $indexContext['page'] ?? '' }}">
            <input type="hidden" name="return_search" value="{{ $indexContext['search'] ?? '' }}">
            <input type="hidden" name="return_filtro" value="{{ $indexContext['filtro'] ?? '' }}">
            <input type="hidden" name="return_url" value="{{ $returnUrl }}">
            <button type="submit" class="app-btn bg-yellow-500 text-white hover:bg-yellow-600">Quitar del taller</button>
        </form>
    @endif
</div>
