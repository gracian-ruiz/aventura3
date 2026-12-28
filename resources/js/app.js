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
