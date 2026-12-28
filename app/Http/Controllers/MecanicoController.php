<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\User;
use Illuminate\Http\Request;

class MecanicoController extends OrdenController
{
    protected function zona(): string
    {
        return 'mecanico';
    }

    protected function urlListado(): string
    {
        return '/mecanico';
    }

    public function index(Request $request)
    {
        $userId = auth()->user()->id;
        $search = $request->input('search');
        $filtro = $request->input('filtro', 'todos'); // Por defecto 'todos'

        // 🔄 Recalcular antes de mostrar la vista
        $this->recalcularFechasAsignadas();

        // 🔹 Base de la consulta con relaciones
        $query = Appointment::with('bike.user', 'componentes')
            ->where(function ($query) use ($userId) {
                if (auth()->user()->isAdmin()) {
                    // Los administradores ven las órdenes de todos los mecánicos
                    $query->whereNotNull('asignacion_taller')
                        ->where('asignacion_taller', '!=', '[]');
                } else {
                    // Solo los que contienen el ID del mecánico actual
                    $query->whereJsonContains('asignacion_taller', (string) $userId);
                }
            });

        // 🔹 Filtros personalizados
        switch ($filtro) {
            case 'proceso':
                $query->where('descripcion_problema', '=', null)
                    ->where('estado', 'en proceso');
                break;

            case 'sin-hacer':
                $query->where('estado', 'pendiente');
                break;

            case 'premium':
                $query->where('prioridad', 'premium')
                    ->where('estado', 'en proceso');
                break;

            case 'incidencia':
                $query->whereNotNull('descripcion_problema')
                    ->where('descripcion_problema', '!=', '')
                    ->whereIn('estado', ['en proceso', 'pendiente']);
                break;

            default: // 🔸 "Todos"
                $query->whereIn('estado', ['pendiente', 'en proceso'])
                    ->orderByRaw("
                        CASE
                            WHEN estado = 'en proceso' THEN 1
                            WHEN estado = 'pendiente' THEN 2
                            ELSE 3
                        END
                    ");
                break;
        }

        // 🔍 Buscador
        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->whereHas('bike', function ($q2) use ($search) {
                    $q2->where('nombre', 'like', "%{$search}%")
                        ->orWhere('marca', 'like', "%{$search}%")
                        ->orWhereHas('user', function ($qq) use ($search) {
                            $qq->where('name', 'like', "%{$search}%");
                        });
                })
                ->orWhere('idprograma', 'like', "%{$search}%");
            });
        }

        // 🔹 Orden por prioridad y fecha (igual que appointments.index)
        $query->orderByRaw("
            CASE
                WHEN prioridad = 'premium' THEN 0
                WHEN prioridad = 'urgente' THEN 1
                WHEN prioridad = 'normal' THEN 2
                ELSE 3
            END
        ")->orderBy('fecha_asignada', 'asc');

        // 🔹 Paginar
        $appointments = $query->paginate(8)->appends([
            'search' => $search,
            'filtro' => $filtro,
        ]);

        // 🔹 Mecánicos asignados a cada orden
        $asignados = fn ($appointment) => is_array($appointment->asignacion_taller)
            ? $appointment->asignacion_taller
            : (json_decode($appointment->asignacion_taller ?? '[]', true) ?: []);
        $mecanicos = User::whereIn('id', $appointments->flatMap($asignados)->unique())->get()->keyBy('id');

        foreach ($appointments as $appointment) {
            $appointment->usuarios_asignados = $mecanicos->only($asignados($appointment))->values();
        }

        return view('mecanico.index', compact('appointments', 'search', 'filtro'));
    }
}
