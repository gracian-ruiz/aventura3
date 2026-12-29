{{-- Cabecera de todos los listados: título, botones a la derecha (acciones), buscador y filtros (contenido) --}}
@props([
    'titulo',
    'buscar',                                  // dirección a la que va el buscador
    'ayuda' => 'Buscar…',
    'lista',                                   // el listado paginado, para decir cuántos hay
    'nombres' => ['resultado', 'resultados'],
    'conservar' => [],                         // otros datos de la dirección que no se pierden al buscar
])
<div class="mb-4 flex flex-wrap items-center justify-between gap-3">
    <h1 class="app-title">{{ $titulo }}</h1>
    @isset($acciones)
        <div class="flex flex-wrap items-center gap-2">{{ $acciones }}</div>
    @endisset
</div>

<div class="app-toolbar">
    <div class="flex flex-col gap-3 xl:flex-row xl:items-center">
        <form method="GET" action="{{ $buscar }}" class="min-w-0 flex-1">
            @foreach (array_filter($conservar, fn ($valor) => filled($valor)) as $campo => $valor)
                <input type="hidden" name="{{ $campo }}" value="{{ $valor }}">
            @endforeach
            <div class="app-search-row">
                <input type="search" name="search" aria-label="Buscar" value="{{ request('search') }}" placeholder="{{ $ayuda }}" class="app-search-input">
                <button type="submit" class="app-btn app-btn-primary">Buscar</button>
            </div>
        </form>
        @if ($slot->isNotEmpty())
            <div class="flex flex-wrap items-center gap-x-6 gap-y-3">{{ $slot }}</div>
        @endif
    </div>
    <p class="mt-2 text-sm text-slate-600">
        @if ($lista->hasPages())
            Mostrando {{ $lista->count() }} de {{ $lista->total() }} {{ $nombres[1] }}
        @else
            {{ $lista->total() }} {{ $nombres[$lista->total() === 1 ? 0 : 1] }}
        @endif
    </p>
</div>
