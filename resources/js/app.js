import './bootstrap';

import Alpine from 'alpinejs';

window.Alpine = Alpine;

Alpine.start();

// Menú "Más" de los listados: se abre junto a su botón, hacia arriba si no hay sitio debajo
const openMenu = () => document.querySelector('.app-row-menu:popover-open');
document.addEventListener('beforetoggle', (event) => {
    const menu = event.target;
    if (event.newState !== 'open' || !menu.classList?.contains('app-row-menu')) return;
    const button = document.querySelector(`[popovertarget="${menu.id}"]`).getBoundingClientRect();
    const width = document.documentElement.clientWidth;
    const up = button.bottom > window.innerHeight * 0.6;
    menu.style.top = up ? 'auto' : `${button.bottom + 6}px`;
    menu.style.bottom = up ? `${window.innerHeight - button.top + 6}px` : 'auto';
    menu.style.right = `${Math.max(8, Math.min(width - button.right, width - 230))}px`;
}, true);
window.addEventListener('scroll', () => openMenu()?.hidePopover(), { passive: true });
window.addEventListener('resize', () => openMenu()?.hidePopover());
// Al salir de la página, para que no siga abierto al volver atrás
window.addEventListener('pagehide', () => openMenu()?.hidePopover());
// Con ratón se cierra solo al apartarse del menú y de su botón
let menuTimer = null;
document.addEventListener('pointerover', (event) => {
    if (event.pointerType !== 'mouse') return;
    const menu = openMenu();
    const inside = menu && (menu.contains(event.target) || event.target.closest(`[popovertarget="${menu.id}"]`));
    if (!menu || inside) {
        clearTimeout(menuTimer);
        menuTimer = null;
    } else {
        menuTimer ??= setTimeout(() => {
            menuTimer = null;
            if (menu.matches(':popover-open')) menu.hidePopover();
        }, 500);
    }
});

// Botones "Copiar": data-copiar="id del texto"
document.addEventListener('click', async (event) => {
    const button = event.target.closest('[data-copiar]');
    if (!button) return;
    const source = document.getElementById(button.dataset.copiar);
    const original = button.dataset.original ??= button.textContent;
    try {
        await navigator.clipboard.writeText(source.innerText);
        button.textContent = 'Copiado';
    } catch {
        // Sin permiso para copiar (p. ej. sin https): se deja seleccionado
        getSelection().selectAllChildren(source);
        button.textContent = 'Pulsa Ctrl+C';
    }
    setTimeout(() => { button.textContent = original; }, 2500);
});

// Enlaces que envían algo al cliente (data-envio): un doble clic no lo manda dos veces
document.addEventListener('click', (event) => {
    const link = event.target.closest('a[data-envio]');
    if (!link) return;
    if (link.dataset.enviado) {
        event.preventDefault();
        return;
    }
    link.dataset.enviado = '1';
    link.textContent = 'Enviando…';
});
window.addEventListener('pageshow', (event) => {
    // Al volver atrás con la página guardada, los enlaces vuelven a funcionar
    if (event.persisted && document.querySelector('a[data-enviado]')) location.reload();
});

// Un formulario que guarda algo no se envía dos veces por pulsar dos veces
document.addEventListener('submit', (event) => {
    const form = event.target;
    if (event.defaultPrevented || form.getAttribute('method')?.toLowerCase() !== 'post') return;
    if (form.dataset.enviando) {
        event.preventDefault();
        return;
    }
    form.dataset.enviando = '1';
    event.submitter?.setAttribute('aria-busy', 'true');
    // Si la página no cambia (una descarga, por ejemplo), se puede volver a usar
    setTimeout(() => liberar(form), 10000);
});
const liberar = (form) => {
    delete form.dataset.enviando;
    form.querySelectorAll('[aria-busy]').forEach((button) => button.removeAttribute('aria-busy'));
};
window.addEventListener('pageshow', () => document.querySelectorAll('form[data-enviando]').forEach(liberar));

// Fotos (data-reducir="id donde verlas"): se achican antes de subirlas, porque las del móvil pesan demasiado
const reducirFoto = async (file) => {
    const url = URL.createObjectURL(file);
    try {
        const img = new Image();
        img.src = url;
        await img.decode();
        const scale = Math.min(1, 1800 / Math.max(img.naturalWidth, img.naturalHeight));
        if (scale === 1 && file.size < 1000000 && /\/(jpeg|png|webp)$/.test(file.type)) return file;
        const canvas = document.createElement('canvas');
        canvas.width = Math.round(img.naturalWidth * scale);
        canvas.height = Math.round(img.naturalHeight * scale);
        const context = canvas.getContext('2d');
        context.fillStyle = '#fff';
        context.fillRect(0, 0, canvas.width, canvas.height);
        context.drawImage(img, 0, 0, canvas.width, canvas.height);
        const blob = await new Promise((resolve) => canvas.toBlob(resolve, 'image/jpeg', 0.85));
        return blob ? new File([blob], `${file.name.replace(/\.\w+$/, '')}.jpg`, { type: 'image/jpeg' }) : file;
    } catch {
        return file; // no es una foto que sepa leer este navegador: que decida el servidor
    } finally {
        URL.revokeObjectURL(url);
    }
};
document.addEventListener('change', async (event) => {
    const input = event.target;
    if (!input.matches?.('input[type="file"][data-reducir]')) return;
    const turn = input.dataset.turno = String(Number(input.dataset.turno || 0) + 1);
    const files = await Promise.all([...input.files].map(reducirFoto));
    if (input.dataset.turno !== turn) return; // se han elegido otras mientras tanto
    const data = new DataTransfer();
    files.forEach((file) => data.items.add(file));
    input.files = data.files;
    document.getElementById(input.dataset.reducir)?.replaceChildren(...files.map((file) => {
        const img = new Image();
        img.src = URL.createObjectURL(file);
        img.alt = file.name;
        img.className = 'app-photo-preview';
        return img;
    }));
});
document.addEventListener('reset', (event) => {
    event.target.querySelectorAll('[data-reducir]').forEach((input) => document.getElementById(input.dataset.reducir)?.replaceChildren());
});

// Cada pestaña del navegador con su nombre, para encontrarlas cuando hay varias abiertas
const title = document.querySelector('h1')?.textContent.trim().replace(/\s+/g, ' ');
if (title && !document.title.startsWith(title)) document.title = `${title} · ${document.title}`;
