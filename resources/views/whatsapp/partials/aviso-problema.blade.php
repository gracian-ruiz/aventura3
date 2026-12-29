{{-- Avisar al cliente de un problema, con foto o sin ella. Una por página. Recibe $telefono y $cliente (su nombre). --}}
@php
    $conFoto = old('template_key', 'comversacion_problema_taller') === 'comversacion_problema_taller';
    $campo = 'w-full rounded-lg border border-slate-300 px-3 py-2 text-base';
    $etiqueta = 'mb-1 block text-sm font-medium text-slate-600';
@endphp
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
    <div id="problem-photo">
        <label class="block"><span class="{{ $etiqueta }}">Foto</span>
            <input type="file" name="template_image" accept="image/jpeg,image/png,image/webp" data-reducir="problem-photo-preview" class="max-w-full text-sm"></label>
        <div id="problem-photo-preview" class="mt-2 flex flex-wrap gap-2"></div>
    </div>
    <div>
        <p class="{{ $etiqueta }}">El cliente recibirá:</p>
        <p id="problem-preview" class="break-words rounded-lg bg-[#d9fdd3] p-3 text-slate-900"></p>
    </div>
    <button type="submit" class="app-btn app-btn-success self-start">Enviar aviso</button>
</form>

<script>
(function () {
    const $ = (id) => document.getElementById(id);
    const fields = $('problem-form').elements;
    const customer = @json($cliente);

    const refresh = () => {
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
    $('problem-form').addEventListener('input', refresh);
    refresh();
})();
</script>
