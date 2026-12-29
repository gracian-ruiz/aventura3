{{-- Título, buscador y filtros de Órdenes y de Mecánico. Recibe $zona (appointments o mecanico). --}}
<x-cabecera titulo="Órdenes pendientes para reparar" :buscar="route($zona . '.index')" :lista="$appointments" :nombres="['orden', 'órdenes']"
    :conservar="['filtro' => request('filtro', 'todos')]" ayuda="Buscar por cliente, teléfono, bicicleta, trabajo o ID…">
    <div class="flex flex-wrap gap-2">
        @foreach (['todos' => 'Todos', 'proceso' => 'En proceso', 'incidencia' => 'Incidencias', 'sin-hacer' => 'Sin hacer', 'premium' => 'Premium'] as $filtro => $texto)
            @php $activo = request('filtro', 'todos') === $filtro; @endphp
            <a href="{{ route($zona . '.index', ['filtro' => $filtro, 'search' => request('search')]) }}" @class(['app-filter', 'app-filter-active' => $activo]) @if ($activo) aria-current="true" @endif>{{ $texto }}</a>
        @endforeach
    </div>
</x-cabecera>
