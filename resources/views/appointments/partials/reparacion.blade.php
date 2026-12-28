{{-- Pantalla de reparación, común a "Orden de taller" y "Orden taller asignado".
     Recibe $zona ('appointments' | 'mecanico') para saber a qué rutas enviar. --}}
@php
    $volver = $returnUrl ?? request('return_url');
    $parametros = array_merge(['appointment' => $appointment->id, 'return_url' => $volver], $indexContext ?? []);
    $bike = $appointment->bike;
    $bikeNombre = trim(($bike->marca ?? '') . ' ' . ($bike->nombre ?? '')) ?: 'Bicicleta';
    $cliente = $data->first()->user_name ?? $bike?->user?->name ?? 'Cliente';
    $telefono = $normalizedPhone ?? '';
    $ventanaAbierta = !empty($conversationWindow['is_open']);
    $ventanaFin = $conversationWindow['expires_at'] ?? null;
    $mecanicos = \App\Models\User::whereIn('id', $data->pluck('usuario_taller_id')->filter()->unique())->pluck('name', 'id');
    $hayOld = session()->hasOldInput('return_page');
    $conFoto = old('template_key', 'comversacion_problema_taller') === 'comversacion_problema_taller';

    $campo = 'w-full rounded-lg border border-slate-300 px-3 py-2 text-base disabled:bg-slate-100 disabled:text-slate-500';
    $etiqueta = 'block text-sm font-medium text-slate-600 mb-1';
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

    @if (session('success'))
        <div class="mb-5 rounded-lg border border-green-300 bg-green-50 p-4 text-green-800" role="status">{{ session('success') }}</div>
    @endif
    @if (session('error') || $errors->any())
        <div class="mb-5 rounded-lg border border-red-300 bg-red-50 p-4 text-red-800" role="alert">
            @if (session('error'))<p>{{ session('error') }}</p>@endif
            @foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach
        </div>
    @endif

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
                    <div class="p-4 sm:px-6">
                        <h2 class="text-lg font-semibold">WhatsApp con {{ $cliente }}</h2>
                        <p class="text-sm {{ $ventanaAbierta ? 'text-green-800' : 'text-amber-800' }}">
                            @if ($ventanaAbierta)
                                Puedes escribirle hasta el {{ $ventanaFin?->format('d/m \a \l\a\s H:i') }}.
                            @else
                                Han pasado más de 24 h desde su último mensaje o aún no ha escrito. Usa «Avisar de un problema» y, cuando conteste, podrás chatear.
                            @endif
                        </p>
                    </div>
                    <div id="repair-chat" class="h-[45vh] min-h-[300px] overflow-y-auto border-y border-slate-200 bg-[#f0f2f5] p-3 sm:px-6"
                        data-partial-url="{{ route('whatsapp.show', ['phone' => $telefono, 'partial' => 1]) }}">
                        @include('whatsapp.partials.messages', ['messages' => $embeddedMessages])
                    </div>
                    @if ($ventanaAbierta)
                        <form id="repair-chat-form" method="POST" action="{{ route('whatsapp.reply', ['phone' => $telefono]) }}" enctype="multipart/form-data" class="p-4 sm:px-6">
                            @csrf
                            <label for="repair-chat-body" class="{{ $etiqueta }}">Mensaje</label>
                            <textarea id="repair-chat-body" name="body" rows="2" class="{{ $campo }}" placeholder="Escribe un mensaje…"></textarea>
                            <div class="mt-3 flex flex-wrap items-end justify-between gap-3">
                                <label class="min-w-0"><span class="{{ $etiqueta }}">Foto (opcional, máx. 5 MB)</span>
                                    <input type="file" name="image" accept="image/jpeg,image/png,image/webp" class="max-w-full text-sm"></label>
                                <button type="submit" class="app-btn app-btn-success disabled:opacity-50">Enviar</button>
                            </div>
                            <p id="repair-chat-status" class="mt-2 text-sm" aria-live="polite"></p>
                        </form>
                    @endif
                </section>

                <details class="app-panel group" @if (!$ventanaAbierta || old('template_key')) open @endif>
                    <summary class="flex cursor-pointer list-none items-center justify-between gap-3 p-4 text-lg font-semibold sm:px-6">
                        Avisar de un problema
                        <svg class="h-5 w-5 transition-transform group-open:rotate-180" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 8l4 4 4-4"/></svg>
                    </summary>
                    <form id="problem-form" method="POST" action="{{ route('whatsapp.template', ['phone' => $telefono]) }}" enctype="multipart/form-data" class="flex flex-col gap-4 px-4 pb-4 sm:px-6 sm:pb-6">
                        @csrf
                        <div class="grid grid-cols-2 gap-2" role="radiogroup" aria-label="Tipo de aviso">
                            @foreach (['comversacion_problema_taller' => 'Con foto', 'conversacion_problema_taller_sin_imagen' => 'Sin foto'] as $plantilla => $texto)
                                <label class="cursor-pointer">
                                    <input type="radio" name="template_key" value="{{ $plantilla }}" class="peer sr-only" @checked($conFoto === ($texto === 'Con foto'))>
                                    <span class="block rounded-lg border border-slate-300 py-2 text-center text-sm font-semibold peer-checked:border-sky-700 peer-checked:bg-sky-700 peer-checked:text-white peer-focus-visible:ring-2 peer-focus-visible:ring-sky-500 peer-focus-visible:ring-offset-2">{{ $texto }}</span>
                                </label>
                            @endforeach
                        </div>
                        <label class="block"><span class="{{ $etiqueta }}">¿Dónde está el problema?</span>
                            <input type="text" name="issue_area" maxlength="190" required class="{{ $campo }}" placeholder="Ej.: el freno delantero" value="{{ old('issue_area') }}"></label>
                        <label class="block"><span class="{{ $etiqueta }}" id="reply-label"></span>
                            <input type="text" name="customer_reply_request" maxlength="250" required class="{{ $campo }}" value="{{ old('customer_reply_request') }}"></label>
                        <label class="block" id="problem-photo"><span class="{{ $etiqueta }}">Foto (máx. 5 MB)</span>
                            <input type="file" name="template_image" accept="image/jpeg,image/png,image/webp" class="max-w-full text-sm"></label>
                        <div>
                            <p class="{{ $etiqueta }}">El cliente recibirá:</p>
                            <p id="problem-preview" class="break-words rounded-lg bg-[#d9fdd3] p-3 text-slate-900"></p>
                        </div>
                        <button type="submit" class="app-btn app-btn-success self-start disabled:opacity-50">Enviar aviso</button>
                    </form>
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

    // --- Aviso de un problema (plantillas) ---
    const problemForm = $('problem-form');
    if (problemForm) {
        const fields = problemForm.elements;
        const customer = @json($cliente);
        const refreshProblem = () => {
            const withPhoto = fields.template_key.value === 'comversacion_problema_taller';
            const area = fields.issue_area.value.trim() || '…';
            const reply = fields.customer_reply_request.value.trim() || '…';
            $('problem-photo').classList.toggle('hidden', !withPhoto);
            fields.template_image.disabled = !withPhoto;
            fields.template_image.required = withPhoto;
            $('reply-label').textContent = withPhoto ? '¿Qué debe decirnos el cliente?' : '¿Qué habrá que hacer?';
            fields.customer_reply_request.placeholder = withPhoto ? 'Ej.: si autorizas cambiar la pieza' : 'Ej.: cambiar las pastillas';
            $('problem-preview').textContent = `Hola ${customer}, hemos detectado un problema en tu bicicleta en ${area}. ` + (withPhoto
                ? `Te paso la imagen para que lo veas y nos digas ${reply}, dinos si seguimos adelante.`
                : `Y habra que ${reply}, dinos si seguimos adelante.`);
        };
        problemForm.addEventListener('input', refreshProblem);
        problemForm.addEventListener('submit', (event) => {
            if (isDirty() && !confirm('Tienes cambios de la reparación sin guardar y se perderán al enviar el aviso. ¿Enviarlo de todas formas?')) {
                event.preventDefault();
                return;
            }
            leaving = true;
            problemForm.querySelector('[type="submit"]').disabled = true;
        });
        window.addEventListener('pageshow', () => { problemForm.querySelector('[type="submit"]').disabled = false; });
        refreshProblem();
    }

    // --- Chat ---
    const chat = $('repair-chat');
    if (!chat) return;
    const signature = (root) => {
        const inner = root.querySelector('#chat-messages-inner');
        return inner ? [inner.dataset.count, inner.dataset.firstId, inner.dataset.lastId].join('|') : '';
    };
    let lastSignature = signature(chat);
    let refreshing = false;

    async function refreshMessages() {
        if (document.hidden || refreshing) return;
        refreshing = true;
        try {
            const url = new URL(chat.dataset.partialUrl, window.location.origin);
            url.searchParams.set('_t', Date.now());
            const response = await fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' }, cache: 'no-store' });
            if (!response.ok) return;
            const html = await response.text();
            const incoming = document.createElement('template');
            incoming.innerHTML = html;
            const next = signature(incoming.content);
            if (next && next !== lastSignature) {
                chat.innerHTML = html;
                lastSignature = next;
            }
        } catch (error) {
            // se reintenta en el siguiente ciclo
        } finally {
            refreshing = false;
        }
    }
    refreshMessages();
    document.addEventListener('visibilitychange', refreshMessages);
    setInterval(refreshMessages, 5000);

    const chatForm = $('repair-chat-form');
    if (!chatForm) return;
    const button = chatForm.querySelector('[type="submit"]');
    const status = $('repair-chat-status');
    const showStatus = (text, color) => { status.textContent = text; status.style.color = color; };

    chatForm.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (button.disabled) return;
        if (!chatForm.elements.body.value.trim() && !chatForm.elements.image.files.length) {
            showStatus('Escribe un mensaje o elige una foto.', '#b91c1c');
            return;
        }
        button.disabled = true;
        showStatus('Enviando…', '#475569');
        try {
            const response = await fetch(chatForm.action, {
                method: 'POST',
                body: new FormData(chatForm),
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',
            });
            if (!response.ok) {
                const payload = await response.json().catch(() => null);
                throw new Error(payload?.message || 'No se pudo enviar el mensaje.');
            }
            chatForm.reset();
            showStatus('Mensaje enviado.', '#166534');
            await refreshMessages();
        } catch (error) {
            showStatus(error.message || 'No se pudo enviar el mensaje.', '#b91c1c');
        } finally {
            button.disabled = false;
        }
    });
})();
</script>
