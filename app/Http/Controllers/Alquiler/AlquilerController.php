<?php

namespace App\Http\Controllers\Alquiler;

use App\Http\Controllers\Controller;
use App\Models\Alquiler;
use App\Models\AlquilerMaterial;
use App\Models\Material;
use App\Models\UsuarioAlquiler;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class AlquilerController extends Controller
{
    private const REGLAS_FECHAS = [
        'fecha_inicio' => 'required|date_format:Y-m-d',
        'fecha_fin' => 'required|date_format:Y-m-d|after_or_equal:fecha_inicio',
    ];

    private const REGLAS_FOTOS = [
        'imagenes_dni' => 'nullable|array|max:10',
        'imagenes_dni.*' => 'image|mimes:jpeg,jpg,png,webp|max:10240',
    ];

    public function index(Request $request)
    {
        // Al abrir el listado, las reservas nuevas de la web se dan por vistas
        Alquiler::where('notificacion', true)->update(['notificacion' => false]);

        $alquileres = Alquiler::with(['usuario', 'materiales'])
            ->whereIn('estado', Alquiler::ABIERTOS)
            ->buscar($request->query('search'))
            ->orderBy('fecha_inicio')
            ->orderByDesc('fallo')
            ->orderBy('id')
            ->paginate(10)
            ->withQueryString();

        return view('alquiler.alquileres.index', compact('alquileres'));
    }

    public function finalizado(Request $request)
    {
        $alquileres = Alquiler::with(['usuario', 'materiales'])
            ->where('estado', 'finalizado')
            ->buscar($request->query('search'))
            ->latest()
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        return view('alquiler.alquileres.finalizado', compact('alquileres'));
    }

    public function show(Alquiler $alquiler)
    {
        $alquiler->load(['usuario', 'materiales', 'fotos']);

        return view('alquiler.alquileres.show', compact('alquiler'));
    }

    public function create(UsuarioAlquiler $usuario_alquiler)
    {
        return view('alquiler.alquileres.create', compact('usuario_alquiler'));
    }

    public function store(Request $request, UsuarioAlquiler $usuario_alquiler)
    {
        $datos = $request->validate(self::REGLAS_FECHAS + self::REGLAS_FOTOS + [
            'estado' => 'required|in:reservado,activo',
            'observaciones' => 'nullable|string|max:1000',
        ]);
        $lineas = $this->leerMaterial($request);

        $alquiler = DB::transaction(function () use ($usuario_alquiler, $datos, $lineas) {
            $alquiler = $usuario_alquiler->alquileres()->create([
                'fecha_inicio' => $datos['fecha_inicio'],
                'fecha_fin' => $datos['fecha_fin'],
                'estado' => $datos['estado'],
                'observaciones' => $datos['observaciones'] ?? null,
            ]);
            $this->guardarMaterial($alquiler, $lineas, $datos['fecha_inicio'], $datos['fecha_fin']);

            return $alquiler;
        });
        $alquiler->guardarFotosDni($request->file('imagenes_dni'));

        return redirect()->route('alquileres.index')->with('success', $alquiler->estado === 'activo'
            ? "Alquiler de {$usuario_alquiler->nombre} guardado."
            : "Reserva de {$usuario_alquiler->nombre} guardada.");
    }

    public function edit(Alquiler $alquiler)
    {
        $alquiler->load(['usuario', 'materiales', 'fotos']);

        return view('alquiler.alquileres.edit', compact('alquiler'));
    }

    public function update(Request $request, Alquiler $alquiler)
    {
        $abierto = $alquiler->estaAbierto();
        $datos = $request->validate(self::REGLAS_FOTOS + [
            // Un alquiler finalizado no se vuelve a abrir al corregir sus datos
            'estado' => $abierto ? 'required|in:reservado,activo' : 'exclude',
            'total_precio' => 'required|numeric|min:0|max:99999999',
            'descuento' => 'nullable|numeric|min:0|max:99999999',
            'observaciones' => 'nullable|string|max:5000',
            'incidencia' => 'nullable|string|max:5000',
            'fallo' => 'nullable|boolean',
        ]);

        $alquiler->update(collect($datos)->except('imagenes_dni')->all());
        $alquiler->guardarFotosDni($request->file('imagenes_dni'));

        return redirect()->route($abierto ? 'alquileres.index' : 'alquileres.finalizado')->with('success', 'Alquiler actualizado.');
    }

    public function destroy(Alquiler $alquiler)
    {
        DB::transaction(function () use ($alquiler) {
            $alquiler->borrarFotosDni();
            $alquiler->lineas()->delete();
            $alquiler->delete();
        });

        return redirect()->route('alquileres.index')->with('success', 'Alquiler eliminado.');
    }

    /** Material libre entre dos fechas, para elegirlo en el formulario */
    public function bicicletasDisponibles(Request $request)
    {
        $fechas = $request->validate(self::REGLAS_FECHAS);
        $dias = Alquiler::dias($fechas['fecha_inicio'], $fechas['fecha_fin']);
        $orden = array_flip(array_keys(Material::TIPOS));

        return Material::with('alquileresEnCurso')
            ->libres($fechas['fecha_inicio'], $fechas['fecha_fin'])
            ->orderBy('nombre')
            ->orderBy('talla')
            ->get()
            ->sortBy(fn ($material) => $orden[$material->tipo] ?? 99)
            ->map(function ($material) use ($dias) {
                // Figura como entregado en otro alquiler ya vencido: puede que no esté en la tienda
                $pendiente = $material->alquileresEnCurso->first();

                return [
                    'id' => $material->id,
                    'nombre' => $material->nombre,
                    'talla' => $material->talla,
                    'tipo' => $material->tipo_texto,
                    'descripcion' => $material->descripcion,
                    'precio_dia' => (float) $material->precio_dia,
                    'precio' => round($material->precio_dia * $dias, 2),
                    'reserva' => round($material->reserva_precio * $dias, 2),
                    'sin_devolver' => $pendiente ? Carbon::parse($pendiente->pivot->fecha_fin)->format('d/m/Y') : null,
                ];
            })
            ->values();
    }

    public function addMateriales(Request $request, Alquiler $alquiler)
    {
        if (! $alquiler->estaAbierto()) {
            return $this->yaFinalizado($alquiler);
        }

        $fechas = $request->validate(self::REGLAS_FECHAS);
        $lineas = $this->leerMaterial($request);

        DB::transaction(function () use ($alquiler, $lineas, $fechas) {
            $this->guardarMaterial($alquiler, $lineas, $fechas['fecha_inicio'], $fechas['fecha_fin']);
            $this->ajustarFechas($alquiler);
        });

        return redirect()->route('alquileres.edit', $alquiler)->with('success', 'Material añadido. El total ya está actualizado.');
    }

    public function eliminarMaterial($pivotId)
    {
        $linea = AlquilerMaterial::with('alquiler')->findOrFail($pivotId);
        $alquiler = $linea->alquiler;
        if (! $alquiler->estaAbierto()) {
            return $this->yaFinalizado($alquiler);
        }

        DB::transaction(function () use ($linea, $alquiler) {
            $linea->delete();
            $alquiler->total_precio = max(0, $alquiler->total_precio - $linea->subtotal);
            $alquiler->descuento = max(0, $alquiler->descuento - $linea->descuento);
            $alquiler->reserva_precio = max(0, $alquiler->reserva_precio - $linea->reserva_precio);
            $this->ajustarFechas($alquiler);
        });

        return redirect()->route('alquileres.edit', $alquiler)->with('success', 'Material quitado. El total ya está actualizado.');
    }

    public function devolverMaterial($pivotId)
    {
        $linea = AlquilerMaterial::with('alquiler')->findOrFail($pivotId);
        if ($linea->alquiler->estado !== 'activo' || $linea->estado === 'finalizado') {
            return back()->with('warning', 'Este material no estaba pendiente de devolver.');
        }

        DB::transaction(fn () => $this->marcarDevuelto($linea));
        $quedan = $linea->alquiler->lineas()->where('estado', 'activo')->count();

        return back()->with('success', $quedan
            ? "Devuelto. Falta por devolver: $quedan."
            : 'Devuelto. Ya está todo: puedes finalizar el alquiler.');
    }

    /** Pasa la reserva a entregada, o el alquiler entregado a finalizado */
    public function finalizar(Request $request, Alquiler $alquiler)
    {
        $nuevo = $request->validate(['nuevo' => 'required|in:activo,finalizado'])['nuevo'];

        $hecho = DB::transaction(function () use ($alquiler, $nuevo) {
            // Solo desde el paso anterior: así un doble clic no entrega y finaliza de una vez
            $cambia = Alquiler::whereKey($alquiler->id)
                ->where('estado', $nuevo === 'activo' ? 'reservado' : 'activo')
                ->update(['estado' => $nuevo]);
            if ($cambia && $nuevo === 'finalizado') {
                $alquiler->lineas()->where('estado', '<>', 'finalizado')->get()->each(fn ($linea) => $this->marcarDevuelto($linea));
            }

            return (bool) $cambia;
        });

        if (! $hecho) {
            return redirect()->route('alquileres.show', $alquiler)->with('warning', 'Este alquiler ya había cambiado de estado.');
        }
        if ($nuevo === 'finalizado') {
            $alquiler->borrarFotosDni();
        }

        return redirect()->route('alquileres.show', $alquiler)->with('success', $nuevo === 'activo'
            ? 'Material entregado: el alquiler está en marcha.'
            : 'Alquiler finalizado y material devuelto.');
    }

    public function calendarioAlquiler()
    {
        $eventos = AlquilerMaterial::with(['alquiler.usuario', 'material'])
            ->where('estado', 'activo')
            ->whereHas('alquiler', fn ($alquiler) => $alquiler->whereIn('estado', Alquiler::ABIERTOS))
            ->get()
            ->map(fn ($linea) => [
                'title' => ($linea->alquiler->usuario->nombre ?? 'Sin cliente') . ' - ' . ($linea->material->nombre_completo ?? 'Material eliminado'),
                'start' => $linea->fecha_inicio,
                // El calendario no incluye el último día
                'end' => Carbon::parse($linea->fecha_fin)->addDay()->toDateString(),
                'url' => route('alquileres.show', $linea->alquiler_id),
                'color' => match (true) {
                    (bool) $linea->alquiler->fallo => '#fcd34d',        // amarillo: problema de stock
                    $linea->alquiler->estado === 'activo' => '#4ade80', // verde: entregado
                    (bool) $linea->alquiler->web => '#93c5fd',          // azul: reserva de la web
                    default => '#fca5a5',                               // rojo: reserva en tienda
                },
            ]);

        return view('alquiler.alquileres.calendario', ['eventos' => $eventos]);
    }

    /** Material marcado en el formulario, con los importes ya comprobados */
    private function leerMaterial(Request $request): array
    {
        $marcado = collect($request->input('materiales'))
            ->filter(fn ($linea) => is_array($linea) && ($linea['selected'] ?? null) === 'on')
            ->unique('id')
            ->values()
            ->all();

        return Validator::make(['materiales' => $marcado], [
            'materiales' => 'required|array',
            'materiales.*.id' => 'required|integer|exists:materials,id,deleted_at,NULL',
            'materiales.*.precio_unitario' => 'required|numeric|min:0|max:99999',
            'materiales.*.descuento' => 'nullable|numeric|min:0|lte:materiales.*.precio_unitario',
            'materiales.*.reserva_precio' => 'nullable|numeric|min:0|max:99999',
        ], [
            'materiales.required' => 'Elige al menos un material.',
            'materiales.*.id.*' => 'El material elegido ya no existe.',
            'materiales.*.descuento.lte' => 'El descuento no puede ser mayor que el precio.',
        ], [
            'materiales.*.precio_unitario' => 'precio',
            'materiales.*.descuento' => 'descuento',
            'materiales.*.reserva_precio' => 'reserva',
        ])->validate()['materiales'];
    }

    /** Añade el material al alquiler, si sigue libre en esas fechas, y suma sus importes */
    private function guardarMaterial(Alquiler $alquiler, array $lineas, string $inicio, string $fin): void
    {
        $ids = array_column($lineas, 'id');
        // Se bloquea mientras se comprueba, por si se alquila lo mismo a la vez desde dos sitios
        $material = Material::whereKey($ids)->lockForUpdate()->get();
        $ocupado = $material->except(Material::whereKey($ids)->libres($inicio, $fin)->pluck('id')->all());
        if ($ocupado->isNotEmpty()) {
            throw ValidationException::withMessages([
                'materiales' => 'No está libre en esas fechas: ' . $ocupado->map->nombre_completo->implode(', ') . '.',
            ]);
        }

        foreach ($lineas as $linea) {
            $descuento = (float) ($linea['descuento'] ?? 0);
            $reserva = (float) ($linea['reserva_precio'] ?? 0);
            $subtotal = $linea['precio_unitario'] - $descuento;

            $alquiler->lineas()->create([
                'material_id' => $linea['id'],
                'fecha_inicio' => $inicio,
                'fecha_fin' => $fin,
                'precio_unitario' => $linea['precio_unitario'],
                'descuento' => $descuento,
                'subtotal' => $subtotal,
                'reserva_precio' => $reserva,
            ]);
            $alquiler->total_precio += $subtotal;
            $alquiler->descuento += $descuento;
            $alquiler->reserva_precio += $reserva;
        }
        $alquiler->save();
    }

    /** El alquiler va desde que sale el primer material hasta que vuelve el último */
    private function ajustarFechas(Alquiler $alquiler): void
    {
        // Si se queda sin material conserva las fechas que tenía
        $alquiler->fecha_inicio = $alquiler->lineas()->min('fecha_inicio') ?? $alquiler->fecha_inicio;
        $alquiler->fecha_fin = $alquiler->lineas()->max('fecha_fin') ?? $alquiler->fecha_fin;
        $alquiler->save();
    }

    /** Cierra la línea y suma su importe a lo que ese material lleva amortizado, una sola vez */
    private function marcarDevuelto(AlquilerMaterial $linea): void
    {
        if (AlquilerMaterial::whereKey($linea->id)->where('estado', '<>', 'finalizado')->update(['estado' => 'finalizado'])) {
            Material::withTrashed()->whereKey($linea->material_id)->increment('amortizacion', $linea->subtotal);
        }
    }

    private function yaFinalizado(Alquiler $alquiler)
    {
        return redirect()->route('alquileres.show', $alquiler)->with('error', 'Este alquiler ya está finalizado: su material no se puede cambiar.');
    }
}
