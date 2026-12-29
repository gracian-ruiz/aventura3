@extends('layouts.publico')

@section('titulo', 'Presupuesto rechazado')

@section('content')
    <h1 class="app-title">{{ $yaRespondido ? 'Este presupuesto está rechazado' : 'Presupuesto rechazado' }}</h1>
    <p class="mt-2 text-slate-700">No haremos la reparación de tu <strong>{{ trim($presupuesto->bike->marca . ' ' . $presupuesto->bike->nombre) }}</strong>.</p>
    <p class="mt-4 text-slate-600">Si cambias de opinión o quieres otro presupuesto, llámanos al @include('partials.telefono').</p>
@endsection
