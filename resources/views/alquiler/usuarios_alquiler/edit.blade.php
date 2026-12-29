@extends('layouts.app2')

@section('content')
<h1 class="app-title mb-4">Editar usuario de alquiler</h1>

<form action="{{ route('usuarios_alquiler.update', $usuario_alquiler) }}" method="POST" class="app-panel p-4 sm:p-6">
    @csrf
    @method('PUT')
    @include('alquiler.usuarios_alquiler.partials.campos', ['cliente' => $usuario_alquiler])
    <div class="mt-6 flex items-center justify-between gap-3">
        <a href="{{ route('usuarios_alquiler.index') }}" class="app-act">Cancelar</a>
        <button type="submit" class="app-btn app-btn-success">Guardar cambios</button>
    </div>
</form>
@endsection
