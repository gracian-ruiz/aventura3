@extends('layouts.app-cliente')

@section('content')
<div class="mx-auto max-w-3xl">
    <h1 class="app-title">Pedir cita</h1>
    <p class="mb-4 text-slate-600">{{ trim($bike->marca . ' ' . $bike->nombre) }}</p>

    <form method="POST" action="{{ route('cliente.guardarCita') }}" class="app-panel p-5 sm:p-8">
        @csrf
        <input type="hidden" name="bike_id" value="{{ $bike->id }}">

        <p class="mb-4 text-slate-700">Trae la bicicleta al taller el día que elijas. La revisamos y te enviamos el presupuesto antes de reparar nada.</p>

        <div class="mb-4">
            <label for="fecha" class="mb-1 block font-semibold">Día</label>
            <select name="fecha" id="fecha" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-base" required>
                <option value="">Elige un día</option>
                @foreach ($fechasDisponibles as $fecha)
                    <option value="{{ $fecha }}" @selected(old('fecha') === $fecha)>{{ ucfirst(\Carbon\Carbon::parse($fecha)->locale('es')->translatedFormat('l j \d\e F')) }}</option>
                @endforeach
            </select>
        </div>

        <div class="mb-5">
            <label for="descripcion_problema" class="mb-1 block font-semibold">¿Qué le pasa a la bici?</label>
            <textarea name="descripcion_problema" id="descripcion_problema" rows="4" maxlength="1000" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-base" placeholder="Ej.: el freno trasero roza y salta la cadena" required>{{ old('descripcion_problema') }}</textarea>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3">
            <a href="{{ route('cliente.perfil') }}" class="app-act">Cancelar</a>
            <button type="submit" class="app-btn app-btn-success">Pedir cita</button>
        </div>
    </form>
</div>
@endsection
