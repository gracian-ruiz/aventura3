@extends('layouts.app2')

@section('content')
<h1 class="app-title mb-4">Nuevo usuario de alquiler</h1>

<form action="{{ route('usuarios_alquiler.store') }}" method="POST" class="app-panel p-4 sm:p-6">
    @csrf
    @include('alquiler.usuarios_alquiler.partials.campos', ['cliente' => null])
    <div class="mt-6 flex items-center justify-between gap-3">
        <a href="{{ route('usuarios_alquiler.index') }}" class="app-act">Cancelar</a>
        <button type="submit" class="app-btn app-btn-success">Guardar y elegir material</button>
    </div>
</form>
@endsection
