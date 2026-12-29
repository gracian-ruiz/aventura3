@extends('layouts.app-cliente')

@php($euros = fn ($valor) => number_format($valor, 2, ',', '.') . ' €')

@section('content')
<div class="mx-auto max-w-3xl">
    <h1 class="app-title">Reparación {{ $appointment->id }}</h1>
    <p class="mb-4 text-slate-600">{{ trim($appointment->bike->marca . ' ' . $appointment->bike->nombre) }}</p>

    <section class="app-panel p-5 sm:p-8">
        <p class="mb-3"><span class="app-status {{ ['en proceso' => 'app-status-info', 'reparacion' => 'app-status-info', 'pendiente' => 'app-status-warning', 'completada' => 'app-status-success', 'denegado' => 'app-status-danger'][$appointment->estado] ?? '' }}">{{ $appointment->estadoParaCliente() }}</span></p>

        @if (in_array($appointment->estado, ['pendiente', 'en proceso', 'reparacion'], true))
            <p>{{ ($fecha = $appointment->fecha_asignada ?: $appointment->calendario) ? 'Fecha prevista: ' . \Carbon\Carbon::parse($fecha)->format('d/m/Y') : 'El taller todavía no ha puesto fecha.' }}</p>
        @endif
        @if ($appointment->descripcion_cliente)
            <p class="break-words text-slate-600">Nos dijiste: {{ $appointment->descripcion_cliente }}</p>
        @endif

        <h2 class="mt-5 mb-2 text-lg font-semibold">Trabajos</h2>
        @if ($lineas->isEmpty())
            <p class="mb-0 text-slate-600">No hay trabajos anotados.</p>
        @else
            <ul class="m-0 list-none divide-y divide-slate-200 border-y border-slate-200 p-0">
                @foreach ($lineas as $linea)
                    <li class="flex items-start justify-between gap-4 py-3">
                        <div class="min-w-0 break-words">
                            <p class="mb-0 font-semibold">{{ $linea->nombre }}</p>
                            @if (filled($linea->texto) && $linea->texto !== $linea->nombre)
                                <p class="mb-0 whitespace-pre-line text-sm text-slate-600">{{ $linea->texto }}</p>
                            @endif
                            @if ($appointment->estado === 'en proceso')
                                <p class="mb-0 text-sm {{ $linea->checked ? 'text-green-700' : 'text-slate-600' }}">{{ $linea->checked ? 'Hecho' : 'Por hacer' }}</p>
                            @endif
                        </div>
                        <p class="mb-0 shrink-0 font-semibold tabular-nums">{{ $euros($linea->importe) }}</p>
                    </li>
                @endforeach
            </ul>
            <p class="mt-4 mb-0 flex items-baseline justify-between gap-4 text-xl font-bold">
                <span>Total <span class="text-sm font-normal text-slate-600">IVA incluido</span></span>
                <span class="tabular-nums">{{ $euros($lineas->sum('importe')) }}</span>
            </p>
        @endif
    </section>

    <a href="{{ route('cliente.perfil') }}" class="app-act mt-4">Volver a mis bicicletas</a>
</div>
@endsection
