{{-- Finalizar una reparación, común a las dos zonas. Recibe $zona ('appointments' | 'mecanico'). --}}
@php
    $sinHacer = $data->reject(fn ($trabajo) => $trabajo->checked)->pluck('componente_nombre');
    $volver = $returnUrl ?: route($zona . '.index', $indexContext ?? []);
    $elegidas = old('revisiones', $appointment->componentes->pluck('id')->all());
    $campo = 'w-full rounded-lg border border-slate-300 px-3 py-2 text-base';
@endphp

<div class="mb-5">
    <h1 class="app-title">Finalizar reparación</h1>
    <p class="text-slate-600">
        {{ trim($appointment->bike->marca . ' ' . $appointment->bike->nombre) }} · {{ $nombre }} · {{ $telefono }}@if (filled($appointment->idprograma)) · ID {{ $appointment->idprograma }}@endif
    </p>
</div>

@if ($errors->any() || session('error'))
    <div class="mb-5 rounded-lg border border-red-300 bg-red-50 p-4 text-red-800" role="alert">
        <p class="font-semibold">No se ha podido finalizar</p>
        <ul class="mt-1 list-disc pl-5">
            @if (session('error'))<li>{{ session('error') }}</li>@endif
            @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
        </ul>
    </div>
@endif

@if ($faltanComponentes)
    <div class="mb-5 rounded-lg border border-red-300 bg-red-50 p-4 text-red-800">
        <p class="font-semibold">Todavía no se puede finalizar. {{ $sinHacer->count() === 1 ? 'Falta 1 trabajo' : "Faltan {$sinHacer->count()} trabajos" }} por marcar como {{ $sinHacer->count() === 1 ? 'hecho' : 'hechos' }}:</p>
        <ul class="mt-1 list-disc pl-5">
            @foreach ($sinHacer as $trabajo)<li>{{ $trabajo }}</li>@endforeach
        </ul>
        <a href="{{ route($zona . '.reparacion.show', array_merge(['appointment' => $appointment->id, 'return_url' => $returnUrl], $indexContext ?? [])) }}" class="app-btn app-btn-primary mt-3">Ir a la reparación</a>
    </div>
@endif

@if (filled($appointment->descripcion_problema))
    <div class="mb-5 rounded-lg border border-amber-300 bg-amber-50 p-4 text-amber-900">
        <p class="font-semibold">Problema anotado</p>
        <p class="mt-1 whitespace-pre-line break-words">{{ $appointment->descripcion_problema }}</p>
    </div>
@endif

<form id="appointment-form" method="POST" action="{{ route($zona . '.complete', $appointment->id) }}">
    @csrf
    @method('PUT')
    <input type="hidden" name="return_page" value="{{ $indexContext['page'] ?? '' }}">
    <input type="hidden" name="return_search" value="{{ $indexContext['search'] ?? '' }}">
    <input type="hidden" name="return_filtro" value="{{ $indexContext['filtro'] ?? '' }}">
    <input type="hidden" name="return_url" value="{{ $returnUrl }}">

    <section class="app-panel p-4 sm:p-6">
        <h2 class="text-lg font-semibold">Próximas revisiones</h2>
        <p class="mb-4 text-slate-600">Se guardan en la ficha de la bici. Desmarca las que no hagan falta.</p>

        <div class="space-y-3">
            @foreach ($appointment->componentes as $componente)
                @php $opcional = old("tipo_fecha.{$componente->id}") === 'opcional'; @endphp
                <div class="rounded-lg border border-slate-200 p-4" data-revision>
                    <label class="flex items-start gap-3 font-semibold">
                        <input type="checkbox" name="revisiones[]" value="{{ $componente->id }}" class="mt-1" @checked(in_array($componente->id, $elegidas))>
                        <span class="min-w-0 break-words">{{ $componente->nombre }}</span>
                    </label>
                    <div class="mt-3 grid grid-cols-1 gap-3 md:grid-cols-2" data-detalle>
                        <div>
                            <div class="flex flex-wrap gap-x-5 gap-y-2">
                                <label class="flex items-center gap-2">
                                    <input type="radio" name="tipo_fecha[{{ $componente->id }}]" value="fija" @checked(!$opcional)>
                                    En {{ (int) $componente->fecha_revision }} días ({{ now()->addDays((int) $componente->fecha_revision)->format('d/m/Y') }})
                                </label>
                                <label class="flex items-center gap-2">
                                    <input type="radio" name="tipo_fecha[{{ $componente->id }}]" value="opcional" @checked($opcional)>
                                    Otra fecha
                                </label>
                            </div>
                            <input type="date" name="proxima_revision[{{ $componente->id }}]" value="{{ old("proxima_revision.{$componente->id}") }}" min="{{ now()->format('Y-m-d') }}"
                                aria-label="Fecha de la próxima revisión de {{ $componente->nombre }}" class="{{ $campo }} mt-2 {{ $opcional ? '' : 'hidden' }}">
                        </div>
                        <textarea name="descripcion_revisiones[{{ $componente->id }}]" rows="2" required
                            aria-label="Descripción de la revisión de {{ $componente->nombre }}" class="{{ $campo }} resize-y">{{ old("descripcion_revisiones.{$componente->id}", $componente->nombre) }}</textarea>
                    </div>
                </div>
            @endforeach
        </div>
        <p id="sin-revisiones" class="mt-3 hidden text-sm font-medium text-red-700" role="alert">Deja marcada al menos una revisión.</p>
    </section>

    @unless ($faltanComponentes)
        <section class="app-panel mt-5 p-4 sm:p-6">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 class="text-lg font-semibold">Mensaje para el cliente</h2>
                <button type="button" class="app-act" data-copiar="mensaje-cliente">Copiar mensaje</button>
            </div>
            <p id="mensaje-cliente" class="mt-2 whitespace-pre-line text-slate-700">{{ $mensaje }}</p>
            <p class="mt-3 text-sm text-slate-600">Al confirmar se le envía además el aviso automático por WhatsApp.</p>
        </section>
    @endunless

    <div class="sticky bottom-3 z-40 mt-5 flex items-center justify-between gap-4 rounded-xl border border-slate-300 bg-white p-3 shadow-lg sm:px-6">
        <a href="{{ $volver }}" class="app-act">Volver</a>
        <button type="submit" id="confirmar" class="app-btn app-btn-success disabled:cursor-not-allowed disabled:opacity-50" @disabled($faltanComponentes)>Confirmar<span class="hidden sm:inline">&nbsp;finalización</span></button>
    </div>
</form>

<script>
(function () {
    const form = document.getElementById('appointment-form');
    const boton = document.getElementById('confirmar');
    const puede = !boton.disabled;

    form.addEventListener('change', (event) => {
        const ficha = event.target.closest('[data-revision]');
        if (!ficha) return;
        if (event.target.type === 'radio') {
            const fecha = ficha.querySelector('[type="date"]');
            const otra = event.target.value === 'opcional';
            fecha.classList.toggle('hidden', !otra);
            fecha.required = otra;
            if (otra) fecha.focus();
        }
        if (event.target.type === 'checkbox') {
            ficha.querySelector('[data-detalle]').classList.toggle('hidden', !event.target.checked);
            ficha.querySelector('[type="date"]').required = event.target.checked && ficha.querySelector('[value="opcional"]').checked;
            document.getElementById('sin-revisiones').classList.add('hidden');
        }
    });
    form.addEventListener('submit', (event) => {
        if (!form.querySelector('[name="revisiones[]"]:checked')) {
            event.preventDefault();
            document.getElementById('sin-revisiones').classList.remove('hidden');
            return;
        }
        boton.disabled = true; // evita avisar dos veces al cliente con doble clic
    });
    window.addEventListener('pageshow', () => { boton.disabled = !puede; });
})();
</script>
