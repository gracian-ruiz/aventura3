@extends('layouts.app-cliente')

@section('content')
    <h1 class="app-title">Revisiones</h1>
    <p class="mb-4 text-slate-600">{{ trim($bike->marca . ' ' . $bike->nombre) }}</p>

    <div class="app-list-wrap">
        <table class="app-list">
            <thead>
                <tr>
                    <th scope="col">Componente</th>
                    <th scope="col">Qué se hizo</th>
                    <th scope="col">Fecha</th>
                    <th scope="col">Próxima revisión</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($revisiones as $revision)
                    <tr>
                        <td data-label="Componente"><span class="app-list-main">{{ $revision->componente->nombre ?? '—' }}</span></td>
                        <td data-label="Qué se hizo"><span class="app-list-text">{{ $revision->descripcion }}</span></td>
                        <td data-label="Fecha" class="whitespace-nowrap">{{ $revision->fecha_revision ? \Carbon\Carbon::parse($revision->fecha_revision)->format('d/m/Y') : '—' }}</td>
                        <td data-label="Próxima revisión" class="whitespace-nowrap">{{ $revision->proxima_revision ? \Carbon\Carbon::parse($revision->proxima_revision)->format('d/m/Y') : '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="app-list-empty">Esta bicicleta todavía no tiene revisiones.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <a href="{{ route('cliente.perfil') }}" class="app-act mt-4">Volver a mis bicicletas</a>
@endsection
