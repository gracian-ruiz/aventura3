@extends('layouts.publico')

@section('titulo', 'Enlace no válido')

@section('content')
    <h1 class="app-title text-red-700">No podemos abrir el presupuesto</h1>
    <p class="mt-2 text-slate-700">{{ $mensaje }}</p>
    <p class="mt-4 text-slate-600">Comprueba que has abierto el enlace completo o llámanos al @include('partials.telefono') y te lo volvemos a enviar.</p>
@endsection
