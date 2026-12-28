{{-- Formulario común para crear y editar presupuestos y para editar órdenes ($esOrden).
     Recibe: $editando, $accion, $cliente, $bikes, $components, $talleristas, $valores,
     $lineasGuardadas, $nombres (nombres de campo que espera cada ruta) y $mensajeCliente.
     Opcional: $esOrden y $retorno (campos ocultos para volver al listado). --}}
@php
    $esOrden = $esOrden ?? false;
    $elDocumento = $esOrden ? 'la orden' : 'el presupuesto';
    $retorno = $retorno ?? collect(['page', 'search', 'origen', 'prioridad'])->mapWithKeys(fn ($filtro) => ["return_$filtro" => request()->query($filtro)])->all();
    $catalogo = $components
        ->sortBy([fn ($a, $b) => ((int) $a->orden ?: PHP_INT_MAX) <=> ((int) $b->orden ?: PHP_INT_MAX), fn ($a, $b) => strcasecmp($a->nombre, $b->nombre)])
        ->values();
    $hayOld = session()->hasOldInput();
    $bikeElegida = old('bike_id', $valores['bike_id'] ?? ($bikes->count() === 1 ? $bikes->first()->id : null));
    $mecanicosElegidos = array_map('strval', (array) ($hayOld ? old('asignacion_taller', []) : $valores['mecanicos']));
    $prioridadElegida = old('prioridad', $valores['prioridad'] ?: 'normal');

    // Si la validación falla, se recupera lo que se había escrito en lugar de lo guardado
    $lineas = $hayOld
        ? collect(old('componentes', []))->map(fn ($id, $i) => [
            'id' => (string) $id,
            'minutos' => old("horas_trabajo.$i"),
            'mano' => old("{$nombres['mano']}.$i"),
            'material' => old("{$nombres['material']}.$i"),
            'descuento' => old("{$nombres['descuento']}.$i"),
            'texto' => old("textos.$i"),
        ])->values()
        : collect($lineasGuardadas);

    $campo = 'w-full rounded-lg border border-slate-300 px-3 py-2 text-base';
    $etiqueta = 'block text-sm font-medium text-slate-600 mb-1';
@endphp

<form id="budget-form" action="{{ $accion }}" method="POST">
    @csrf
    @if ($editando)
        @method('PUT')
        @foreach ($retorno as $nombre => $valor)
            <input type="hidden" name="{{ $nombre }}" value="{{ $valor }}">
        @endforeach
    @endif

    <div class="mb-5">
        <h1 class="app-title">{{ $esOrden ? 'Editar orden' : ($editando ? 'Editar presupuesto' : 'Nuevo presupuesto') }}</h1>
        <p class="text-slate-600">
            {{ $cliente['nombre'] }}@if ($cliente['telefono']) · {{ $cliente['telefono'] }}@endif
        </p>
    </div>

    @if ($errors->any() || session('error'))
        <div class="mb-5 rounded-lg border border-red-300 bg-red-50 p-4 text-red-800" role="alert">
            <p class="font-semibold">No se ha podido guardar {{ $elDocumento }}</p>
            <ul class="mt-1 list-disc pl-5">
                @if (session('error'))<li>{{ session('error') }}</li>@endif
                @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
            </ul>
        </div>
    @endif

    @if (filled($mensajeCliente))
        <div class="mb-5 rounded-lg border border-amber-300 bg-amber-50 p-4 text-amber-900">
            <p class="font-semibold">Lo que nos ha contado el cliente</p>
            <p class="mt-1 whitespace-pre-line break-words">{{ $mensajeCliente }}</p>
        </div>
    @endif

    <div class="grid grid-cols-1 items-start gap-5 lg:grid-cols-3">
        <div class="space-y-5 lg:col-span-2 min-w-0">

            {{-- Bicicleta --}}
            <fieldset class="app-panel p-4 sm:p-6" id="bike-section">
                <h2 class="mb-3 text-lg font-semibold">Bicicleta</h2>
                @if ($bikes->isEmpty())
                    <p class="text-slate-600">Este cliente todavía no tiene bicicletas. Añade una para poder guardar {{ $elDocumento }}.</p>
                    @if ($cliente['id'])
                        <a href="{{ route('users.bikes', $cliente['id']) }}" class="app-btn app-btn-primary mt-3">Añadir bicicleta</a>
                    @endif
                @else
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-3">
                        @foreach ($bikes as $bike)
                            <label class="relative cursor-pointer">
                                <input type="radio" name="bike_id" value="{{ $bike->id }}" class="peer absolute right-4 top-4" @checked((string) $bikeElegida === (string) $bike->id)>
                                <span class="block h-full rounded-lg border border-slate-300 p-4 pr-10 hover:border-sky-400 peer-checked:border-sky-600 peer-checked:bg-sky-50 peer-checked:ring-1 peer-checked:ring-sky-600">
                                    <span class="block font-semibold break-words">{{ trim($bike->marca . ' ' . $bike->nombre) }}</span>
                                    <span class="block text-sm text-slate-600">
                                        {{ collect([$bike->color, $bike->anio_modelo, filled($bike->kilometros) ? $bike->kilometros . ' km' : null])->filter()->implode(' · ') }}
                                    </span>
                                </span>
                            </label>
                        @endforeach
                    </div>
                    <p id="bike-error" class="mt-2 hidden text-sm font-medium text-red-700" role="alert">Elige una bicicleta para continuar.</p>
                @endif
            </fieldset>

            {{-- Trabajos --}}
            <section class="app-panel p-4 sm:p-6">
                <h2 class="mb-3 text-lg font-semibold">Trabajos y material</h2>
                <label for="component-search" class="{{ $etiqueta }}">Busca o pulsa un trabajo para añadirlo</label>
                <input type="search" id="component-search" class="{{ $campo }}" placeholder="Ej.: cámara, horquilla, frenos…" autocomplete="off">

                <div id="component-options" class="mt-3 flex flex-wrap gap-2">
                    @foreach ($catalogo as $component)
                        <button type="button" data-id="{{ $component->id }}" data-nombre="{{ $component->nombre }}"
                            data-horas="{{ (int) $component->hora_taller }}" data-precio="{{ (float) $component->precio }}"
                            data-rapido="{{ $component->orden > 0 ? 1 : 0 }}" aria-pressed="false"
                            class="component-option {{ $component->orden > 0 ? '' : 'hidden' }} rounded-lg border border-slate-300 bg-white px-3 py-2 text-left text-sm font-medium text-slate-700 hover:border-sky-500 hover:bg-sky-50 aria-pressed:border-green-600 aria-pressed:bg-green-50 aria-pressed:text-green-800">
                            {{ $component->nombre }}
                        </button>
                    @endforeach
                </div>
                <p id="no-results" class="mt-3 hidden text-slate-600">No hay ningún trabajo con ese nombre.</p>
                <button type="button" id="toggle-all" class="mt-3 text-sm font-semibold text-sky-700 hover:underline">Ver todos ({{ $catalogo->count() }})</button>

                <div class="mt-5 border-t border-slate-200 pt-5">
                    <h3 class="mb-3 font-semibold">Añadidos {{ $esOrden ? 'a la orden' : 'al presupuesto' }}</h3>
                    <p id="lines-error" class="mb-3 hidden text-sm font-medium text-red-700" role="alert">La orden necesita al menos un trabajo.</p>
                    <p id="empty-lines" class="rounded-lg bg-slate-50 p-5 text-center text-slate-600">Todavía no has añadido ningún trabajo.</p>
                    <div id="component-list" class="space-y-3"></div>
                </div>
            </section>
        </div>

        {{-- Planificación --}}
        <section class="app-panel space-y-5 p-4 sm:p-6">
            <h2 class="text-lg font-semibold">Planificación</h2>

            <fieldset>
                <legend class="{{ $etiqueta }}">Prioridad</legend>
                <div class="grid grid-cols-3 gap-2">
                    @foreach (['normal' => 'Normal', 'urgente' => 'Urgente', 'premium' => 'Premium'] as $valor => $texto)
                        @php
                            $color = [
                                'normal' => 'peer-checked:border-blue-600 peer-checked:bg-blue-600 peer-checked:text-white',
                                'urgente' => 'peer-checked:border-red-600 peer-checked:bg-red-600 peer-checked:text-white',
                                'premium' => 'peer-checked:border-yellow-500 peer-checked:bg-yellow-300 peer-checked:text-slate-900',
                            ][$valor];
                        @endphp
                        <label class="cursor-pointer">
                            <input type="radio" name="prioridad" value="{{ $valor }}" class="peer sr-only" @checked($prioridadElegida === $valor)>
                            <span class="block rounded-lg border border-slate-300 py-2 text-center text-sm font-semibold peer-focus-visible:ring-2 peer-focus-visible:ring-sky-500 peer-focus-visible:ring-offset-2 {{ $color }}">{{ $texto }}</span>
                        </label>
                    @endforeach
                </div>
            </fieldset>

            <div>
                <label for="calendario" class="{{ $etiqueta }}">Fecha en el calendario (opcional)</label>
                <input type="date" name="calendario" id="calendario" class="{{ $campo }}" value="{{ old('calendario', $valores['calendario']) }}">
            </div>

            <fieldset>
                <legend class="{{ $etiqueta }}">Mecánicos asignados (opcional)</legend>
                <div class="flex flex-wrap gap-2">
                    @foreach ($talleristas as $tallerista)
                        <label class="cursor-pointer">
                            <input type="checkbox" name="asignacion_taller[]" value="{{ $tallerista->id }}" class="peer sr-only" @checked(in_array((string) $tallerista->id, $mecanicosElegidos, true))>
                            <span class="block rounded-lg border border-slate-300 px-3 py-2 text-sm font-medium hover:border-sky-400 peer-checked:border-sky-700 peer-checked:bg-sky-700 peer-checked:text-white peer-focus-visible:ring-2 peer-focus-visible:ring-sky-500 peer-focus-visible:ring-offset-2">{{ $tallerista->name }}</span>
                        </label>
                    @endforeach
                </div>
            </fieldset>

            <div>
                <label for="idprograma" class="{{ $etiqueta }}">ID Programa (opcional)</label>
                <input type="text" name="idprograma" id="idprograma" class="{{ $campo }}" value="{{ old('idprograma', $valores['idprograma']) }}">
            </div>
        </section>
    </div>

    {{-- Total y guardar, siempre a la vista --}}
    <div class="sticky bottom-3 z-40 mt-5 flex items-center justify-between gap-4 rounded-xl border border-slate-300 bg-white p-3 shadow-lg sm:px-6">
        <div>
            <p class="text-xl font-bold tabular-nums sm:text-2xl"><span id="total-price">0,00 €</span> <span class="text-sm font-normal text-slate-600">IVA incl.</span></p>
            <p id="total-detail" class="text-sm text-slate-600" aria-live="polite"></p>
        </div>
        <button type="submit" id="save-button" class="app-btn app-btn-success disabled:cursor-not-allowed disabled:opacity-50 sm:min-w-[220px]" @disabled($bikes->isEmpty())>
            Guardar<span class="hidden sm:inline">&nbsp;{{ $editando ? 'cambios' : 'presupuesto' }}</span>
        </button>
    </div>
</form>

<template id="line-template">
    <div class="component-line rounded-lg border border-slate-200 p-4">
        <input type="hidden" name="componentes[]" data-campo="componente">
        <div class="mb-3 flex items-start justify-between gap-3">
            <p class="line-name min-w-0 break-words font-semibold"></p>
            <div class="flex shrink-0 items-center gap-3">
                <span class="line-total font-semibold tabular-nums"></span>
                <button type="button" class="line-remove rounded-lg px-2 py-1 text-sm font-semibold text-red-700 hover:bg-red-50">Quitar</button>
            </div>
        </div>
        <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
            <label><span class="{{ $etiqueta }}">Mano de obra (€)</span>
                <input type="number" name="{{ $nombres['mano'] }}[]" data-campo="mano" min="0" step="0.01" inputmode="decimal" class="{{ $campo }}"></label>
            <label><span class="{{ $etiqueta }}">Material (€)</span>
                <input type="number" name="{{ $nombres['material'] }}[]" data-campo="material" min="0" step="0.01" inputmode="decimal" class="{{ $campo }}"></label>
            <label><span class="{{ $etiqueta }}">Descuento (%)</span>
                <input type="number" name="{{ $nombres['descuento'] }}[]" data-campo="descuento" min="0" max="100" step="0.01" inputmode="decimal" class="{{ $campo }}"></label>
            <label><span class="{{ $etiqueta }}">Minutos</span>
                <input type="number" name="horas_trabajo[]" data-campo="minutos" min="0" step="1" inputmode="numeric" class="{{ $campo }}"></label>
        </div>
        <label class="mt-3 block"><span class="{{ $etiqueta }}">Descripción (opcional)</span>
            <textarea name="textos[]" data-campo="texto" rows="1" class="{{ $campo }} resize-y"></textarea></label>
    </div>
</template>

<script>
(function () {
    const $ = (id) => document.getElementById(id);
    const form = $('budget-form');
    const list = $('component-list');
    const search = $('component-search');
    const options = [...document.querySelectorAll('.component-option')];
    const saveButton = $('save-button');
    const canSave = !saveButton.disabled;
    const needsLines = @json($esOrden);
    let showAll = false;

    const euros = new Intl.NumberFormat('es-ES', { style: 'currency', currency: 'EUR' });
    const normalize = (text) => text.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
    const field = (line, name) => line.querySelector(`[data-campo="${name}"]`);
    const number = (line, name) => parseFloat(field(line, name).value) || 0;
    const lines = () => [...list.children];
    const findLine = (id) => lines().find((line) => line.dataset.id === id);

    function filterOptions() {
        const words = normalize(search.value).split(/\s+/).filter(Boolean);
        let visible = 0;
        options.forEach((option) => {
            const name = normalize(option.dataset.nombre);
            const show = words.length ? words.every((word) => name.includes(word)) : (showAll || option.dataset.rapido === '1');
            option.classList.toggle('hidden', !show);
            if (show) visible++;
        });
        $('no-results').classList.toggle('hidden', visible > 0 || !words.length);
        $('toggle-all').classList.toggle('hidden', words.length > 0);
    }

    function refresh() {
        let total = 0;
        let minutes = 0;
        lines().forEach((line) => {
            // Mismo cálculo que hace el servidor al guardar
            const gross = number(line, 'mano') + number(line, 'material');
            const percent = Math.min(100, Math.max(0, number(line, 'descuento')));
            const subtotal = Math.max(gross - Math.round(gross * percent) / 100, 0);
            total += subtotal;
            minutes += number(line, 'minutos');
            line.querySelector('.line-total').textContent = euros.format(subtotal);
        });
        const count = list.children.length;
        $('total-price').textContent = euros.format(total);
        $('total-detail').textContent = count
            ? `${count} ${count === 1 ? 'trabajo' : 'trabajos'} · ${minutes} min`
            : 'Sin trabajos añadidos';
        $('empty-lines').classList.toggle('hidden', count > 0);
        if (count) $('lines-error').classList.add('hidden');
        options.forEach((option) => option.setAttribute('aria-pressed', findLine(option.dataset.id) ? 'true' : 'false'));
    }

    function addLine(option, values = {}) {
        const line = $('line-template').content.firstElementChild.cloneNode(true);
        line.dataset.id = option.dataset.id;
        line.querySelector('.line-name').textContent = option.dataset.nombre;
        line.querySelector('.line-remove').setAttribute('aria-label', `Quitar ${option.dataset.nombre}`);
        field(line, 'componente').value = option.dataset.id;
        field(line, 'mano').value = values.mano ?? option.dataset.precio;
        field(line, 'material').value = values.material ?? 0;
        field(line, 'descuento').value = values.descuento ?? 0;
        field(line, 'minutos').value = values.minutos ?? option.dataset.horas;
        field(line, 'texto').value = values.texto ?? '';
        list.append(line);
        refresh();
    }

    function choose(option) {
        const existing = findLine(option.dataset.id);
        if (existing) {
            // Ya está añadido: se lleva al usuario a su línea, sin duplicarlo
            existing.scrollIntoView({ block: 'center' });
            field(existing, 'mano').focus({ preventScroll: true });
            return;
        }
        addLine(option);
        if (search.value) {
            search.value = '';
            filterOptions();
            search.focus();
        }
    }

    options.forEach((option) => option.addEventListener('click', () => choose(option)));
    search.addEventListener('input', filterOptions);
    search.addEventListener('keydown', (event) => {
        if (event.key !== 'Enter') return;
        event.preventDefault();
        const first = options.find((option) => !option.classList.contains('hidden'));
        if (search.value.trim() && first) choose(first);
    });
    $('toggle-all').addEventListener('click', (event) => {
        showAll = !showAll;
        event.currentTarget.textContent = showAll ? 'Ver solo los habituales' : `Ver todos (${options.length})`;
        filterOptions();
    });

    list.addEventListener('input', refresh);
    list.addEventListener('focusin', (event) => {
        if (event.target.type === 'number') event.target.select();
    });
    list.addEventListener('keydown', (event) => {
        // Evita guardar sin querer al pulsar Intro en un precio
        if (event.key === 'Enter' && event.target.type === 'number') event.preventDefault();
    });
    list.addEventListener('click', (event) => {
        const button = event.target.closest('.line-remove');
        if (!button) return;
        button.closest('.component-line').remove();
        refresh();
        search.focus({ preventScroll: true });
    });

    form.addEventListener('change', (event) => {
        if (event.target.name === 'bike_id') $('bike-error').classList.add('hidden');
    });
    form.addEventListener('submit', (event) => {
        if (!form.querySelector('[name="bike_id"]:checked')) {
            event.preventDefault();
            $('bike-error')?.classList.remove('hidden');
            $('bike-section').scrollIntoView({ block: 'center' });
            return;
        }
        if (needsLines && !list.children.length) {
            event.preventDefault();
            $('lines-error').classList.remove('hidden');
            $('empty-lines').scrollIntoView({ block: 'center' });
            return;
        }
        if (initialLines.length && !list.children.length && !confirm('Has quitado todos los trabajos. ¿Guardar el presupuesto vacío?')) {
            event.preventDefault();
            return;
        }
        saveButton.disabled = true; // evita guardarlo dos veces con doble clic
    });
    window.addEventListener('pageshow', () => { saveButton.disabled = !canSave; });

    const initialLines = @json($lineas);
    initialLines.forEach((values) => {
        const option = options.find((item) => item.dataset.id === values.id);
        if (option) addLine(option, values);
    });
    refresh();
})();
</script>
