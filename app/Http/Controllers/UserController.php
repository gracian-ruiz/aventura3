<?php

namespace App\Http\Controllers;
use Yajra\DataTables\DataTables;

use App\Models\User;
use App\Models\Bike;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use App\Http\Requests\UserRequest;

class UserController extends Controller
{    
    public function getUsers(Request $request)
    {
        if ($request->ajax()) {
            $users = User::query();
            return DataTables::of($users)->make(true);
        }

        return response()->json(['error' => 'No autorizado'], 403);
    }

    public function index(Request $request)
    {
        $search = $request->input('search');
    
        $users = User::with('bikes')
            ->when($search, function ($query) use ($search) {
                return $query->where(function ($q) use ($search) {
                    $q->where('name', 'LIKE', "%{$search}%")
                      ->orWhere('email', 'LIKE', "%{$search}%")
                      ->orWhere('telefono', 'LIKE', "%{$search}%"); // <-- Nuevo filtro por teléfono
                });
            })
            ->paginate(10);
    
        return view('users.index', compact('users', 'search'));
    }
    
    public function create()
    {
        return view('users.create');
    }

    public function store(UserRequest $request)
    {
        try {
            User::create([
                'name' => $request->name,
                'email' => $request->email,
                'telefono' => $request->telefono,
                'dni' => $request->dni,
                'password' => Hash::make($request->password),
                'role' => $request->role,
            ]);
    
            return redirect()->route('users.index')->with('success', 'Usuario creado correctamente.');
        } catch (\Exception $e) {
            return back()->withErrors(['error' => 'Hubo un problema al crear el usuario: ' . $e->getMessage()])
                         ->withInput();
        }
    }
    
    /** Las cuentas del personal solo las gestiona un administrador */
    private function protegerPersonal(User $user): void
    {
        abort_if($user->esPersonal() && !auth()->user()->isAdmin(), 403, 'Solo un administrador puede modificar las cuentas del personal.');
    }

    public function edit(User $user)
    {
        $this->protegerPersonal($user);

        return view('users.edit', compact('user'));
    }

    public function update(UserRequest $request, User $user)
    {
        $this->protegerPersonal($user);

        try {
            $user->fill([
                'name' => $request->name,
                'email' => $request->email,
                'telefono' => $request->telefono,
                'dni' => $request->dni,
                'role' => auth()->user()->isAdmin() ? $request->role : $user->role,
            ]);

            // La contraseña solo cambia si se ha escrito una nueva
            if ($request->filled('password')) {
                $user->password = Hash::make($request->password);
                $user->setRememberToken(Str::random(60));
            }

            $user->save();
        } catch (\Exception $e) {
            Log::error('Error al actualizar usuario', ['user_id' => $user->id, 'error' => $e->getMessage()]);
            return back()->withErrors(['error' => 'Error al actualizar el usuario.'])->withInput();
        }

        return redirect()->route('users.index')->with('success', 'Usuario actualizado correctamente.');
    }

    public function destroy(User $user)
    {
        try {
            $user->delete();
        } catch (\Exception $e) {
            Log::error('Error al eliminar usuario', ['user_id' => $user->id, 'error' => $e->getMessage()]);
            return back()->withErrors(['error' => 'Error al eliminar el usuario.']);
        }

        return redirect()->route('users.index')->with('success', 'Usuario eliminado correctamente.');
    }

    /**
     * Mostrar las bicicletas de un usuario específico
     */
    public function userBikes(User $user)
    {
        $bikes = $user->bikes()->paginate(10);
        return view('users.bikes', compact('user', 'bikes'));
    }

    /**
     * Guardar una nueva bicicleta para un usuario específico
     */
    public function storeBike(Request $request, User $user)
    {
        $request->validate([
            'nombre' => 'required|string|max:255',
            'marca' => 'required|string|max:255',
            'anio_modelo' => 'required|integer|min:1900|max:' . date('Y'),
            'kilometros' => 'nullable|integer|min:0',
            'color' => 'nullable|string|max:100',
        ]);

        Bike::create([
            'user_id' => $user->id,
            'nombre' => $request->nombre,
            'marca' => $request->marca,
            'anio_modelo' => $request->anio_modelo,
            'kilometros' => $request->kilometros,
            'color' => $request->color,
        ]);

        return redirect()->route('users.bikes', $user->id)
            ->with('success', '🚴‍♂️ Bicicleta añadida correctamente.');
    }
}
