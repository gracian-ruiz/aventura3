@extends('layouts.app-cliente')

@php($euros = fn ($valor) => number_format($valor, 2, ',', '.') . ' €')

@section('content')
<div class="mx-auto max-w-3xl">
    <h1 class="app-title">Presupuesto de tu bicicleta</h1>
    <p class="mb-4 text-slate-600">{{ trim($appointment->bike->marca . ' ' . $appointment->bike->nombre) }}@if ($appointment->calendario) · Cita del {{ \Carbon\Carbon::parse($appointment->calendario)->format('d/m/Y') }}@endif</p>

    <section class="app-panel p-5 sm:p-8">
        @if ($appointment->descripcion_cliente)
            <p class="mb-4 break-words text-slate-600">Nos dijiste: {{ $appointment->descripcion_cliente }}</p>
        @endif

        @if ($lineas->isEmpty())
            <p>El taller todavía no ha preparado el presupuesto. Lo verás aquí en cuanto revisen tu bicicleta.</p>
        @else
            <ul class="m-0 list-none divide-y divide-slate-200 border-y border-slate-200 p-0">
                @foreach ($lineas as $linea)
                    <li class="flex items-start justify-between gap-4 py-3">
                        <div class="min-w-0 break-words">
                            <p class="mb-0 font-semibold">{{ $linea->nombre }}</p>
                            @if (filled($linea->texto) && $linea->texto !== $linea->nombre)
                                <p class="mb-0 whitespace-pre-line text-sm text-slate-600">{{ $linea->texto }}</p>
                            @endif
                            @if ($linea->rebaja > 0)
                                <p class="mb-0 text-sm text-green-700">Descuento de {{ $euros($linea->rebaja) }} ya aplicado</p>
                            @endif
                        </div>
                        <p class="mb-0 shrink-0 font-semibold tabular-nums">{{ $euros($linea->importe) }}</p>
                    </li>
                @endforeach
            </ul>
            <p class="mt-4 flex items-baseline justify-between gap-4 text-xl font-bold">
                <span>Total <span class="text-sm font-normal text-slate-600">IVA incluido</span></span>
                <span class="tabular-nums">{{ $euros($lineas->sum('importe')) }}</span>
            </p>
            <p><a href="{{ route('cliente.descargarPresupuestoPDF', $appointment->id) }}" class="font-semibold text-sky-700 underline">Descargar en PDF</a></p>

            @if ($porResponder)
                <p class="mt-5 text-slate-600">Si lo aceptas, tu bicicleta entra en la cola de reparación. Si lo rechazas, la cita queda cancelada.</p>
                <div class="mt-3 flex flex-col gap-3 sm:flex-row">
                    <form method="POST" action="{{ route('cliente.aprobarPresupuesto', $appointment->id) }}" class="sm:flex-1">
                        @csrf
                        <button type="submit" class="app-btn app-btn-success w-full">Aceptar presupuesto</button>
                    </form>
                    <form method="POST" action="{{ route('cliente.denegarPresupuesto', $appointment->id) }}" class="sm:flex-1" onsubmit="return confirm('¿Seguro que quieres rechazar el presupuesto? La cita quedará cancelada.')">
                        @csrf
                        <button type="submit" class="app-btn w-full border border-red-300 bg-white text-red-700 hover:bg-red-50">Rechazar</button>
                    </form>
                </div>
            @else
                <p class="mt-5 mb-0"><span class="app-status">{{ $appointment->estadoParaCliente() }}</span></p>
            @endif
        @endif
    </section>

    <a href="{{ route('cliente.perfil') }}" class="app-act mt-4">Volver a mis bicicletas</a>
</div>
@endsection
