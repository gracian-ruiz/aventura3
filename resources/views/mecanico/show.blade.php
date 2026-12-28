@extends('layouts.app')

@section('content')
    @include('appointments.partials.detalle', ['zona' => 'mecanico'])
@endsection
