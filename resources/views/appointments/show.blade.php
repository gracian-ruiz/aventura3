@extends('layouts.app')

@section('content')
    @include('appointments.partials.detalle', ['zona' => 'appointments'])
@endsection
