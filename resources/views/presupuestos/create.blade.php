@extends('layouts.app')

@section('content')
    @include('presupuestos.partials.form', [
        'editando' => false,
        'accion' => route('presupuestos.store'),
        'cliente' => ['id' => $user->id, 'nombre' => $user->name, 'telefono' => $user->telefono],
        'valores' => ['bike_id' => null, 'prioridad' => 'normal', 'calendario' => null, 'idprograma' => null, 'mecanicos' => []],
        'lineasGuardadas' => [],
        'nombres' => ['mano' => 'precios', 'material' => 'precio_materiales', 'descuento' => 'descuentos'],
        'mensajeCliente' => null,
    ])
@endsection
