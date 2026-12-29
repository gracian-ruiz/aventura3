{{-- Datos de un componente, comunes a crear y editar. Recibe $component (null al crear). --}}
@php
    $campo = 'w-full rounded-lg border border-slate-300 px-3 py-2 text-base';
    $etiqueta = 'mb-1 block font-medium text-slate-700';
@endphp
<div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
    <div class="sm:col-span-2 lg:col-span-3">
        <label for="nombre" class="{{ $etiqueta }}">Nombre</label>
        <input type="text" name="nombre" id="nombre" class="{{ $campo }}" value="{{ old('nombre', $component?->nombre) }}" maxlength="255" required>
    </div>
    <div>
        <label for="precio" class="{{ $etiqueta }}">Precio (€)</label>
        <input type="number" name="precio" id="precio" class="{{ $campo }}" value="{{ old('precio', $component ? (float) $component->precio : '') }}" min="0" max="99999" step="0.01" inputmode="decimal" placeholder="Ej.: 12,50" required>
    </div>
    <div>
        <label for="hora_taller" class="{{ $etiqueta }}">Minutos de taller</label>
        <input type="number" name="hora_taller" id="hora_taller" class="{{ $campo }}" value="{{ old('hora_taller', $component?->hora_taller) }}" min="0" max="9999" step="1" inputmode="numeric" placeholder="Ej.: 30" required>
    </div>
    <div>
        <label for="orden" class="{{ $etiqueta }}">Orden</label>
        <input type="number" name="orden" id="orden" class="{{ $campo }}" value="{{ old('orden', $component?->orden) }}" min="0" max="9999" step="1" inputmode="numeric" aria-describedby="orden-ayuda" placeholder="Ej.: 1">
        <p id="orden-ayuda" class="mt-1 text-sm text-slate-600">Del 1 en adelante sale entre los habituales al hacer un presupuesto. Con 0 solo sale al buscarlo.</p>
    </div>
    <div>
        <label for="fecha_revision" class="{{ $etiqueta }}">Revisar cada (días)</label>
        <input type="number" name="fecha_revision" id="fecha_revision" class="{{ $campo }}" value="{{ old('fecha_revision', $component?->fecha_revision) }}" min="1" max="9999" step="1" inputmode="numeric" placeholder="Ej.: 365" required>
    </div>
    <div>
        <label for="fecha_preaviso" class="{{ $etiqueta }}">Avisar antes de la revisión (días)</label>
        <input type="number" name="fecha_preaviso" id="fecha_preaviso" class="{{ $campo }}" value="{{ old('fecha_preaviso', $component?->fecha_preaviso) }}" min="0" max="9999" step="1" inputmode="numeric" placeholder="Ej.: 30">
    </div>
    <div class="flex items-end pb-2">
        <label class="inline-flex items-center gap-2">
            <input type="hidden" name="enviar_mensaje" value="0">
            <input type="checkbox" name="enviar_mensaje" id="enviar_mensaje" value="1" class="rounded border-slate-300" @checked(old('enviar_mensaje', $component?->enviar_mensaje))>
            Enviar mensaje
        </label>
    </div>
    <div class="sm:col-span-2 lg:col-span-3">
        <label for="descripcion" class="{{ $etiqueta }}">Descripción (opcional)</label>
        <textarea name="descripcion" id="descripcion" class="{{ $campo }}" rows="3" maxlength="255">{{ old('descripcion', $component?->descripcion) }}</textarea>
    </div>
</div>
