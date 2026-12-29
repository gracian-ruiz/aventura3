<?php

namespace App\Http\Controllers\Alquiler;

use App\Http\Controllers\Controller;
use App\Models\Material;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MaterialController extends Controller
{
    public function index(Request $request)
    {
        $materials = Material::with('alquileresEnCurso')
            ->buscar($request->query('search'))
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        return view('alquiler.material.index', compact('materials'));
    }

    public function create()
    {
        return view('alquiler.material.create');
    }

    public function store(Request $request)
    {
        $material = Material::create($this->validar($request));

        return redirect()->route('material.index')->with('success', "{$material->nombre_completo} añadido.");
    }

    public function edit(Material $material)
    {
        return view('alquiler.material.edit', compact('material'));
    }

    public function update(Request $request, Material $material)
    {
        $datos = $this->validar($request, $material);

        // Los precios del material solo los cambia un administrador
        if (!$request->user()->isAdmin()) {
            unset($datos['precio_dia'], $datos['amortizacion'], $datos['reserva_precio']);
        }

        $material->update($datos);

        return redirect()->route('material.index')->with('success', "{$material->nombre_completo} actualizado.");
    }

    public function destroy(Material $material)
    {
        // Al borrarlo desaparecería también de los alquileres en los que ha salido
        if ($veces = $material->alquileres()->count()) {
            return back()->with('error', "{$material->nombre_completo} aparece en $veces " . ($veces === 1 ? 'alquiler' : 'alquileres') . ' y no se puede eliminar. Para dejar de alquilarlo, edítalo y ponlo en mantenimiento.');
        }
        $material->delete();

        return redirect()->route('material.index')->with('success', 'Material eliminado.');
    }

    private function validar(Request $request, ?Material $material = null): array
    {
        $datos = $request->validate([
            'tipo' => ['required', Rule::in(array_filter([...array_keys(Material::TIPOS), $material?->tipo]))],
            'nombre' => 'required|string|max:255',
            'talla' => 'nullable|string|max:20',
            'estado' => ['required', Rule::in(array_keys(Material::ESTADOS))],
            'descripcion' => 'nullable|string|max:5000',
            'precio_dia' => 'required|numeric|min:0|max:99999',
            'amortizacion' => 'nullable|numeric|min:0|max:9999999',
            'reserva_precio' => 'nullable|numeric|min:0|max:99999',
        ], [], ['precio_dia' => 'precio por día', 'amortizacion' => 'amortización', 'reserva_precio' => 'reserva por día']);

        // La web busca por la talla exacta: "m " o "m" cuentan como M
        $datos['talla'] = filled($datos['talla'] ?? null) ? mb_strtoupper(trim($datos['talla'])) : null;
        $datos['amortizacion'] ??= $material->amortizacion ?? 0;

        return $datos;
    }
}
