@extends('layouts.app')

@section('content')
    @include('appointments.partials.reparacion', ['zona' => 'appointments'])
@endsection
