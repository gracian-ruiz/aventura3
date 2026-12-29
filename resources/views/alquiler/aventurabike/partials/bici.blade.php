{{-- Una bici de la reserva. Recibe $i (posición en el formulario), $bici (lo ya elegido) y $t (textos). --}}
@php
    $nombre = fn ($dato) => "bicicletas[$i][$dato]";
    $id = fn ($dato) => "bici-$i-$dato";
    $valor = fn ($dato) => (string) ($bici[$dato] ?? '');
    $campo = 'w-full rounded-md border border-slate-300 bg-white px-3 py-2';
    $etiqueta = 'mb-1 block text-slate-700';
@endphp
<fieldset class="bici rounded-md border border-blue-200 bg-blue-50 p-4">
    <div class="mb-3 flex items-center justify-between gap-3">
        <span class="font-semibold text-slate-800">{{ $t('bicycle') }} <span class="bici-numero"></span></span>
        <button type="button" class="bici-quitar hidden rounded-md px-3 py-1 font-semibold text-red-700 hover:bg-red-50">{{ $t('remove') }}</button>
    </div>
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
        <div>
            <label for="{{ $id('talla') }}" class="{{ $etiqueta }}">{{ $t('size') }}</label>
            <select name="{{ $nombre('talla') }}" id="{{ $id('talla') }}" data-campo="talla" class="{{ $campo }}" required>
                <option value="">{{ $t('select_size') }}</option>
                @foreach (['XSS' => 'Niño / Child', 'XS' => 'XS (145–160 cm)', 'S' => 'S (160–170 cm)', 'M' => 'M (165–175 cm)', 'L' => 'L (175–185 cm)', 'XL' => 'XL (185–195 cm)', 'XXL' => 'XXL (195+ cm)'] as $talla => $texto)
                    <option value="{{ $talla }}" @selected($valor('talla') === $talla)>{{ $texto }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="{{ $id('tipo') }}" class="{{ $etiqueta }}">{{ $t('type') }}</label>
            <select name="{{ $nombre('tipo') }}" id="{{ $id('tipo') }}" data-campo="tipo" class="{{ $campo }}" required>
                <option value="">{{ $t('select_type') }}</option>
                @foreach (['mtb26' => 'MTB 26', 'mtb29' => 'MTB 29', 'mtb29doble' => 'MTB 29 Doble', 'electricapaseo' => 'Eléctrica Paseo', 'electricadoble' => 'Eléctrica Doble', 'electricarigida' => 'Eléctrica Rígida', 'carretera' => 'Carretera / Road', 'paseo' => 'Paseo / City', 'ninos' => 'Niños / Kids'] as $tipo => $texto)
                    <option value="{{ $tipo }}" @selected($valor('tipo') === $tipo)>{{ $texto }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="{{ $id('cantidad') }}" class="{{ $etiqueta }}">{{ $t('quantity') }}</label>
            <select name="{{ $nombre('cantidad') }}" id="{{ $id('cantidad') }}" data-campo="cantidad" class="{{ $campo }}" required>
                <option value="">{{ $t('select_quantity') }}</option>
                @for ($n = 1; $n <= 6; $n++)
                    <option value="{{ $n }}" @selected($valor('cantidad') === (string) $n)>{{ $n }}</option>
                @endfor
            </select>
        </div>
    </div>
    <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
        <div>
            <label for="{{ $id('fecha_inicio') }}" class="{{ $etiqueta }}">{{ $t('start_date') }}</label>
            <input type="date" name="{{ $nombre('fecha_inicio') }}" id="{{ $id('fecha_inicio') }}" data-campo="fecha_inicio" value="{{ $valor('fecha_inicio') }}" min="{{ today()->toDateString() }}" class="{{ $campo }}" required>
        </div>
        <div>
            <label for="{{ $id('fecha_fin') }}" class="{{ $etiqueta }}">{{ $t('end_date') }}</label>
            <input type="date" name="{{ $nombre('fecha_fin') }}" id="{{ $id('fecha_fin') }}" data-campo="fecha_fin" value="{{ $valor('fecha_fin') }}" min="{{ $valor('fecha_inicio') ?: today()->toDateString() }}" class="{{ $campo }}" required>
        </div>
    </div>
    <p class="bici-aviso mt-3 hidden font-semibold" role="status"></p>
</fieldset>
