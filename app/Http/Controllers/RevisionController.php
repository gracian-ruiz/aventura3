<?php

namespace App\Http\Controllers;

use App\Models\Bike;
use App\Models\Revision;
use App\Models\Component;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class RevisionController extends Controller
{
    /**
     * ✅ Mostrar todas las revisiones en general
     */
    public function allRevisions(Request $request)
    {
        $search = $request->input('search');

        $revisions = Revision::with('bike.user', 'componente')
            ->when($search, function ($query) use ($search) {
                return $query->buscar($search);
            })
            ->latest('id')
            ->paginate(10);

        return view('revisions.index', compact('revisions', 'search'));
    }

    /**
     * ✅ Mostrar todas las revisiones de una bicicleta en particular con búsqueda
     */
    public function index(Request $request, Bike $bike)
    {
        $search = $request->input('search');

        $revisions = $bike->revisions()
            ->with('bike', 'componente')
            ->when($search, function ($query) use ($search) {
                return $query->buscar($search);
            })
            ->latest('fecha_revision')
            ->latest('id')
            ->paginate(10);

        return view('revisions.index', compact('bike', 'revisions', 'search'));
    }

    /**
     * ✅ Formulario para añadir una revisión a una bicicleta
     */
    public function create(Bike $bike)
    {
        $componentes = Component::orderBy('nombre')->get(['id', 'nombre', 'fecha_revision']);

        return view('revisions.create', compact('bike', 'componentes'));
    }

    /**
     * ✅ Guardar una revisión por cada componente elegido
     */
    public function store(Request $request, Bike $bike)
    {
        $datos = $request->validate([
            'componentes' => 'required|array',
            'componentes.*' => 'required|distinct|exists:components,id',
            'fecha_revision' => 'required|date',
            'descripcion' => 'required|string|max:1000',
            'tipo_fecha' => 'required|in:fija,opcional',
            'proxima_revision' => 'nullable|required_if:tipo_fecha,opcional|date|after_or_equal:fecha_revision',
        ], [
            'componentes.required' => 'Elige al menos un componente.',
            'proxima_revision.required_if' => 'Pon la fecha de la próxima revisión.',
        ], ['componentes.*' => 'componente']);

        try {
            DB::transaction(function () use ($datos, $bike) {
                foreach (Component::findMany($datos['componentes']) as $componente) {
                    // «Según componente»: su intervalo de revisión, que se guarda en días
                    $proxima = $datos['tipo_fecha'] === 'opcional'
                        ? $datos['proxima_revision']
                        : ($componente->fecha_revision ? Carbon::parse($datos['fecha_revision'])->addDays($componente->fecha_revision) : null);

                    $bike->revisions()->create([
                        'componente_id' => $componente->id,
                        'fecha_revision' => $datos['fecha_revision'],
                        'descripcion' => $datos['descripcion'],
                        'proxima_revision' => $proxima,
                    ]);
                }
            });
        } catch (\Exception $e) {
            Log::error('Error al crear revisión', ['bike_id' => $bike->id, 'error' => $e->getMessage()]);
            return back()->withErrors(['error' => 'Error al guardar la revisión.'])->withInput();
        }

        return $this->volver($request, $bike)->with('success', count($datos['componentes']) === 1
            ? '✅ Revisión añadida correctamente.'
            : '✅ Se han añadido ' . count($datos['componentes']) . ' revisiones.');
    }

    /** Al listado de la bici, recordando si se había llegado desde la ficha del cliente */
    private function volver(Request $request, Bike $bike)
    {
        return redirect()->route('bikes.revisions.index', array_filter(['bike' => $bike->id, 'from' => $request->input('from')]));
    }

    /**
     * ✅ Mostrar formulario de edición de una revisión
     */
    public function edit(Bike $bike, Revision $revision)
    {
        $componentes = Component::orderBy('nombre')->get(['id', 'nombre']);

        return view('revisions.edit', compact('bike', 'revision', 'componentes'));
    }

    /**
     * ✅ Actualizar revisión
     */
    public function update(Request $request, Bike $bike, Revision $revision)
    {
        $datos = $request->validate([
            'componente_id' => 'required|exists:components,id',
            'fecha_revision' => 'required|date',
            'descripcion' => 'required|string|max:1000',
            'proxima_revision' => 'nullable|date|after_or_equal:fecha_revision',
        ]);

        try {
            $revision->update($datos);
        } catch (\Exception $e) {
            Log::error('Error al actualizar revisión', ['revision_id' => $revision->id, 'error' => $e->getMessage()]);
            return back()->withErrors(['error' => 'Error al actualizar la revisión.'])->withInput();
        }

        return $this->volver($request, $bike)->with('success', '✅ Revisión actualizada correctamente.');
    }

    /**
     * ✅ Eliminar una revisión
     */
    public function destroy(Request $request, Bike $bike, Revision $revision)
    {
        try {
            $revision->delete();
        } catch (\Exception $e) {
            Log::error('Error al eliminar revisión', ['revision_id' => $revision->id, 'error' => $e->getMessage()]);
            return back()->withErrors(['error' => 'Error al eliminar la revisión.']);
        }

        return $this->volver($request, $bike)->with('success', '🗑️ Revisión eliminada.');
    }
}
