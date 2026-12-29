@extends('layouts.app2')

@section('content')
    @include('alquiler.alquileres.partials.tabla', [
        'titulo' => 'Alquileres activos',
        'ruta' => 'alquileres.index',
        'vacio' => 'No hay ningún alquiler ni reserva en marcha.',
    ])
@endsection
