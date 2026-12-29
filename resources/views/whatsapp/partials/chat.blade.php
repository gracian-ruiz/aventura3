{{-- Conversación con un cliente: se actualiza sola y se contesta sin salir de la página. Una por página.
     Recibe $telefono, $mensajes, $ventana (WhatsAppMessage::ventana), $alto (clases de altura) y $paraEmpezar
     (qué enviarle cuando no se le puede escribir). Opcionales: $buscado y $leer (marca como leído lo que llega). --}}
@php $abierta = $ventana['is_open']; @endphp
<p id="chat-ventana" class="px-4 pb-3 text-sm sm:px-6 {{ $abierta ? 'text-green-800' : 'text-amber-800' }}">
    <span data-si-abierta @if (!$abierta) hidden @endif>Puedes escribirle hasta el <span data-hasta>{{ $ventana['expires_at']?->format('d/m \a \l\a\s H:i') }}</span>.</span>
    <span data-si-cerrada @if ($abierta) hidden @endif>Han pasado más de 24 h desde su último mensaje o aún no ha escrito. {{ $paraEmpezar }} y, cuando conteste, podrás chatear.</span>
</p>
<div id="chat-mensajes" class="{{ $alto }} overflow-y-auto border-y border-slate-200 bg-[#f0f2f5] p-3 sm:px-6"
    data-url="{{ route('whatsapp.show', array_filter(['phone' => $telefono, 'partial' => 1, 'leer' => $leer ?? null, 'q' => $buscado ?? null])) }}">
    @include('whatsapp.partials.messages', ['messages' => $mensajes])
</div>
<form id="chat-form" method="POST" action="{{ route('whatsapp.reply', ['phone' => $telefono]) }}" enctype="multipart/form-data" class="p-4 sm:px-6" @if (!$abierta) hidden @endif>
    @csrf
    <label for="chat-texto" class="mb-1 block text-sm font-medium text-slate-600">Mensaje</label>
    <textarea id="chat-texto" name="body" rows="2" maxlength="4096" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-base" placeholder="Escribe un mensaje…"></textarea>
    <div id="chat-foto" class="mt-2 flex flex-wrap gap-2"></div>
    <div class="mt-2 flex flex-wrap items-end justify-between gap-3">
        <label class="min-w-0"><span class="mb-1 block text-sm font-medium text-slate-600">Foto (opcional)</span>
            <input type="file" name="image" accept="image/jpeg,image/png,image/webp" data-reducir="chat-foto" class="max-w-full text-sm"></label>
        <button type="submit" class="app-btn app-btn-success disabled:opacity-50">Enviar</button>
    </div>
    <p id="chat-estado" class="mt-2 text-sm" aria-live="polite"></p>
</form>

<script>
(function () {
    const $ = (id) => document.getElementById(id);
    const box = $('chat-mensajes');
    const form = $('chat-form');
    const windowNote = $('chat-ventana');
    let signature = $('chat-messages-inner').dataset.firma;
    let refreshing = false;

    async function refresh() {
        if (document.hidden || refreshing) return;
        refreshing = true;
        try {
            const response = await fetch(`${box.dataset.url}&firma=${signature}`, { headers: { 'X-Requested-With': 'XMLHttpRequest' }, cache: 'no-store' });
            if (response.status !== 200) return; // 204: no hay nada nuevo
            const incoming = document.createElement('template');
            incoming.innerHTML = await response.text();
            const data = incoming.content.querySelector('#chat-messages-inner')?.dataset;
            if (!data) return;
            signature = data.firma;
            box.replaceChildren(incoming.content);

            // Si acaba de contestar, ya se le puede escribir
            const open = Boolean(data.abierta);
            form.hidden = !open;
            windowNote.querySelector('[data-si-abierta]').hidden = !open;
            windowNote.querySelector('[data-si-cerrada]').hidden = open;
            windowNote.querySelector('[data-hasta]').textContent = data.hasta;
            windowNote.classList.toggle('text-green-800', open);
            windowNote.classList.toggle('text-amber-800', !open);
        } catch (error) {
            // se reintenta en el siguiente ciclo
        } finally {
            refreshing = false;
        }
    }
    document.addEventListener('visibilitychange', refresh);
    setInterval(refresh, 5000);

    const button = form.querySelector('[type="submit"]');
    const showStatus = (text, color) => { $('chat-estado').textContent = text; $('chat-estado').style.color = color; };
    // Al preparar otro mensaje se quita el «Mensaje enviado.» del anterior: parecía que la foto nueva ya había salido
    form.addEventListener('input', () => { if (!button.disabled) showStatus('', ''); });

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (button.disabled) return;
        if (!form.elements.body.value.trim() && !form.elements.image.files.length) {
            showStatus('Escribe un mensaje o elige una foto.', '#b91c1c');
            return;
        }
        button.disabled = true;
        showStatus('Enviando…', '#475569');
        try {
            const response = await fetch(form.action, { method: 'POST', body: new FormData(form), headers: { 'X-Requested-With': 'XMLHttpRequest' } });
            if ([401, 419].includes(response.status)) throw new Error('La página ha caducado: recárgala y vuelve a enviarlo.');
            if (!response.ok) throw new Error((await response.json().catch(() => null))?.message || 'No se ha podido enviar.');
            form.reset();
            showStatus('Mensaje enviado.', '#166534');
            await refresh();
        } catch (error) {
            showStatus(error instanceof TypeError ? 'Sin conexión: no se ha enviado.' : error.message, '#b91c1c');
        } finally {
            button.disabled = false;
        }
    });
})();
</script>
