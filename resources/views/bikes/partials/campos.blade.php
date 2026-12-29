{{-- Datos de una bici, comunes a todos sus formularios. Recibe $bike (null al crear). --}}
@php
    $campo = 'w-full rounded-lg border border-slate-300 px-3 py-2 text-base';
    $etiqueta = 'mb-1 block font-medium text-slate-700';
@endphp
<div>
    <label for="marca" class="{{ $etiqueta }}">Marca</label>
    <input type="text" name="marca" id="marca" class="{{ $campo }}" value="{{ old('marca', $bike?->marca) }}" maxlength="255" placeholder="Ej.: Orbea" required>
</div>
<div>
    <label for="nombre" class="{{ $etiqueta }}">Modelo</label>
    <input type="text" name="nombre" id="nombre" class="{{ $campo }}" value="{{ old('nombre', $bike?->nombre) }}" maxlength="255" placeholder="Ej.: Alma M30" required>
</div>
<div>
    <label for="anio_modelo" class="{{ $etiqueta }}">Año del modelo</label>
    <input type="number" name="anio_modelo" id="anio_modelo" class="{{ $campo }}" value="{{ old('anio_modelo', $bike?->anio_modelo) }}" min="1901" max="{{ date('Y') + 1 }}" inputmode="numeric" placeholder="Ej.: {{ date('Y') }}" required>
</div>
<div>
    <label for="color" class="{{ $etiqueta }}">Color (opcional)</label>
    <input type="text" name="color" id="color" class="{{ $campo }}" value="{{ old('color', $bike?->color) }}" maxlength="100" placeholder="Ej.: rojo">
</div>
<div>
    <label for="kilometros" class="{{ $etiqueta }}">Kilómetros (opcional)</label>
    <input type="number" name="kilometros" id="kilometros" class="{{ $campo }}" value="{{ old('kilometros', $bike?->kilometros) }}" min="0" max="999999" step="1" inputmode="numeric" placeholder="Ej.: 5000">
</div>
