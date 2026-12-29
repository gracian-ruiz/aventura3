{{-- Total y botón de guardar, siempre a la vista, y el funcionamiento de partials/material. Recibe $boton. --}}
@php
    // Lo que ya estaba elegido si faltó algún dato al guardar
    $elegido = collect(old('materiales'))->filter(fn ($linea) => is_array($linea) && isset($linea['selected'], $linea['id']))->values();
@endphp
<div class="sticky bottom-3 z-40 mt-5 flex items-center justify-between gap-4 rounded-xl border border-slate-300 bg-white p-3 shadow-lg sm:px-6">
    <div>
        <p id="mat-total" class="text-xl font-bold tabular-nums sm:text-2xl">0,00 €</p>
        <p id="mat-detalle" class="text-sm text-slate-600" aria-live="polite">Sin material elegido</p>
    </div>
    <button type="submit" class="app-btn app-btn-success">{{ $boton }}</button>
</div>

<template id="mat-plantilla">
    <div class="mat rounded-lg border border-slate-200 p-3 has-[:checked]:border-green-600 has-[:checked]:bg-green-50">
        <label class="flex cursor-pointer items-start gap-3">
            <input type="checkbox" value="on" data-dato="selected" class="mt-1 h-5 w-5">
            <span class="min-w-0 flex-1">
                <span class="mat-nombre block break-words font-semibold"></span>
                <span class="mat-texto block break-words text-sm text-slate-600"></span>
                <span class="mat-aviso hidden text-sm font-semibold text-amber-800"></span>
            </span>
            <span class="mat-precio whitespace-nowrap font-semibold tabular-nums"></span>
        </label>
        <div class="mat-importes mt-3 hidden grid-cols-3 gap-3">
            <input type="hidden" data-dato="id">
            @foreach (['precio_unitario' => 'Precio (€)', 'descuento' => 'Descuento (€)', 'reserva_precio' => 'Reserva (€)'] as $dato => $texto)
                <label class="text-sm text-slate-600">{{ $texto }}
                    <input type="number" data-dato="{{ $dato }}" min="0" step="0.01" inputmode="decimal" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-base text-slate-900" required>
                </label>
            @endforeach
        </div>
    </div>
</template>
<template id="mat-tipo"><button type="button" class="app-filter" aria-pressed="false"></button></template>

<script>
(function () {
    const $ = (id) => document.getElementById(id);
    const lista = $('mat-lista');
    const form = lista.closest('form');
    const inicio = $('fecha_inicio');
    const fin = $('fecha_fin');
    const euros = new Intl.NumberFormat('es-ES', { style: 'currency', currency: 'EUR' });
    const normal = (texto) => texto.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
    const dato = (fila, nombre) => fila.querySelector(`[data-dato="${nombre}"]`);
    const importe = (fila, nombre) => parseFloat(dato(fila, nombre).value) || 0;
    const elegidas = () => [...lista.children].filter((fila) => dato(fila, 'selected').checked);
    let previas = @json($elegido);
    let tallas = new Set(); // "L" busca la talla L, no cualquier nombre con una ele
    let tipo = '';
    let turno = 0;
    let dias = 0;

    function filtrar() {
        const palabras = normal($('mat-buscar').value).replace(/\btalla\b/g, '').split(/\s+/).filter(Boolean);
        [...lista.children].forEach((fila) => {
            const coincide = (!tipo || fila.dataset.tipo === tipo)
                && palabras.every((palabra) => tallas.has(palabra) ? fila.dataset.talla === palabra : fila.dataset.busca.includes(palabra));
            // Lo elegido se ve siempre
            fila.classList.toggle('hidden', !coincide && !dato(fila, 'selected').checked);
        });
        const visibles = [...lista.children].some((fila) => !fila.classList.contains('hidden'));
        if (lista.children.length) $('mat-estado').textContent = visibles ? '' : 'No hay nada libre con ese filtro.';
        [...$('mat-tipos').children].forEach((boton) => {
            const activo = boton.dataset.tipo === tipo;
            boton.setAttribute('aria-pressed', activo);
            boton.classList.toggle('app-filter-active', activo);
        });
    }

    function sumar() {
        const filas = elegidas();
        [...lista.children].forEach((fila) => {
            const marcada = dato(fila, 'selected').checked;
            const importes = fila.querySelector('.mat-importes');
            importes.classList.toggle('hidden', !marcada);
            importes.classList.toggle('grid', marcada);
            // Lo no elegido no se envía
            importes.querySelectorAll('input').forEach((campo) => { campo.disabled = !marcada; });
            dato(fila, 'descuento').max = dato(fila, 'precio_unitario').value;
        });
        const total = filas.reduce((suma, fila) => suma + importe(fila, 'precio_unitario') - importe(fila, 'descuento'), 0);
        const reserva = filas.reduce((suma, fila) => suma + importe(fila, 'reserva_precio'), 0);
        $('mat-total').textContent = euros.format(total);
        $('mat-detalle').textContent = filas.length
            ? [`${filas.length} de material`, `${dias} ${dias === 1 ? 'día' : 'días'}`, reserva ? `reserva ${euros.format(reserva)}` : ''].filter(Boolean).join(' · ')
            : 'Sin material elegido';
    }

    function pintar(material) {
        const fila = $('mat-plantilla').content.firstElementChild.cloneNode(true);
        const nombre = material.nombre + (material.talla ? ` (${material.talla})` : '');
        fila.dataset.tipo = material.tipo;
        fila.dataset.talla = normal(material.talla || '');
        fila.dataset.busca = normal([material.nombre, material.tipo, material.descripcion].filter(Boolean).join(' '));
        fila.querySelector('.mat-nombre').textContent = nombre;
        fila.querySelector('.mat-texto').textContent = [material.tipo, `${euros.format(material.precio_dia)} al día`, material.descripcion].filter(Boolean).join(' · ');
        fila.querySelector('.mat-precio').textContent = euros.format(material.precio);
        if (material.sin_devolver) {
            const aviso = fila.querySelector('.mat-aviso');
            aviso.textContent = `Ojo: consta sin devolver desde el ${material.sin_devolver}`;
            aviso.classList.remove('hidden');
        }
        fila.querySelectorAll('[data-dato]').forEach((campo) => { campo.name = `materiales[${material.id}][${campo.dataset.dato}]`; });
        dato(fila, 'id').value = material.id;
        dato(fila, 'precio_unitario').value = material.precio;
        dato(fila, 'descuento').value = 0;
        dato(fila, 'reserva_precio').value = material.reserva;
        lista.append(fila);
        return fila;
    }

    async function cargar() {
        fin.min = inicio.value;
        if (inicio.value && fin.value && fin.value < inicio.value) fin.value = inicio.value;
        if (!inicio.value || !fin.value) return;
        const este = ++turno;
        const marcadas = previas.length ? previas : elegidas().map((fila) => ({ id: dato(fila, 'id').value, nombre: fila.querySelector('.mat-nombre').textContent }));
        $('mat-estado').textContent = 'Buscando qué está libre…';
        try {
            const respuesta = await fetch(`{{ route('alquileres.disponible') }}?${new URLSearchParams({ fecha_inicio: inicio.value, fecha_fin: fin.value })}`, { headers: { Accept: 'application/json' } });
            if (!respuesta.ok) throw new Error(respuesta.status);
            const libres = await respuesta.json();
            if (este !== turno) return; // se han cambiado las fechas mientras tanto

            dias = Math.round((Date.parse(fin.value) - Date.parse(inicio.value)) / 86400000) + 1;
            tallas = new Set(libres.map((material) => normal(material.talla || '')).filter(Boolean));
            lista.replaceChildren();
            const filas = new Map(libres.map((material) => [String(material.id), pintar(material)]));
            const perdidas = [];
            marcadas.forEach((anterior) => {
                const fila = filas.get(String(anterior.id));
                if (!fila) return perdidas.push(anterior.nombre || 'uno de los elegidos');
                dato(fila, 'selected').checked = true;
                ['precio_unitario', 'descuento', 'reserva_precio'].forEach((nombre) => {
                    if (anterior[nombre] !== undefined && anterior[nombre] !== null) dato(fila, nombre).value = anterior[nombre];
                });
            });
            previas = [];

            const tipos = [...new Set(libres.map((material) => material.tipo))];
            if (!tipos.includes(tipo)) tipo = '';
            $('mat-tipos').replaceChildren(...['', ...tipos].map((nombre) => {
                const boton = $('mat-tipo').content.firstElementChild.cloneNode(true);
                boton.dataset.tipo = nombre;
                boton.textContent = nombre || 'Todo';
                return boton;
            }));
            $('mat-estado').textContent = libres.length ? '' : 'No hay nada libre en esas fechas.';
            filtrar();
            sumar();
            if (perdidas.length) $('mat-estado').textContent = `En estas fechas ya no está libre: ${perdidas.join(', ')}.`;
        } catch {
            if (este === turno) $('mat-estado').textContent = 'No se ha podido consultar qué está libre. Comprueba la conexión y vuelve a cambiar la fecha.';
        }
    }

    inicio.addEventListener('change', cargar);
    fin.addEventListener('change', cargar);
    $('mat-buscar').addEventListener('input', filtrar);
    $('mat-buscar').addEventListener('keydown', (event) => { if (event.key === 'Enter') event.preventDefault(); });
    $('mat-tipos').addEventListener('click', (event) => {
        const boton = event.target.closest('button');
        if (!boton) return;
        tipo = boton.dataset.tipo;
        filtrar();
    });
    lista.addEventListener('input', sumar);
    form.addEventListener('submit', (event) => {
        if (elegidas().length) return;
        event.preventDefault();
        $('mat-estado').textContent = 'Elige al menos un material.';
        $('mat-estado').scrollIntoView({ block: 'center' });
    });
    cargar();
})();
</script>
