<?php

namespace App\Http\Controllers;

use App\Models\Component;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ComponentController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->input('search');
        $perPage = $request->input('per_page', 10);

        if (!in_array((int) $perPage, [10, 50, 100, 200], true)) {
            $perPage = 10;
        }

        $components = Component::buscar($search)->latest('id')->paginate((int) $perPage)->appends(['search' => $search, 'per_page' => $perPage]);

        return view('components.index', compact('components', 'search', 'perPage'));
    }

    public function create()
    {
        return view('components.create');
    }

    private function validar(Request $request): array
    {
        $datos = $request->validate([
            'nombre' => 'required|string|max:255',
            'descripcion' => 'nullable|string|max:255',
            'fecha_preaviso' => 'nullable|integer|min:0|max:9999',
            'fecha_revision' => 'required|integer|min:1|max:9999',
            'hora_taller' => 'required|integer|min:0|max:9999',
            'precio' => 'required|numeric|min:0|max:99999',
            'orden' => 'nullable|integer|min:0|max:9999',
        ], [], [
            'fecha_preaviso' => 'preaviso',
            'fecha_revision' => 'intervalo de revisión',
            'hora_taller' => 'minutos de taller',
        ]);

        return [
            'fecha_preaviso' => $datos['fecha_preaviso'] ?? 0,
            'orden' => $datos['orden'] ?? 0,
            'enviar_mensaje' => $request->boolean('enviar_mensaje'),
        ] + $datos;
    }

    public function store(Request $request)
    {
        $validated = $this->validar($request);

        try {
            Component::create($validated);
        } catch (\Exception $e) {
            Log::error('Error al crear componente', ['error' => $e->getMessage()]);
            return back()->withErrors(['error' => 'Error al guardar el componente.'])->withInput();
        }

        return redirect()->route('components.index')->with('success', '✅ Componente creado correctamente.');
    }

    public function edit(Component $component)
    {
        return view('components.edit', compact('component'));
    }

    public function update(Request $request, Component $component)
    {
        $validated = $this->validar($request);

        try {
            $component->update($validated);
        } catch (\Exception $e) {
            Log::error('Error al actualizar componente', ['component_id' => $component->id, 'error' => $e->getMessage()]);
            return back()->withErrors(['error' => 'Error al actualizar el componente.'])->withInput();
        }

        return redirect()->route('components.index')->with('success', '✅ Componente actualizado correctamente.');
    }

    public function destroy(Component $component)
    {
        // Borrarlo quitaría esos trabajos de los presupuestos (y su precio) y las revisiones de las bicis
        $enTrabajos = DB::table('appointment_component')->where('componente_id', $component->id)->distinct()->count('appointment_id');
        $enRevisiones = $component->revisiones()->count();

        if ($enTrabajos || $enRevisiones) {
            return back()->with('error', "No se puede eliminar «{$component->nombre}»: está en $enTrabajos presupuestos u órdenes y en $enRevisiones revisiones. "
                . 'Si ya no lo usáis, ponle 0 en Orden y dejará de salir entre los habituales.');
        }

        try {
            $component->delete();
        } catch (\Exception $e) {
            Log::error('Error al eliminar componente', ['component_id' => $component->id, 'error' => $e->getMessage()]);
            return back()->withErrors(['error' => 'Error al eliminar el componente.']);
        }

        return redirect()->route('components.index')->with('success', '🗑️ Componente eliminado.');
    }
}
