@extends('layouts.app-cliente')

@section('content')
    <h1 class="app-title">Historial de reparaciones</h1>
    <p class="mb-4 text-slate-600">{{ trim($bike->marca . ' ' . $bike->nombre) }}</p>

    <div class="app-list-wrap">
        <table class="app-list">
            <thead>
                <tr>
                    <th scope="col">Nº</th>
                    <th scope="col">Fecha</th>
                    <th scope="col">Trabajos</th>
                    <th scope="col">Estado</th>
                    <th scope="col" class="app-list-actions">Acciones</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($historial as $cita)
                    <tr>
                        <td data-label="Nº" class="app-list-id">{{ $cita->id }}</td>
                        <td data-label="Fecha" class="whitespace-nowrap">{{ ($fecha = $cita->fecha_asignada ?: $cita->calendario ?: $cita->created_at) ? \Carbon\Carbon::parse($fecha)->format('d/m/Y') : '—' }}</td>
                        <td data-label="Trabajos"><span class="app-list-text">{{ $cita->componentes->pluck('nombre')->join(', ') ?: ($cita->descripcion_cliente ?: 'Sin trabajos anotados') }}</span></td>
                        <td data-label="Estado"><span class="app-status">{{ $cita->estadoParaCliente() }}</span></td>
                        <td data-label="Acciones" class="app-list-actions">
                            <div class="app-acts"><a href="{{ route('cliente.reparacion_completa', $cita->id) }}" class="app-act">Ver</a></div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="app-list-empty">Esta bicicleta todavía no tiene reparaciones.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <a href="{{ route('cliente.perfil') }}" class="app-act mt-4">Volver a mis bicicletas</a>
@endsection
