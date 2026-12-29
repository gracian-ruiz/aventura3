@extends('layouts.app')

@section('content')
<div class="w-full">
    @php
        $indexContext = request()->only(['page', 'search', 'filtro']);
        $returnUrl = url()->full();
    @endphp

    @include('appointments.partials.cabecera', ['zona' => 'appointments'])
    @includeWhen($sinAvisar->isNotEmpty(), 'appointments.partials.sin-avisar')
    @include('appointments.partials.tabla', ['zona' => 'appointments'])

    <!-- 🔹 Paginación -->
    <div class="mt-6 text-center">
        {{ $appointments->appends(request()->query())->links() }}
    </div>
</div>
@endsection
