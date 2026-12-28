@php
    $navItems = in_array(Auth::user()->role, ['admin', 'taller', 'mecanico'], true) ? [
        ['label' => 'Usuarios', 'icon' => 'users', 'route' => route('usuarios_alquiler.index'), 'active' => request()->routeIs('usuarios_alquiler.*')],
        ['label' => 'Material', 'icon' => 'box', 'route' => route('material.index'), 'active' => request()->routeIs('material.*')],
        ['label' => 'Alquileres activos', 'icon' => 'key', 'route' => route('alquileres.index'), 'active' => request()->routeIs('alquileres.*') && !request()->routeIs('alquileres.finalizado*')],
        ['label' => 'Finalizados', 'icon' => 'check', 'route' => route('alquileres.finalizado'), 'active' => request()->routeIs('alquileres.finalizado*')],
        ['label' => 'Calendario', 'icon' => 'calendar', 'route' => route('calendarioAlquiler'), 'active' => request()->routeIs('calendarioAlquiler')],
        ['label' => 'Formulario web', 'icon' => 'globe', 'route' => route('addbicismontaña'), 'active' => request()->routeIs('addbicismontaña')],
        ['label' => 'Mensajes', 'icon' => 'chat', 'route' => route('avisos.index'), 'active' => request()->routeIs('avisos.*')],
    ] : [];
@endphp

<x-app-nav :home="route('users.index')" :items="$navItems" show-bell
    :switch="['label' => 'Ir a Taller', 'icon' => 'wrench', 'route' => route('users.index')]" />
