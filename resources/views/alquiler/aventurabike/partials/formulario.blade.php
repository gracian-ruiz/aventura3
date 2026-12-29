{{-- Formulario de reserva de la web, común a las dos páginas públicas.
     Recibe $alquilerFormToken y $bilingue: con true, cada texto sale en español y en inglés. --}}
@php
    $t = fn (string $clave) => $bilingue
        ? __("messages.$clave", [], 'es') . ' / ' . __("messages.$clave", [], 'en')
        : __("messages.$clave");
    $campo = 'w-full rounded-md border border-slate-300 px-3 py-2';
    $etiqueta = 'mb-1 block font-semibold text-slate-700';
    $bicis = array_values(array_filter((array) old('bicicletas'), 'is_array')) ?: [[]];
    $hayError = session('error') || $errors->any();
    $textos = array_map($t, ['available' => 'available', 'to_confirm' => 'to_confirm', 'sending' => 'sending', 'submit_booking' => 'submit_booking']);
@endphp

@if (session('reserva_enviada'))
    <div id="reserva-aviso" class="rounded-lg border border-green-300 bg-green-50 p-6 text-center text-green-900" role="status">
        <p class="text-xl font-bold">{{ $t('booking_sent') }}</p>
        <p class="mt-2">{{ $t('booking_sent_text') }}</p>
        <a href="{{ url()->current() }}" class="mt-4 inline-block font-semibold text-sky-700 underline">{{ $t('book_again') }}</a>
    </div>
@else
    @if ($hayError)
        <div id="reserva-aviso" class="mb-4 rounded-lg border border-red-300 bg-red-50 p-4 text-red-800" role="alert">
            @if (session('error'))<p>{{ session('error') }}</p>@endif
            @if ($errors->any())
                <ul class="list-disc pl-5">
                    @foreach (array_unique($errors->all()) as $error)<li>{{ $error }}</li>@endforeach
                </ul>
            @endif
        </div>
    @endif

    <form id="alquiler-form" action="{{ route('addbicismontaña') }}" method="POST" enctype="multipart/form-data">
        @csrf
        <input type="hidden" name="form_submission_token" value="{{ $alquilerFormToken }}">
        {{-- Trampa para los programas de spam: las personas no lo ven --}}
        <div style="display:none" aria-hidden="true"><input type="text" name="website" tabindex="-1" autocomplete="off"></div>

        <div class="mb-4 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ([
                ['nombre', 'name', 'text', 'given-name', 120],
                ['apellido', 'surname', 'text', 'family-name', 120],
                ['email', 'email', 'email', 'email', 255],
                ['telefono', 'phone', 'tel', 'tel', 30],
                ['dni', 'dni', 'text', 'off', 30],
                ['direccion', 'address', 'text', 'street-address', 255],
            ] as [$dato, $texto, $tipo, $autocompletar, $maximo])
                <div>
                    <label for="{{ $dato }}" class="{{ $etiqueta }}">{{ $t($texto) }}</label>
                    <input type="{{ $tipo }}" id="{{ $dato }}" name="{{ $dato }}" value="{{ old($dato) }}" autocomplete="{{ $autocompletar }}" maxlength="{{ $maximo }}" class="{{ $campo }}" required>
                </div>
            @endforeach
        </div>

        <div class="mb-6">
            <label for="imagenes_dni" class="{{ $etiqueta }}">{{ $t('dni_images') }}</label>
            <input type="file" id="imagenes_dni" name="imagenes_dni[]" accept="image/*" multiple data-reducir="dni-vista" class="w-full cursor-pointer rounded-md border border-slate-300 bg-slate-50 px-3 py-2" required>
            <div id="dni-vista" class="mt-3 flex flex-wrap gap-3 empty:hidden"></div>
            <p class="mt-1 text-sm text-slate-600">{{ $t('dni_images_hint') }}</p>
            @if ($hayError)
                <p class="mt-1 text-sm font-semibold text-red-700">{{ $t('photos_again') }}</p>
            @endif
        </div>

        <div class="mb-4">
            <label for="observaciones" class="{{ $etiqueta }}">{{ $t('notes') }}</label>
            <textarea id="observaciones" name="observaciones" rows="3" maxlength="1000" class="{{ $campo }}">{{ old('observaciones') }}</textarea>
        </div>

        <h2 class="mb-3 mt-6 text-lg font-bold">{{ $t('bicycles_to_rent') }}</h2>
        <div id="bicis" class="space-y-4">
            @foreach ($bicis as $i => $bici)
                @include('alquiler.aventurabike.partials.bici')
            @endforeach
        </div>
        <button type="button" id="bici-anadir" class="mt-4 rounded-md bg-blue-600 px-4 py-2 font-semibold text-white hover:bg-blue-700">{{ $t('add_bike') }}</button>

        <details class="mt-8 rounded-md border border-slate-300">
            <summary class="cursor-pointer bg-slate-100 px-4 py-3 font-semibold hover:bg-slate-200">{{ $t('toggle_terms') }}</summary>
            <div class="max-h-72 overflow-y-auto p-3 text-sm leading-relaxed text-slate-800">
                @if ($bilingue)
                    {!! __('messages.general_terms_text', [], 'es') !!}
                    <hr class="my-4">
                    {!! __('messages.general_terms_text', [], 'en') !!}
                @else
                    {!! __('messages.general_terms_text') !!}
                @endif
            </div>
        </details>
        <label class="mt-4 flex items-center justify-center gap-3 text-slate-700">
            <input type="checkbox" name="acepta_condiciones" value="1" class="h-5 w-5 rounded border-slate-400 text-green-600" @checked(old('acepta_condiciones')) required>
            {{ $t('accept_terms') }}
        </label>

        <div class="mt-6 flex flex-wrap items-center justify-between gap-3">
            {{-- Fuera del recuadro si está metido en otra web --}}
            <a href="https://aventurabike.es/" target="_top" class="px-2 py-2 font-semibold text-slate-600 underline">{{ $t('cancel') }}</a>
            <button id="alquiler-enviar" type="submit" class="rounded-md bg-green-700 px-6 py-3 font-semibold text-white hover:bg-green-800 disabled:cursor-wait disabled:opacity-60">{{ $t('submit_booking') }}</button>
        </div>
    </form>

    <template id="bici-plantilla">@include('alquiler.aventurabike.partials.bici', ['i' => '__i__', 'bici' => []])</template>

    <script>
    (function () {
        const form = document.getElementById('alquiler-form');
        const lista = document.getElementById('bicis');
        const boton = document.getElementById('alquiler-enviar');
        const textos = @json($textos);
        const datos = ['tipo', 'talla', 'cantidad', 'fecha_inicio', 'fecha_fin'];
        const campo = (bici, nombre) => bici.querySelector(`[data-campo="${nombre}"]`);
        let siguiente = lista.children.length;

        function numerar() {
            [...lista.children].forEach((bici, i) => {
                bici.querySelector('.bici-numero').textContent = i + 1;
                bici.querySelector('.bici-quitar').classList.toggle('hidden', lista.children.length === 1);
            });
        }

        // Avisa de si queda alguna libre. No impide enviar: si no queda, la tienda llama al cliente
        async function comprobar(bici) {
            const aviso = bici.querySelector('.bici-aviso');
            const turno = bici.dataset.turno = Number(bici.dataset.turno || 0) + 1;
            aviso.classList.add('hidden');
            if (datos.some((nombre) => !campo(bici, nombre).value)) return;
            const cuerpo = new FormData();
            datos.forEach((nombre) => cuerpo.append(nombre, campo(bici, nombre).value));
            try {
                const respuesta = await fetch(@json(route('bicicletas.disponibilidad')), {
                    method: 'POST', body: cuerpo, headers: { Accept: 'application/json', 'X-CSRF-TOKEN': @json(csrf_token()) },
                });
                if (!respuesta.ok) return;
                const { disponible } = await respuesta.json();
                if (Number(bici.dataset.turno) !== turno) return; // ya ha cambiado otra cosa
                aviso.textContent = disponible ? textos.available : textos.to_confirm;
                aviso.classList.toggle('text-green-700', disponible);
                aviso.classList.toggle('text-amber-800', !disponible);
                aviso.classList.remove('hidden');
            } catch { /* sin conexión: se puede enviar igual */ }
        }

        document.getElementById('bici-anadir').addEventListener('click', () => {
            const hueco = document.createElement('div');
            hueco.innerHTML = document.getElementById('bici-plantilla').innerHTML.replaceAll('__i__', siguiente++);
            const bici = hueco.firstElementChild;
            const anterior = lista.lastElementChild;
            // Casi siempre todas las bicis son para los mismos días
            ['fecha_inicio', 'fecha_fin'].forEach((nombre) => {
                campo(bici, nombre).value = campo(anterior, nombre).value;
                campo(bici, nombre).min = campo(anterior, nombre).min;
            });
            lista.append(bici);
            numerar();
            campo(bici, 'talla').focus();
        });
        lista.addEventListener('click', (event) => {
            if (!event.target.closest('.bici-quitar')) return;
            event.target.closest('.bici').remove();
            numerar();
        });
        lista.addEventListener('change', (event) => {
            const bici = event.target.closest('.bici');
            const inicio = campo(bici, 'fecha_inicio').value;
            const fin = campo(bici, 'fecha_fin');
            if (inicio) fin.min = inicio;
            if (inicio && fin.value && fin.value < inicio) fin.value = '';
            comprobar(bici);
        });
        form.addEventListener('submit', () => {
            boton.disabled = true;
            boton.textContent = textos.sending;
        });
        window.addEventListener('pageshow', () => {
            boton.disabled = false;
            boton.textContent = textos.submit_booking;
        });

        numerar();
        [...lista.children].forEach(comprobar);
    })();
    </script>
@endif

<script>
    // Tras enviar o si falta algo, el mensaje tiene que quedar a la vista
    document.getElementById('reserva-aviso')?.scrollIntoView({ block: 'center' });
</script>
