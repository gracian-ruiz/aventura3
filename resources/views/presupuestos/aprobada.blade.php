@extends('layouts.publico')

@section('titulo', 'Presupuesto aceptado')

@section('content')
    <h1 class="app-title text-green-700">{{ $yaRespondido ? 'Este presupuesto ya está aceptado' : 'Presupuesto aceptado' }}</h1>
    <p class="mt-2 text-slate-700">
        @if ($presupuesto->estado === 'completada')
            La reparación de tu <strong>{{ trim($presupuesto->bike->marca . ' ' . $presupuesto->bike->nombre) }}</strong> ya está terminada.
        @elseif ($presupuesto->estado === 'pendiente')
            Tu <strong>{{ trim($presupuesto->bike->marca . ' ' . $presupuesto->bike->nombre) }}</strong> ya está en la cola del taller. Te avisaremos cuando esté lista: no tienes que hacer nada más.
        @else
            Ya estamos reparando tu <strong>{{ trim($presupuesto->bike->marca . ' ' . $presupuesto->bike->nombre) }}</strong>. Te avisaremos cuando esté lista.
        @endif
    </p>
    <p class="mt-4 text-slate-600">Si necesitas algo, llámanos al @include('partials.telefono').</p>
@endsection
