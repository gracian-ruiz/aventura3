@php
    $navItems = Auth::user()->role === 'user2' ? [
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
    ] : [];
@endphp

<x-app-nav :home="Auth::user()->role === 'user2' ? route('users.index') : route('cliente.perfil')" :items="$navItems" />
