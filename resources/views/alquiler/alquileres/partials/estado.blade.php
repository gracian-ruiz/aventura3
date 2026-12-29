{{-- Etiquetas de estado de un alquiler. Recibe $alquiler. --}}
@if ($alquiler->sinDevolver())
    <span class="app-status app-status-danger">Sin devolver</span>
@endif
@if ($alquiler->fallo && $alquiler->estaAbierto())
    <span class="app-status app-status-warning">Problema de stock</span>
@endif
<span @class(['app-status',
    'app-status-success' => $alquiler->estado === 'activo',
    'app-status-info' => $alquiler->estado === 'reservado' && $alquiler->web,
    'app-status-danger' => $alquiler->estado === 'reservado' && ! $alquiler->web,
])>{{ ucfirst($alquiler->estado) }}</span>
