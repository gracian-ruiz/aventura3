{{-- Pantalla de reparación, común a "Orden de taller" y "Orden taller asignado".
     Recibe $zona ('appointments' | 'mecanico') para saber a qué rutas enviar. --}}
@php
    $volver = $returnUrl ?? request('return_url');
    $parametros = array_merge(['appointment' => $appointment->id, 'return_url' => $volver], $indexContext ?? []);
    $bike = $appointment->bike;
    $bikeNombre = trim(($bike->marca ?? '') . ' ' . ($bike->nombre ?? '')) ?: 'Bicicleta';
    $cliente = $data->first()->user_name ?? $bike?->user?->name ?? 'Cliente';
    $telefono = $normalizedPhone ?? '';
    $mecanicos = \App\Models\User::whereIn('id', $data->pluck('usuario_taller_id')->filter()->unique())->pluck('name', 'id');
    $hayOld = session()->hasOldInput('return_page');

    $campo = 'w-full rounded-lg border border-slate-300 px-3 py-2 text-base';
    $botonSecundario = 'app-btn border border-slate-300 bg-white text-slate-700 hover:bg-slate-50';
@endphp

<div>
    <div class="mb-5 flex flex-wrap items-start justify-between gap-4">
        <div class="min-w-0">
            <div class="flex flex-wrap items-center gap-3">
                <h1 class="app-title break-words">{{ $bikeNombre }}</h1>
                @if ($appointment->prioridad)
                    <span class="app-badge app-badge-priority-{{ $appointment->prioridad }}">{{ ucfirst($appointment->prioridad) }}</span>
                @endif
            </div>
            <p class="text-slate-600">
                {{ $cliente }}
                @if ($telefono) · <a href="tel:+{{ $telefono }}" class="font-medium text-sky-700 hover:underline">{{ $telefono }}</a>@endif
                @if (filled($appointment->idprograma)) · ID sistema: {{ $appointment->idprograma }}@endif
            </p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route($zona . '.edit', $parametros) }}" class="{{ $botonSecundario }}">Editar presupuesto</a>
            <a href="{{ route('presupuestos.pdf', $appointment->id) }}" class="{{ $botonSecundario }}">Descargar PDF</a>
        </div>
    </div>

    <div class="grid grid-cols-1 items-start gap-5 lg:grid-cols-2">
        {{-- Reparación --}}
        <form id="repair-form" action="{{ route($zona . '.updateReparacion', $parametros) }}" method="POST" class="flex min-w-0 flex-col gap-5">
            @csrf
            @method('PUT')
            <input type="hidden" name="return_page" value="{{ $indexContext['page'] ?? '' }}">
            <input type="hidden" name="return_search" value="{{ $indexContext['search'] ?? '' }}">
            <input type="hidden" name="return_filtro" value="{{ $indexContext['filtro'] ?? '' }}">
            <input type="hidden" name="return_url" value="{{ $volver }}">

            <section class="app-panel p-4 sm:p-6">
                <h2 class="text-lg font-semibold">Trabajos por hacer</h2>
                <p class="mb-4 text-sm text-slate-600">Marca cada trabajo cuando lo termines.</p>
                <div class="space-y-3">
                    @forelse ($data as $item)
                        @php
                            $clave = "componentes.{$item->componente_id}";
                            $hecho = $hayOld ? (bool) old("$clave.checked") : (bool) $item->checked;
                        @endphp
                        <label class="relative block cursor-pointer">
                            <input type="hidden" name="componentes[{{ $item->componente_id }}][id]" value="{{ $item->componente_id }}">
                            <input type="hidden" name="componentes[{{ $item->componente_id }}][antes]" value="{{ (int) $item->checked }}">
                            <input type="checkbox" name="componentes[{{ $item->componente_id }}][checked]" value="1" data-minutos="{{ (int) $item->horas_trabajo }}"
                                class="repair-check peer absolute left-4 top-4 h-6 w-6 rounded border-slate-400 text-green-600" @checked($hecho)>
                            <span class="block rounded-lg border border-slate-300 py-4 pl-14 pr-4 hover:border-sky-400 peer-checked:border-green-600 peer-checked:bg-green-50">
                                <span class="flex items-start justify-between gap-3">
                                    <span class="min-w-0 break-words font-semibold">{{ $item->component_nombre }}</span>
                                    <span class="shrink-0 text-sm text-slate-600">{{ (int) $item->horas_trabajo }} min</span>
                                </span>
                                @if (filled($item->texto))
                                    <span class="mt-1 block whitespace-pre-line break-words text-slate-700">{{ $item->texto }}</span>
                                @endif
                                @if ($item->checked && $item->usuario_taller_id)
                                    <span class="mt-1 block text-sm text-green-800">Hecho por {{ $mecanicos[$item->usuario_taller_id] ?? 'usuario ' . $item->usuario_taller_id }}</span>
                                @endif
                            </span>
                        </label>
                    @empty
                        <p class="rounded-lg bg-slate-50 p-5 text-center text-slate-600">Esta orden no tiene trabajos. Añádelos desde «Editar presupuesto».</p>
                    @endforelse
                </div>
            </section>

            <section class="app-panel space-y-5 p-4 sm:p-6">
                <div>
                    <label for="descripcion_problema" class="mb-1 block text-lg font-semibold">Incidencia</label>
                    <p id="incidencia-ayuda" class="mb-2 text-sm text-slate-600">Escribe aquí si hay algún problema. Si ya está resuelto, déjalo vacío.</p>
                    <input type="hidden" name="incidencia_antes" value="{{ $appointment->descripcion_problema }}">
                    <textarea name="descripcion_problema" id="descripcion_problema" rows="3" maxlength="1000" aria-describedby="incidencia-ayuda"
                        class="{{ $campo }} [&:not(:placeholder-shown)]:border-red-400 [&:not(:placeholder-shown)]:bg-red-50"
                        placeholder="Sin incidencias">{{ $hayOld ? old('descripcion_problema') : $appointment->descripcion_problema }}</textarea>
                    <button type="button" id="clear-issue" class="mt-1 hidden text-sm font-semibold text-sky-700 hover:underline">Marcar como resuelta</button>
                </div>
                <div>
                    <label for="kilometros" class="mb-1 block text-lg font-semibold">Kilómetros</label>
                    <p id="km-ayuda" class="mb-2 text-sm text-slate-600">
                        {{ filled($bike->kilometros ?? null) ? 'Último registro: ' . $bike->kilometros . ' km.' : 'Sin kilómetros registrados.' }}
                        Si no han cambiado, déjalo vacío.
                    </p>
                    <input type="number" name="kilometros" id="kilometros" min="0" inputmode="numeric" aria-describedby="km-ayuda"
                        class="{{ $campo }} sm:max-w-xs" placeholder="Kilómetros actuales" value="{{ old('kilometros') }}">
                </div>
            </section>
        </form>

        {{-- WhatsApp --}}
        <div class="min-w-0 space-y-5">
            @if ($telefono === '')
                <section class="app-panel p-4 sm:p-6">
                    <h2 class="mb-1 text-lg font-semibold">WhatsApp</h2>
                    <p class="text-slate-600">El cliente no tiene teléfono registrado. Añádelo en su ficha para poder escribirle.</p>
                </section>
            @else
                <section class="app-panel overflow-hidden">
                    <h2 class="px-4 pb-1 pt-4 text-lg font-semibold sm:px-6">WhatsApp con {{ $cliente }}</h2>
                    @include('whatsapp.partials.chat', [
                        'mensajes' => $embeddedMessages, 'ventana' => $conversationWindow, 'alto' => 'h-[45vh] min-h-[300px]', 'paraEmpezar' => 'Usa «Avisar de un problema»',
                    ])
                </section>

                <details class="app-panel group" @if (!$conversationWindow['is_open'] || old('template_key')) open @endif>
                    <summary class="flex cursor-pointer list-none items-center justify-between gap-3 p-4 text-lg font-semibold sm:px-6">
                        Avisar de un problema
                        <svg class="h-5 w-5 transition-transform group-open:rotate-180" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 8l4 4 4-4"/></svg>
                    </summary>
                    @include('whatsapp.partials.aviso-problema')
                </details>
            @endif
        </div>
    </div>

    {{-- Progreso y guardar, siempre a la vista --}}
    <div class="sticky bottom-3 z-40 mt-5 flex items-center justify-between gap-4 rounded-xl border border-slate-300 bg-white p-3 shadow-lg sm:px-6">
        <div class="min-w-0 flex-1 sm:max-w-md">
            <p class="font-semibold" id="repair-progress-text" aria-live="polite"></p>
            <div class="mt-1 h-2 overflow-hidden rounded-full bg-slate-200"><div id="repair-progress-bar" class="h-full rounded-full bg-green-600" style="width:0"></div></div>
            <p id="repair-unsaved" class="mt-1 hidden text-sm font-medium text-amber-800">Hay cambios sin guardar</p>
        </div>
        <button type="submit" form="repair-form" id="repair-save" class="app-btn app-btn-success shrink-0 disabled:opacity-50">Guardar<span class="hidden sm:inline">&nbsp;reparación</span></button>
    </div>
</div>

<script>
(function () {
    const $ = (id) => document.getElementById(id);
    const repairForm = $('repair-form');
    const checks = [...repairForm.querySelectorAll('.repair-check')];
    const issue = $('descripcion_problema');

    // --- Progreso y cambios sin guardar ---
    const snapshot = () => new URLSearchParams(new FormData(repairForm)).toString();
    let saved = snapshot();
    let leaving = false;
    const isDirty = () => snapshot() !== saved;

    function refreshRepair() {
        const pending = checks.filter((check) => !check.checked);
        const done = checks.length - pending.length;
        const minutes = pending.reduce((sum, check) => sum + Number(check.dataset.minutos), 0);
        $('repair-progress-text').textContent = !checks.length ? 'Sin trabajos'
            : pending.length ? `${done} de ${checks.length} hechos · quedan ${minutes} min` : 'Todos los trabajos hechos';
        $('repair-progress-bar').style.width = checks.length ? `${done / checks.length * 100}%` : '0';
        $('repair-unsaved').classList.toggle('hidden', !isDirty());
        $('clear-issue').classList.toggle('hidden', !issue.value.trim());
    }
    repairForm.addEventListener('input', refreshRepair);
    $('clear-issue').addEventListener('click', () => { issue.value = ''; refreshRepair(); issue.focus(); });
    repairForm.addEventListener('submit', () => { leaving = true; $('repair-save').disabled = true; });
    window.addEventListener('pageshow', () => { leaving = false; $('repair-save').disabled = false; refreshRepair(); });
    window.addEventListener('beforeunload', (event) => {
        if (!leaving && isDirty()) event.preventDefault();
    });
    refreshRepair();

    // Avisar de un problema recarga la página: lo que no se haya guardado se pierde
    $('problem-form')?.addEventListener('submit', (event) => {
        if (isDirty() && !confirm('Tienes cambios de la reparación sin guardar y se perderán al enviar el aviso. ¿Enviarlo de todas formas?')) {
            event.preventDefault();
            return;
        }
        leaving = true;
    });
})();
</script>
