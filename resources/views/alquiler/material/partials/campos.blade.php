{{-- Datos del material de alquiler, comunes a crear y editar. Recibe $material (null al crear). --}}
@php
    $campo = 'w-full rounded-lg border border-slate-300 px-3 py-2 text-base read-only:bg-slate-100';
    $etiqueta = 'mb-1 block font-medium text-slate-700';
    $tipos = \App\Models\Material::TIPOS;
    if ($material && ! isset($tipos[$material->tipo])) {
        $tipos[$material->tipo] = $material->tipo_texto; // tipos antiguos que ya no se ofrecen
    }
    $tallas = ['XS', 'S', 'M', 'L', 'XL', 'XXL', 'XSS'];
    // Al editar, los precios solo los cambia un administrador
    $soloVer = $material && ! Auth::user()->isAdmin();
@endphp
<div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
    <div class="sm:col-span-2">
        <label for="nombre" class="{{ $etiqueta }}">Modelo</label>
        <input type="text" name="nombre" id="nombre" value="{{ old('nombre', $material?->nombre) }}" maxlength="255" class="{{ $campo }}" required>
    </div>
    <div>
        <label for="tipo" class="{{ $etiqueta }}">Tipo</label>
        <select name="tipo" id="tipo" class="{{ $campo }}" required>
            <option value="">Elige un tipo</option>
            @foreach ($tipos as $tipo => $texto)
                <option value="{{ $tipo }}" @selected(old('tipo', $material?->tipo) === $tipo)>{{ $texto }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label for="talla" class="{{ $etiqueta }}">Talla</label>
        <input type="text" name="talla" id="talla" value="{{ old('talla', $material?->talla) }}" maxlength="20" list="tallas" autocomplete="off" class="{{ $campo }}" placeholder="Ej.: M" aria-describedby="talla-ayuda">
        <datalist id="tallas">@foreach ($tallas as $talla)<option value="{{ $talla }}">@endforeach</datalist>
        <p id="talla-ayuda" class="mt-1 text-sm text-slate-600">La web solo encuentra las bicis con talla XS, S, M, L, XL o XXL, y XSS si es de niño.</p>
    </div>
    <div>
        <label for="estado" class="{{ $etiqueta }}">Estado</label>
        <select name="estado" id="estado" class="{{ $campo }}" aria-describedby="estado-ayuda">
            @foreach (\App\Models\Material::ESTADOS as $estado => $texto)
                <option value="{{ $estado }}" @selected(old('estado', $material?->estado ?? 'disponible') === $estado)>{{ $texto }}</option>
            @endforeach
        </select>
        <p id="estado-ayuda" class="mt-1 text-sm text-slate-600">En mantenimiento no se puede alquilar.</p>
    </div>
    <div>
        <label for="precio_dia" class="{{ $etiqueta }}">Precio por día (€)</label>
        <input type="number" name="precio_dia" id="precio_dia" value="{{ old('precio_dia', $material?->precio_dia) }}" min="0" max="99999" step="0.01" inputmode="decimal" class="{{ $campo }}" @readonly($soloVer) required>
    </div>
    <div>
        <label for="reserva_precio" class="{{ $etiqueta }}">Reserva por día (€)</label>
        <input type="number" name="reserva_precio" id="reserva_precio" value="{{ old('reserva_precio', $material?->reserva_precio ?? 0) }}" min="0" max="99999" step="0.01" inputmode="decimal" class="{{ $campo }}" @readonly($soloVer)>
    </div>
    <div>
        <label for="amortizacion" class="{{ $etiqueta }}">Amortización (€)</label>
        <input type="number" name="amortizacion" id="amortizacion" value="{{ old('amortizacion', $material?->amortizacion ?? 0) }}" min="0" step="0.01" inputmode="decimal" class="{{ $campo }}" @readonly($soloVer) aria-describedby="amortizacion-ayuda">
        <p id="amortizacion-ayuda" class="mt-1 text-sm text-slate-600">Lo que lleva ganado. Sube solo con cada devolución.</p>
    </div>
    <div class="sm:col-span-2 lg:col-span-4">
        <label for="descripcion" class="{{ $etiqueta }}">Descripción (opcional)</label>
        <textarea name="descripcion" id="descripcion" rows="3" maxlength="5000" class="{{ $campo }}">{{ old('descripcion', $material?->descripcion) }}</textarea>
    </div>
</div>
