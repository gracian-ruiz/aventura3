<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Http\Request;

/**
 * Trabajos del formulario de presupuestos y órdenes (presupuestos/partials/form).
 * $campos son los nombres de los campos de precio, que cambian entre crear y editar.
 */
trait LeeTrabajos
{
    protected function reglasTrabajos(array $campos): array
    {
        return [
            'componentes' => 'nullable|array',
            'componentes.*' => 'required|exists:components,id',
            'horas_trabajo' => 'nullable|array',
            'horas_trabajo.*' => 'nullable|integer|min:0|max:99999',
            $campos['mano'] => 'nullable|array',
            $campos['mano'] . '.*' => 'nullable|numeric|min:0|max:99999',
            $campos['material'] => 'nullable|array',
            $campos['material'] . '.*' => 'nullable|numeric|min:0|max:99999',
            $campos['descuento'] => 'nullable|array',
            $campos['descuento'] . '.*' => 'nullable|numeric|min:0|max:100',
            'textos' => 'nullable|array',
            'textos.*' => 'nullable|string|max:255',
            'prioridad' => 'nullable|in:normal,urgente,premium',
            'calendario' => 'nullable|date',
            'idprograma' => 'nullable|string|max:255',
            'asignacion_taller' => 'nullable|array',
            'asignacion_taller.*' => 'exists:users,id',
        ];
    }

    /** Nombres con los que se explican los errores: «El campo minutos debe ser…» */
    protected function nombresTrabajos(array $campos): array
    {
        return [
            'bike_id' => 'bicicleta',
            'componentes' => 'trabajos',
            'componentes.*' => 'trabajo',
            'horas_trabajo.*' => 'minutos',
            $campos['mano'] . '.*' => 'mano de obra',
            $campos['material'] . '.*' => 'material',
            $campos['descuento'] . '.*' => 'descuento',
            'textos.*' => 'descripción',
            'calendario' => 'fecha en el calendario',
            'idprograma' => 'ID Programa',
            'asignacion_taller.*' => 'mecánico',
        ];
    }

    /** Listos para Appointment::guardarTrabajos() */
    protected function leerTrabajos(Request $request, array $campos): array
    {
        return collect($request->input('componentes'))->map(fn ($id, $i) => [
            'componente_id' => (int) $id,
            'horas_trabajo' => (int) $request->input("horas_trabajo.$i"),
            'total_precio' => round((float) $request->input("{$campos['mano']}.$i"), 2),
            'precio_material' => round((float) $request->input("{$campos['material']}.$i"), 2),
            'descuento' => round((float) $request->input("{$campos['descuento']}.$i"), 2),
            'texto' => (string) $request->input("textos.$i"),
        ])->values()->all();
    }
}
