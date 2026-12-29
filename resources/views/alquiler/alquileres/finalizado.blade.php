@extends('layouts.app2')

@section('content')
    @include('alquiler.alquileres.partials.tabla', [
        'titulo' => 'Alquileres finalizados',
        'ruta' => 'alquileres.finalizado',
        'vacio' => 'Todavía no hay alquileres finalizados.',
    ])
@endsection
