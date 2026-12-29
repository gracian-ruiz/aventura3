@extends('layouts.publico')

@section('titulo', 'Presupuesto de tu bicicleta')

@php($euros = fn ($valor) => number_format($valor, 2, ',', '.') . ' €')

@section('content')
    <h1 class="app-title">Presupuesto de tu bicicleta</h1>

    @if ($lineas->isEmpty())
        <p class="mt-2 text-slate-700">Hola, {{ $presupuesto->bike->user->name }}. Todavía estamos preparando el presupuesto de tu <strong>{{ trim($presupuesto->bike->marca . ' ' . $presupuesto->bike->nombre) }}</strong>. Vuelve a abrir este enlace cuando te avisemos.</p>
        <p class="mt-4 text-slate-600">Si tienes prisa, llámanos al @include('partials.telefono').</p>
    @else
        <p class="mt-2 text-slate-700">Hola, {{ $presupuesto->bike->user->name }}. Esto es lo que le haremos a tu <strong>{{ trim($presupuesto->bike->marca . ' ' . $presupuesto->bike->nombre) }}</strong> si lo aceptas:</p>

        <ul class="mt-4 divide-y divide-slate-200 border-y border-slate-200">
            @foreach ($lineas as $linea)
                <li class="flex items-start justify-between gap-4 py-3">
                    <div class="min-w-0 break-words">
                        <p class="font-semibold">{{ $linea->nombre }}</p>
                        @if (filled($linea->texto) && $linea->texto !== $linea->nombre)
                            <p class="whitespace-pre-line text-sm text-slate-600">{{ $linea->texto }}</p>
                        @endif
                        @if ($linea->rebaja > 0)
                            <p class="text-sm text-green-700">Descuento de {{ $euros($linea->rebaja) }} ya aplicado</p>
                        @endif
                    </div>
                    <p class="shrink-0 font-semibold tabular-nums">{{ $euros($linea->importe) }}</p>
                </li>
            @endforeach
        </ul>

        <p class="mt-4 flex items-baseline justify-between gap-4 text-xl font-bold">
            <span>Total <span class="text-sm font-normal text-slate-600">IVA incluido</span></span>
            <span class="tabular-nums">{{ $euros($lineas->sum('importe')) }}</span>
        </p>

        <form action="{{ route('presupuesto.procesar', ['presupuestoId' => $presupuesto->id, 'token' => $presupuesto->token_presupuesto]) }}" method="POST" class="mt-6">
            <button type="submit" name="accion" value="aprobado" class="app-btn app-btn-success min-h-[52px] w-full text-lg">Aceptar presupuesto</button>
            <button type="submit" name="accion" value="denegado" onclick="return confirm('¿Seguro que quieres rechazar el presupuesto?')" class="app-btn mt-3 w-full border border-red-300 bg-white text-red-700 hover:bg-red-50">Rechazar</button>
        </form>

        <p class="mt-5 text-slate-600">
            <a href="{{ route('presupuestos.pdf.publico', ['presupuestoId' => $presupuesto->id, 'token' => $presupuesto->token_presupuesto]) }}" class="font-semibold text-sky-700 underline">Ver el presupuesto en PDF</a>.
            Si tienes dudas, llámanos al @include('partials.telefono').
        </p>
    @endif
@endsection
