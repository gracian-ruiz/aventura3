{{-- Edición de una orden, común a las dos zonas. Recibe $zona ('appointments' | 'mecanico'). --}}
@include('presupuestos.partials.form', [
    'editando' => true,
    'esOrden' => true,
    'accion' => route($zona . '.updatedos', $presupuesto->id),
    'retorno' => [
        'return_page' => request('page'),
        'return_search' => request('search'),
        'return_filtro' => request('filtro'),
        'return_url' => $returnUrl,
    ],
    'cliente' => ['id' => $presupuesto->cliente_id, 'nombre' => $presupuesto->user_nombre ?? 'Cliente sin asignar', 'telefono' => $presupuesto->user_telefono],
    'talleristas' => $usuariosTaller,
    'valores' => [
        'bike_id' => $presupuesto->bike_id,
        'prioridad' => $presupuesto->prioridad,
        'calendario' => $presupuesto->calendario ? substr($presupuesto->calendario, 0, 10) : null,
        'idprograma' => $presupuesto->idprograma,
        'mecanicos' => json_decode($presupuesto->asignacion_taller ?? '[]', true) ?: [],
    ],
    'lineasGuardadas' => $presupuesto_items->map(fn ($item) => [
        'id' => (string) $item->componente_id,
        'minutos' => (int) $item->horas_trabajo,
        'mano' => (float) $item->total_precio,
        'material' => (float) $item->precio_material,
        'descuento' => (float) $item->descuento,
        'texto' => $item->texto,
    ]),
    'nombres' => ['mano' => 'precio', 'material' => 'precio_material', 'descuento' => 'descuento'],
    'mensajeCliente' => $presupuesto->descripcion_cliente,
])
