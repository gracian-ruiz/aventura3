{{-- Fechas y material libre para elegir. Recibe $inicio y $fin (fechas de partida).
     Necesita también partials/total, que va al final del formulario y lo pone en marcha. --}}
@php
    $campo = 'w-full rounded-lg border border-slate-300 px-3 py-2 text-base';
    $etiqueta = 'mb-1 block text-sm font-medium text-slate-600';
@endphp
<section class="app-panel p-4 sm:p-6">
    <h2 class="mb-3 text-lg font-semibold">Fechas</h2>
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
        <div>
            <label for="fecha_inicio" class="{{ $etiqueta }}">Desde</label>
            <input type="date" name="fecha_inicio" id="fecha_inicio" value="{{ $inicio }}" class="{{ $campo }}" required>
        </div>
        <div>
            <label for="fecha_fin" class="{{ $etiqueta }}">Hasta (incluido)</label>
            <input type="date" name="fecha_fin" id="fecha_fin" value="{{ $fin }}" min="{{ $inicio }}" class="{{ $campo }}" required>
        </div>
    </div>
</section>

<section class="app-panel p-4 sm:p-6">
    <h2 class="mb-3 text-lg font-semibold">Material libre en esas fechas</h2>
    <label for="mat-buscar" class="{{ $etiqueta }}">Busca por modelo o talla, o filtra por tipo</label>
    <input type="search" id="mat-buscar" class="{{ $campo }}" placeholder="Ej.: scott, talla M…" autocomplete="off">
    <div id="mat-tipos" class="mt-3 flex flex-wrap gap-2"></div>
    <p id="mat-estado" class="mt-4 text-slate-600" role="status"></p>
    <div id="mat-lista" class="mt-4 space-y-3"></div>
</section>
