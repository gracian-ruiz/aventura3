@extends('layouts.app')

@section('content')
<div class="w-full">
    @php
        $indexContext = request()->only(['page', 'search', 'filtro']);
        $returnUrl = url()->full();
    @endphp

    @include('appointments.partials.cabecera', ['zona' => 'mecanico'])
    @includeWhen($sinAvisar->isNotEmpty(), 'appointments.partials.sin-avisar')
    @include('appointments.partials.tabla', ['zona' => 'mecanico'])

    <!-- Paginación -->
    <div class="mt-6">
        {{ $appointments->appends(request()->query())->links() }}
    </div>
</div>
@endsection
