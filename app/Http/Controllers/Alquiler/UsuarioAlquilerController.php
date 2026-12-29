<?php

namespace App\Http\Controllers\Alquiler;

use App\Http\Controllers\Controller;
use App\Models\UsuarioAlquiler;
use Illuminate\Http\Request;

class UsuarioAlquilerController extends Controller
{
    public function index(Request $request)
    {
        $usuariosAlquiler = UsuarioAlquiler::buscar($request->query('search'))
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        return view('alquiler.usuarios_alquiler.index', compact('usuariosAlquiler'));
    }

    public function create()
    {
        return view('alquiler.usuarios_alquiler.create');
    }

    public function store(Request $request)
    {
        $cliente = UsuarioAlquiler::create($this->validar($request));

        // Se crea un cliente para alquilarle algo: se sigue directamente con el alquiler
        return redirect()->route('alquiler.create', $cliente)->with('success', "{$cliente->nombre} guardado. Ahora elige las fechas y el material.");
    }

    public function edit(UsuarioAlquiler $usuario_alquiler)
    {
        return view('alquiler.usuarios_alquiler.edit', compact('usuario_alquiler'));
    }

    public function update(Request $request, UsuarioAlquiler $usuario_alquiler)
    {
        $usuario_alquiler->update($this->validar($request, $usuario_alquiler));

        return redirect()->route('usuarios_alquiler.index')->with('success', "{$usuario_alquiler->nombre} actualizado.");
    }

    public function destroy(UsuarioAlquiler $usuario_alquiler)
    {
        if ($veces = $usuario_alquiler->alquileres()->count()) {
            return back()->with('error', "{$usuario_alquiler->nombre} tiene $veces " . ($veces === 1 ? 'alquiler' : 'alquileres') . ' y no se puede eliminar.');
        }
        $usuario_alquiler->delete();

        return redirect()->route('usuarios_alquiler.index')->with('success', 'Usuario de alquiler eliminado.');
    }

    private function validar(Request $request, ?UsuarioAlquiler $cliente = null): array
    {
        $datos = $request->validate([
            'nombre' => 'required|string|max:255',
            'dni' => ['nullable', 'string', 'max:30', function ($campo, $dni, $falla) use ($cliente) {
                if (! UsuarioAlquiler::dniCompleto($dni)) {
                    return $falla('El DNI no está completo. Si no lo tienes a mano, déjalo vacío.');
                }
                $otro = UsuarioAlquiler::conDni($dni)->whereKeyNot($cliente?->id)->first();
                if ($otro) {
                    $falla("Ya hay un usuario con ese DNI: {$otro->nombre} ({$otro->telefono}).");
                }
            }],
            'telefono' => 'required|string|max:30',
            'email' => 'nullable|email|max:255',
            'direccion' => 'nullable|string|max:255',
        ]);
        $datos['dni'] = UsuarioAlquiler::limpiarDni($datos['dni'] ?? null) ?: null;

        return $datos;
    }
}
