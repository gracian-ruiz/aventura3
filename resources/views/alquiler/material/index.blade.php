@extends('layouts.app2')

@section('content')
<div class="w-full">
    <x-cabecera titulo="Materiales de Alquiler" :buscar="route('material.index')" :lista="$materials" :nombres="['material', 'materiales']"
        ayuda="Buscar por modelo, tipo o talla…">
        <x-slot:acciones>
            <a href="{{ route('material.create') }}" class="app-btn app-btn-success">+ Nuevo Material</a>
        </x-slot:acciones>
    </x-cabecera>

    <div class="app-list-wrap">
        <table class="app-list">
            <thead>
                <tr>
                    <th scope="col" class="app-list-id">ID</th>
                    <th scope="col">Material</th>
                    <th scope="col">Talla</th>
                    <th scope="col">Estado</th>
                    <th scope="col" class="app-list-num">Precio por día</th>
                    <th scope="col" class="app-list-num">Reserva por día</th>
                    <th scope="col" class="app-list-num">Amortización</th>
                    <th scope="col" class="app-list-actions">Acciones</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($materials as $material)
                    <tr>
                        <td data-label="ID" class="app-list-id">
                            {{ $material->id }}
                        </td>
                        <td data-label="Material">
                            <span class="app-list-main">{{ $material->nombre }}</span>
                            <span class="app-list-sub">{{ $material->tipo_texto }}</span>
                        </td>
                        <td data-label="Talla">
                            {{ $material->talla ?: '—' }}
                        </td>
                        <td data-label="Estado">
                            @if ($enCurso = $material->alquileresEnCurso->first())
                                <a href="{{ route('alquileres.show', $enCurso) }}" class="app-status app-status-info" title="Ver el alquiler">Alquilado hasta el {{ \Carbon\Carbon::parse($enCurso->pivot->fecha_fin)->format('d/m') }}</a>
                            @elseif ($material->estado === 'disponible')
                                <span class="app-status app-status-success">Disponible</span>
                            @endif
                            @if ($material->estado === 'mantenimiento')
                                <span class="app-status app-status-warning">En mantenimiento</span>
                            @endif
                        </td>
                        <td data-label="Precio por día" class="app-list-num">
                            {{ number_format((float) $material->precio_dia, 2, ',', '.') }} €
                        </td>
                        <td data-label="Reserva por día" class="app-list-num">
                            {{ number_format((float) $material->reserva_precio, 2, ',', '.') }} €
                        </td>
                        <td data-label="Amortización" class="app-list-num">
                            {{ number_format((float) $material->amortizacion, 2, ',', '.') }} €
                        </td>
                        <td data-label="Acciones" class="app-list-actions">
                            <div class="app-acts">
                                <a href="{{ route('material.edit', $material->id) }}" class="app-act">Editar</a>
                                @if (Auth::user()->isAdmin())
                                    <form action="{{ route('material.destroy', $material->id) }}" method="POST" onsubmit="return confirm('¿Eliminar ' + @js($material->nombre_completo) + '? Dejará de poder alquilarse. Los alquileres que ya tenía se conservan.')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="app-act app-act-danger">Eliminar</button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="app-list-empty">No hay material.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <!-- Paginación -->
    <div class="mt-6">
        {{ $materials->links() }}
    </div>
</div>
@endsection
