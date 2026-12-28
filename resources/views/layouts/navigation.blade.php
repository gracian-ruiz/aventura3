@php
    $navItems = in_array(Auth::user()->role, ['admin', 'taller', 'mecanico'], true) ? [
        ['label' => 'Usuarios', 'icon' => 'users', 'route' => route('users.index'), 'active' => request()->routeIs('users.*')],
        ['label' => 'Presupuestos', 'icon' => 'file', 'route' => route('presupuestos.index'), 'active' => request()->routeIs('presupuestos.*')],
        ['label' => 'Taller', 'icon' => 'wrench', 'children' => [
            ['label' => 'Orden de taller', 'route' => route('appointments.index'), 'active' => request()->routeIs('appointments.*') && !request()->routeIs('appointments.historico*')],
            ['label' => 'Orden taller asignado', 'route' => route('mecanico.index'), 'active' => request()->routeIs('mecanico.*')],
            ['label' => 'Revisiones', 'route' => route('revisions.index'), 'active' => request()->routeIs('revisions.*', 'bikes.revisions.*')],
            ['label' => 'Histórico', 'route' => route('appointments.historico'), 'active' => request()->routeIs('appointments.historico*')],
        ]],
        ['label' => 'Calendarios', 'icon' => 'calendar', 'children' => [
            ['label' => 'Calendario manual', 'route' => route('calendario-citas'), 'active' => request()->routeIs('calendario-citas')],
            ['label' => 'Calendario automático', 'route' => route('calendario-asignado'), 'active' => request()->routeIs('calendario-asignado')],
        ]],
        ['label' => 'Bicicletas', 'icon' => 'bike', 'route' => route('bikes.index'), 'active' => request()->routeIs('bikes.*') && !request()->routeIs('bikes.revisions.*')],
        ['label' => 'Componentes', 'icon' => 'box', 'route' => route('components.index'), 'active' => request()->routeIs('components.*')],
        ['label' => 'WhatsApp', 'icon' => 'chat', 'route' => route('whatsapp.index'), 'active' => request()->routeIs('whatsapp.*'), 'dot' => !empty($hasUnreadWhatsApp)],
    ] : [];
@endphp

<x-app-nav :home="route('users.index')" :items="$navItems" show-bell
    :switch="['label' => 'Ir a Alquiler', 'icon' => 'key', 'route' => route('usuarios_alquiler.index')]" />

<script>
document.addEventListener('DOMContentLoaded', function () {
    const dots = document.querySelectorAll('[data-whatsapp-unread-dot]');

    if (!dots.length) {
        return;
    }

    const endpoint = "{{ route('whatsapp.unread-status') }}";

    const applyState = function (hasUnread) {
        dots.forEach((node) => {
            node.classList.toggle('hidden', !hasUnread);
        });
    };

    const refreshUnreadStatus = async function () {
        if (document.hidden) {
            return;
        }

        try {
            const url = new URL(endpoint, window.location.origin);
            url.searchParams.set('_t', Date.now().toString());

            const response = await fetch(url.toString(), {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                },
                cache: 'no-store',
            });

            if (!response.ok) {
                return;
            }

            const data = await response.json();
            applyState(!!data.has_unread);
        } catch (error) {
            // silencio: se reintenta en el siguiente ciclo
        }
    };

    // Al cargar, el menú ya trae el aviso puesto
    document.addEventListener('visibilitychange', refreshUnreadStatus);
    setInterval(refreshUnreadStatus, 30000);
});
</script>
