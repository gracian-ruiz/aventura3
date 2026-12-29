<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\User;
use App\Models\Bike;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class BikeController extends Controller
{
    /**
     * Mostrar lista de bicicletas.
     */
    public function index(Request $request)
    {
        $search = $request->input('search');

        $bikes = Bike::with('user')->buscar($search)->latest('id')->paginate(10);

        return view('bikes.index', compact('bikes', 'search'));
    }

    /**
     * Mostrar formulario de creación.
     */
    public function create()
    {
        $users = User::orderBy('name')->get(['id', 'name', 'telefono']);
        return view('bikes.create', compact('users'));
    }

    /**
     * Guardar una nueva bicicleta.
     */
    public function store(Request $request)
    {
        $datos = $request->validate(['user_id' => 'required|exists:users,id'] + Bike::reglas());

        try {
            Bike::create(['kilometros' => $request->kilometros ?? 0] + $datos);

            return redirect()->route('bikes.index')->with('success', '🚴‍♂️ Bicicleta añadida correctamente.');
        } catch (\Exception $e) {
            Log::error('Error al crear bicicleta', ['error' => $e->getMessage()]);
            return back()->withErrors(['error' => 'Error al guardar la bicicleta.'])->withInput();
        }
    }
    

    /**
     * Mostrar formulario de edición.
     */
    public function edit(Bike $bike)
    {
        $users = User::orderBy('name')->get(['id', 'name', 'telefono']);
        return view('bikes.edit', compact('bike', 'users'));
    }

    /**
     * Actualizar bicicleta.
     */
    public function update(Request $request, Bike $bike)
    {
        $datos = $request->validate(['user_id' => 'required|exists:users,id'] + Bike::reglas());

        try {
            $bike->update(['kilometros' => $request->kilometros ?? $bike->kilometros] + $datos);
        } catch (\Exception $e) {
            Log::error('Error al actualizar bicicleta', ['bike_id' => $bike->id, 'error' => $e->getMessage()]);
            return back()->withErrors(['error' => 'Error al actualizar la bicicleta.'])->withInput();
        }

        // 🔹 Redirigir según el parámetro 'redirect_to'
        $redirectTo = $request->input('redirect_to', 'bikes.index');

        if ($redirectTo === 'user.bikes') {
            return redirect()->route('users.bikes', $bike->user_id)->with('success', '🚴‍♂️ Bicicleta actualizada correctamente.');
        }

        return redirect()->route('bikes.index')->with('success', '🚴‍♂️ Bicicleta actualizada correctamente.');
    }
    

    /**
     * Eliminar bicicleta.
     */
    public function destroy(Request $request, Bike $bike)
    {
        $userId = $bike->user_id;

        // Sin la bici, sus órdenes abiertas dejarían de poder verse
        if ($abiertos = $bike->appointments()->whereIn('estado', Appointment::ABIERTAS)->count()) {
            return back()->with('error', "No se puede eliminar la {$bike->marca} {$bike->nombre}: tiene "
                . ($abiertos === 1 ? '1 presupuesto u orden sin terminar.' : "$abiertos presupuestos u órdenes sin terminar."));
        }

        try {
            $bike->delete();
        } catch (\Exception $e) {
            Log::error('Error al eliminar bicicleta', ['bike_id' => $bike->id, 'error' => $e->getMessage()]);
            return back()->withErrors(['error' => 'Error al eliminar la bicicleta.']);
        }

        // 🔹 Redirigir según el parámetro 'redirect_to'
        $redirectTo = $request->input('redirect_to', 'bikes.index');

        if ($redirectTo === 'user.bikes') {
            return redirect()->route('users.bikes', $userId)->with('success', '🗑️ Bicicleta eliminada.');
        }

        return redirect()->route('bikes.index')->with('success', '🗑️ Bicicleta eliminada.');
    }
}
