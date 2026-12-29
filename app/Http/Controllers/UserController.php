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
    
        // Los últimos primero: así el que se acaba de crear sale arriba
        $users = User::with('bikes')->buscar($search)->latest('id')->paginate(10);
    
        return view('users.index', compact('users', 'search'));
    }
    
    public function create()
    {
        return view('users.create');
    }

    public function store(UserRequest $request)
    {
        try {
            $user = User::create([
                'name' => $request->name,
                'email' => $request->email,
                'telefono' => $request->telefono,
                'dni' => $request->dni,
                // Sin contraseña, el cliente no puede entrar hasta que cree la suya
                'password' => Hash::make($request->password ?: Str::random(40)),
                'role' => $request->role,
            ]);
        } catch (\Exception $e) {
            Log::error('Error al crear usuario', ['error' => $e->getMessage()]);
            return back()->withErrors(['error' => 'Hubo un problema al crear el usuario.'])->withInput();
        }

        // Lo siguiente con un cliente nuevo es casi siempre añadir su bici
        return $user->esPersonal()
            ? redirect()->route('users.index')->with('success', 'Usuario creado correctamente.')
            : redirect()->route('users.bikes', $user)->with('success', 'Usuario creado. Ahora puedes añadir su bicicleta.');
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
                // Nadie se cambia su propio rol: un administrador podría quedarse sin acceso
                'role' => auth()->user()->isAdmin() && $user->isNot(auth()->user()) ? $request->role : $user->role,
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
        if ($user->is(auth()->user())) {
            return back()->with('error', 'No puedes eliminar tu propia cuenta.');
        }

        // Sin cliente ni bici, sus órdenes abiertas dejarían de poder verse
        if ($abiertos = $user->trabajosAbiertos()->count()) {
            return back()->with('error', "No se puede eliminar a {$user->name}: tiene "
                . ($abiertos === 1 ? '1 presupuesto u orden sin terminar.' : "$abiertos presupuestos u órdenes sin terminar."));
        }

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
        $bikes = $user->bikes()->latest('id')->paginate(10);
        return view('users.bikes', compact('user', 'bikes'));
    }

    /**
     * Guardar una nueva bicicleta para un usuario específico
     */
    public function storeBike(Request $request, User $user)
    {
        $datos = $request->validate(Bike::reglas());

        $user->bikes()->create(['kilometros' => $request->kilometros ?? 0] + $datos);

        return redirect()->route('users.bikes', $user->id)
            ->with('success', '🚴‍♂️ Bicicleta añadida correctamente.');
    }
}
