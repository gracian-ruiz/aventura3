{{-- Datos de un cliente de alquiler, comunes a crear y editar. Recibe $cliente (null al crear). --}}
@php
    $campo = 'w-full rounded-lg border border-slate-300 px-3 py-2 text-base';
    $etiqueta = 'mb-1 block font-medium text-slate-700';
@endphp
<div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
    <div>
        <label for="nombre" class="{{ $etiqueta }}">Nombre y apellidos</label>
        <input type="text" name="nombre" id="nombre" value="{{ old('nombre', $cliente?->nombre) }}" maxlength="255" autocomplete="off" class="{{ $campo }}" required>
    </div>
    <div>
        <label for="telefono" class="{{ $etiqueta }}">Teléfono</label>
        <input type="tel" name="telefono" id="telefono" value="{{ old('telefono', $cliente?->telefono) }}" maxlength="30" autocomplete="off" class="{{ $campo }}" placeholder="Ej.: 612345678" required>
    </div>
    <div>
        <label for="dni" class="{{ $etiqueta }}">DNI</label>
        <input type="text" name="dni" id="dni" value="{{ old('dni', $cliente?->dni) }}" maxlength="30" autocomplete="off" class="{{ $campo }}" placeholder="Ej.: 12345678Z" aria-describedby="dni-ayuda">
        <p id="dni-ayuda" class="mt-1 text-sm text-slate-600">Si no lo tienes a mano, déjalo vacío y complétalo después.</p>
    </div>
    <div>
        <label for="email" class="{{ $etiqueta }}">Correo electrónico (opcional)</label>
        <input type="email" name="email" id="email" value="{{ old('email', $cliente?->email) }}" maxlength="255" autocomplete="off" class="{{ $campo }}">
    </div>
    <div class="sm:col-span-2">
        <label for="direccion" class="{{ $etiqueta }}">Dirección (opcional)</label>
        <input type="text" name="direccion" id="direccion" value="{{ old('direccion', $cliente?->direccion) }}" maxlength="255" autocomplete="off" class="{{ $campo }}">
    </div>
</div>
