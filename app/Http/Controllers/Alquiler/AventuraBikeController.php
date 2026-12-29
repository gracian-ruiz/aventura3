<?php

namespace App\Http\Controllers\Alquiler;

use App\Http\Controllers\Controller;
use App\Mail\ReservaAlquilerMail;
use App\Models\Alquiler;
use App\Models\Material;
use App\Models\UsuarioAlquiler;
use App\Models\UsuarioAlquilerFoto;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AventuraBikeController extends Controller
{
    /** Formulario de reserva como página propia, en español o inglés */
    public function bicismontaña()
    {
        return view('alquiler.aventurabike.montana', ['alquilerFormToken' => $this->issueAlquilerFormToken()]);
    }

    /** El mismo formulario en los dos idiomas a la vez, para meterlo dentro de aventurabike.es */
    public function bicismontañados()
    {
        return view('alquiler.aventurabike.montana2', ['alquilerFormToken' => $this->issueAlquilerFormToken()]);
    }

    /** Dice si quedan bicis de ese tipo y talla en esas fechas, mientras se rellena el formulario */
    public function comprobarDisponibilidad(Request $request)
    {
        $pedido = $request->validate($this->reglasBici());

        return response()->json([
            'disponible' => $this->bicisLibres($pedido)->count() >= $pedido['cantidad'],
        ]);
    }

    public function store(Request $request)
    {
        // Campo trampa que las personas no ven: solo lo rellenan los programas de spam
        if (filled($request->input('website'))) {
            return back()->with('error', __('messages.booking_error'));
        }

        $datos = $request->validate([
            'form_submission_token' => 'required|string',
            'nombre' => 'required|string|max:120',
            'apellido' => 'required|string|max:120',
            'email' => 'required|email|max:255',
            'telefono' => 'required|string|min:6|max:30',
            'dni' => ['required', 'string', 'max:30', fn ($campo, $dni, $falla) => UsuarioAlquiler::dniCompleto($dni) || $falla(__('messages.dni_incomplete'))],
            'direccion' => 'nullable|string|max:255',
            'observaciones' => 'nullable|string|max:1000',
            'acepta_condiciones' => 'accepted',
            'bicicletas' => 'required|array|min:1|max:20',
            'imagenes_dni' => 'required|array|min:1|max:6',
            'imagenes_dni.*' => 'required|image|mimes:jpeg,jpg,png,webp|max:10240',
        ] + $this->reglasBici('bicicletas.*.'), __('messages.booking_errors'));

        $token = $datos['form_submission_token'];
        $sessionToken = (string) $request->session()->pull('alquiler_form_token', '');

        // Cada formulario vale para un solo envío, aunque se pulse dos veces
        if (!hash_equals($sessionToken, $token) || !Cache::add('alquiler-form-submit:' . $token, true, now()->addMinutes(15))) {
            Log::warning('[AventuraBikeController] Reserva repetida o con la sesión caducada');

            return back()->with('error', __('messages.booking_repeated'))->withInput();
        }

        try {
            $alquiler = $this->guardarReserva($datos);
        } catch (\Throwable $e) {
            report($e);

            return back()->with('error', __('messages.booking_error'))->withInput();
        }

        // La reserva ya está guardada: si falla algo de lo siguiente, no se pierde
        rescue(fn () => $alquiler->guardarFotosDni($request->file('imagenes_dni')));
        if (app()->environment('production')) {
            // El correo lleva lo que se acaba de escribir, no lo que hubiera guardado con ese DNI
            rescue(fn () => Mail::to($datos['email'])->send(new ReservaAlquilerMail(
                $alquiler,
                new UsuarioAlquiler(['nombre' => $this->nombreCompleto($datos)] + $datos),
                $datos['bicicletas'],
                $datos['observaciones'] ?? null,
            )));
        }

        return back()->with('reserva_enviada', true);
    }

    public function mostrarDniPrivado($id)
    {
        $foto = UsuarioAlquilerFoto::findOrFail($id);
        abort_unless(Storage::exists($foto->ruta), 404);

        // Es un documento personal: que no se quede guardado en ningún sitio intermedio
        return Storage::response($foto->ruta, null, ['Cache-Control' => 'private, no-store']);
    }

    private function guardarReserva(array $datos): Alquiler
    {
        $cliente = UsuarioAlquiler::conDni($datos['dni'])->first();
        $notas = $datos['observaciones'] ?? null;

        if (!$cliente) {
            $cliente = UsuarioAlquiler::create([
                'dni' => UsuarioAlquiler::limpiarDni($datos['dni']),
                'nombre' => $this->nombreCompleto($datos),
                'email' => $datos['email'],
                'telefono' => $datos['telefono'],
                'direccion' => $datos['direccion'] ?? null,
            ]);
        } elseif ($contacto = $this->contactoNuevo($cliente, $datos)) {
            // La ficha no se cambia desde la web; si da otro teléfono o correo, se avisa en las notas
            $notas = trim("$notas\n$contacto");
        }

        return DB::transaction(function () use ($datos, $cliente, $notas) {
            // Se bloquean mientras se reparten, por si entran dos reservas a la vez
            Material::whereIn('tipo', array_map([$this, 'tipo'], array_column($datos['bicicletas'], 'tipo')))->lockForUpdate()->pluck('id');

            $alquiler = $cliente->alquileres()->create([
                'fecha_inicio' => min(array_column($datos['bicicletas'], 'fecha_inicio')),
                'fecha_fin' => max(array_column($datos['bicicletas'], 'fecha_fin')),
                'estado' => 'reservado',
                'descuento' => 0,
                'web' => true,
                'observaciones' => $notas,
                'notificacion' => true,
            ]);

            $total = $reserva = 0;
            $incidencias = [];
            foreach ($datos['bicicletas'] as $pedido) {
                $bicis = $this->bicisLibres($pedido)->limit($pedido['cantidad'])->get();
                if ($bicis->count() < $pedido['cantidad']) {
                    // No se aparta ninguna: se anota para llamar al cliente
                    $incidencias[] = sprintf('%s talla %s, del %s al %s: pide %d y hay %d libres.',
                        Material::TIPOS[$this->tipo($pedido['tipo'])], $pedido['talla'],
                        Carbon::parse($pedido['fecha_inicio'])->format('d/m/Y'), Carbon::parse($pedido['fecha_fin'])->format('d/m/Y'),
                        $pedido['cantidad'], $bicis->count());
                    continue;
                }

                $dias = Alquiler::dias($pedido['fecha_inicio'], $pedido['fecha_fin']);
                foreach ($bicis as $bici) {
                    $alquiler->lineas()->create([
                        'material_id' => $bici->id,
                        'fecha_inicio' => $pedido['fecha_inicio'],
                        'fecha_fin' => $pedido['fecha_fin'],
                        'precio_unitario' => $bici->precio_dia,
                        'descuento' => 0,
                        'reserva_precio' => $bici->reserva_precio * $dias,
                        'subtotal' => $bici->precio_dia * $dias,
                    ]);
                    $total += $bici->precio_dia * $dias;
                    $reserva += $bici->reserva_precio * $dias;
                }
            }

            $alquiler->update([
                'total_precio' => $total,
                'reserva_precio' => $reserva,
                'fallo' => $incidencias !== [],
                'incidencia' => $incidencias ? implode("\n", $incidencias) : null,
            ]);

            return $alquiler;
        });
    }

    /** Lo que se pide de cada bici: aquí y en la comprobación de disponibilidad */
    private function reglasBici(string $prefijo = ''): array
    {
        return [
            "{$prefijo}tipo" => ['required', Rule::in([...Material::TIPOS_WEB, 'ninos'])],
            "{$prefijo}talla" => 'required|string|max:10',
            "{$prefijo}cantidad" => 'required|integer|min:1|max:6',
            "{$prefijo}fecha_inicio" => 'required|date_format:Y-m-d|after_or_equal:today',
            "{$prefijo}fecha_fin" => "required|date_format:Y-m-d|after_or_equal:{$prefijo}fecha_inicio",
        ];
    }

    private function bicisLibres(array $pedido)
    {
        return Material::libres($pedido['fecha_inicio'], $pedido['fecha_fin'])
            ->where('tipo', $this->tipo($pedido['tipo']))
            ->where('talla', $pedido['talla']);
    }

    /** El formulario manda "ninos", sin ñ */
    private function tipo(string $tipo): string
    {
        return $tipo === 'ninos' ? 'niños' : $tipo;
    }

    private function nombreCompleto(array $datos): string
    {
        return Str::squish("{$datos['nombre']} {$datos['apellido']}");
    }

    private function contactoNuevo(UsuarioAlquiler $cliente, array $datos): ?string
    {
        $cifras = fn ($telefono) => substr(preg_replace('/\D+/', '', (string) $telefono), -9);
        $nuevo = array_filter([
            $cifras($datos['telefono']) !== $cifras($cliente->telefono) ? $datos['telefono'] : null,
            Str::lower($datos['email']) !== Str::lower((string) $cliente->email) ? $datos['email'] : null,
        ]);

        return $nuevo ? 'En esta reserva ha dado otro contacto: ' . implode(' · ', $nuevo) : null;
    }

    private function issueAlquilerFormToken(): string
    {
        $token = (string) Str::uuid();
        session(['alquiler_form_token' => $token]);

        return $token;
    }
}
