@extends('layouts.app2')

@section('content')
<h1 class="app-title mb-4">Nuevo material</h1>

<form action="{{ route('material.store') }}" method="POST" class="app-panel p-4 sm:p-6">
    @csrf
    @include('alquiler.material.partials.campos', ['material' => null])
    <div class="mt-6 flex items-center justify-between gap-3">
        <a href="{{ route('material.index') }}" class="app-act">Cancelar</a>
        <button type="submit" class="app-btn app-btn-success">Guardar material</button>
    </div>
</form>
@endsection
