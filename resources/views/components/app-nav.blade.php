@props([
    'home',
    'items' => [],      // ['label', 'icon', 'route', 'active' => bool, 'dot' => bool] o con 'children' => [...]
    'switch' => null,   // ['label', 'icon', 'route'] acceso a la otra zona (Taller / Alquiler)
    'showBell' => false,
])

@php
    $icons = [
        'users' => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0113 0M16 4.8a3.5 3.5 0 010 6.4M18 14.2a6.5 6.5 0 013.5 5.8"/>',
        'file' => '<path d="M14 3H7a2 2 0 00-2 2v14a2 2 0 002 2h10a2 2 0 002-2V8l-5-5zM14 3v5h5M9 13h6M9 17h6"/>',
        'wrench' => '<path d="M14.7 6.3a4 4 0 00-5.4 5L3.5 17.1a2 2 0 002.8 2.8l5.8-5.8a4 4 0 005-5.4l-2.5 2.5-2.4-2.4 2.5-2.5z"/>',
        'calendar' => '<rect x="4" y="5" width="16" height="16" rx="2"/><path d="M8 3v4M16 3v4M4 10h16"/>',
        'bike' => '<circle cx="5.5" cy="16.5" r="3.5"/><circle cx="18.5" cy="16.5" r="3.5"/><path d="M5.5 16.5L9 9h6l3.5 7.5M9 9l3.5 7.5L15 9M5.5 16.5h7M7.5 9H10M15 9l-1-3h2.5"/>',
        'box' => '<path d="M12 3l8 4.5v9L12 21l-8-4.5v-9L12 3zM4 7.5l8 4.5 8-4.5M12 12v9"/>',
        'chat' => '<path d="M4 20l1.3-4A8 8 0 1112 20a8 8 0 01-3.8-1L4 20z"/>',
        'check' => '<circle cx="12" cy="12" r="9"/><path d="M8 12.5l2.5 2.5L16 9.5"/>',
        'globe' => '<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3a14 14 0 010 18M12 3a14 14 0 000 18"/>',
        'key' => '<circle cx="8" cy="15" r="4"/><path d="M11 12l8-8M16 7l3 3"/>',
        'logout' => '<path d="M15 4H6a2 2 0 00-2 2v12a2 2 0 002 2h9M10 12h11M17 8l4 4-4 4"/>',
    ];
    $icon = fn ($name) => new \Illuminate\Support\HtmlString(
        '<svg class="app-nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ($icons[$name] ?? '') . '</svg>'
    );
    $chevron = new \Illuminate\Support\HtmlString(
        '<svg class="app-nav-chevron" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 8l4 4 4-4"/></svg>'
    );
    $user = Auth::user();
    $alerts = $showBell ? (int) ($notificaciones ?? 0) : 0;
@endphp

<nav class="app-nav" aria-label="Menú principal" data-app-nav>
    <div class="app-nav-shell">
        <a href="{{ $home }}" class="app-nav-logo" aria-label="Inicio">
            <x-application-logo />
        </a>

        {{-- Escritorio --}}
        <div class="app-nav-main">
            @foreach ($items as $item)
                @if (!empty($item['children']))
                    @php $groupActive = collect($item['children'])->contains('active', true); @endphp
                    <div class="app-nav-group">
                        <button type="button" class="app-nav-item {{ $groupActive ? 'app-nav-item-active' : '' }}"
                            data-nav-toggle="nav-menu-{{ $loop->index }}" aria-controls="nav-menu-{{ $loop->index }}" aria-expanded="false">
                            {{ $icon($item['icon']) }}<span>{{ $item['label'] }}</span>{{ $chevron }}
                        </button>
                        <div class="app-nav-menu" id="nav-menu-{{ $loop->index }}" hidden>
                            @foreach ($item['children'] as $child)
                                <a href="{{ $child['route'] }}" @if ($child['active']) aria-current="page" @endif
                                    class="app-nav-menu-item {{ $child['active'] ? 'app-nav-menu-item-active' : '' }}">{{ $child['label'] }}</a>
                            @endforeach
                        </div>
                    </div>
                @else
                    <a href="{{ $item['route'] }}" @if ($item['active']) aria-current="page" @endif
                        class="app-nav-item {{ $item['active'] ? 'app-nav-item-active' : '' }}">
                        {{ $icon($item['icon']) }}<span>{{ $item['label'] }}</span>
                        @isset($item['dot'])
                            <span data-whatsapp-unread-dot class="app-nav-dot {{ $item['dot'] ? '' : 'hidden' }}" title="Hay mensajes sin leer"></span>
                        @endisset
                    </a>
                @endif
            @endforeach
        </div>

        <div class="app-nav-side">
            @if ($showBell)
                <a href="{{ route('alquileres.index') }}" class="app-nav-round" title="Alquileres pendientes"
                    aria-label="Alquileres pendientes: {{ $alerts }}">
                    <svg class="app-nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9a6 6 0 0112 0v4l2 4H4l2-4V9zM10 20a2 2 0 004 0"/></svg>
                    @if ($alerts > 0)
                        <span class="app-nav-count">{{ $alerts > 99 ? '99+' : $alerts }}</span>
                    @endif
                </a>
            @endif

            <div class="app-nav-group app-nav-desktop">
                <button type="button" class="app-nav-user" data-nav-toggle="nav-menu-user" aria-controls="nav-menu-user" aria-expanded="false">
                    <span class="app-nav-avatar">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>
                    <span class="app-nav-user-name">{{ $user->name }}</span>{{ $chevron }}
                </button>
                <div class="app-nav-menu app-nav-menu-right" id="nav-menu-user" hidden>
                    @if ($switch)
                        <a href="{{ $switch['route'] }}" class="app-nav-menu-item">{{ $icon($switch['icon']) }}{{ $switch['label'] }}</a>
                    @endif
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="app-nav-menu-item app-nav-logout">{{ $icon('logout') }}Cerrar sesión</button>
                    </form>
                </div>
            </div>

            <button type="button" class="app-nav-round app-nav-burger" data-nav-toggle="nav-mobile" aria-controls="nav-mobile" aria-expanded="false" aria-label="Abrir o cerrar menú">
                <svg class="app-nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                    <path class="app-nav-burger-open" d="M4 6h16M4 12h16M4 18h16"/>
                    <path class="app-nav-burger-close" d="M6 6l12 12M18 6L6 18"/>
                </svg>
            </button>
        </div>
    </div>

    {{-- Móvil y tablet --}}
    <div class="app-nav-mobile" id="nav-mobile" hidden>
        @foreach ($items as $item)
            @if (!empty($item['children']))
                <div class="app-nav-mobile-title">{{ $item['label'] }}</div>
            @endif
            @foreach ($item['children'] ?? [$item] as $link)
                <a href="{{ $link['route'] }}" @if ($link['active']) aria-current="page" @endif
                    class="app-nav-menu-item {{ $link['active'] ? 'app-nav-menu-item-active' : '' }}">
                    {{ $icon($link['icon'] ?? $item['icon']) }}<span>{{ $link['label'] }}</span>
                    @isset($link['dot'])
                        <span data-whatsapp-unread-dot class="app-nav-dot {{ $link['dot'] ? '' : 'hidden' }}" title="Hay mensajes sin leer"></span>
                    @endisset
                </a>
            @endforeach
        @endforeach

        <div class="app-nav-mobile-user">
            <strong>{{ $user->name }}</strong>
            <small>{{ $user->email }}</small>
        </div>
        @if ($switch)
            <a href="{{ $switch['route'] }}" class="app-nav-menu-item">{{ $icon($switch['icon']) }}{{ $switch['label'] }}</a>
        @endif
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="app-nav-menu-item app-nav-logout">{{ $icon('logout') }}Cerrar sesión</button>
        </form>
    </div>
</nav>

<script>
(function () {
    const nav = document.querySelector('[data-app-nav]');
    const toggles = nav.querySelectorAll('[data-nav-toggle]');
    const setOpen = (button, open) => {
        button.setAttribute('aria-expanded', open ? 'true' : 'false');
        document.getElementById(button.dataset.navToggle).hidden = !open;
    };
    const closeAll = (except) => toggles.forEach((button) => button !== except && setOpen(button, false));

    toggles.forEach((button) => button.addEventListener('click', () => {
        closeAll(button);
        setOpen(button, button.getAttribute('aria-expanded') !== 'true');
    }));
    document.addEventListener('click', (event) => {
        if (!nav.contains(event.target)) closeAll();
    });
    document.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape') return;
        const opened = nav.querySelector('[data-nav-toggle][aria-expanded="true"]');
        closeAll();
        if (opened) opened.focus();
    });
})();
</script>
