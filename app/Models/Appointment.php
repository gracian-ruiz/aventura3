<?php

namespace App\Models;

use App\Models\Concerns\BuscaPorPalabras;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class Appointment extends Model
{
    use BuscaPorPalabras, HasFactory;

    protected $table = 'appointments';

    /** Presupuestos que el cliente todavía no ha aceptado ni rechazado */
    public const SIN_RESPONDER = ['presupuesto', 'vacia'];

    /** Todo lo que sigue abierto: ni terminado ni rechazado */
    public const ABIERTAS = ['presupuesto', 'vacia', 'pendiente', 'en proceso', 'reparacion'];

    protected $casts = [
        'asignacion_taller' => 'array',
    ];

    protected $fillable = [
        'bike_id', 
        'user_id',
        'presupuesto_id',
        'prioridad', 
        'estado', 
        'tiempo_estimado', 
        'descripcion_problema', 
        'estimacion_reparacion', 
        'fecha_asignada',
        'usuario_taller_id',
        'checked',
        'token_presupuesto',
        'presupuesto_enviado',
        'reparacion_enviado',
        'horas_total',
        'precio_total',
        'descuento',
        'asignacion_taller',
        'idprograma',
        'calendario',
        'tiempo_reparacion',
        'fecha_fija',
        'descripcion_cliente',
        'web' 
    ];

    public static function buildConfirmationPath(int|string $appointmentId, ?string $token): string
    {
        $resolvedToken = $token ?? '';

        return 'confirmacion/presupuesto/' . $appointmentId . '?token=' . urlencode($resolvedToken);
    }

    public static function buildConfirmationUrl(int|string $appointmentId, ?string $token): string
    {
        $baseUrl = rtrim((string) config('app.url', 'https://taller.aventurabike.es'), '/');

        if (!str_contains($baseUrl, '/public')) {
            $baseUrl .= '/public';
        }

        return $baseUrl . '/' . self::buildConfirmationPath($appointmentId, $token);
    }

    /**
     * Presupuesto al que da acceso un enlace enviado al cliente. Sin código no se abre ninguno:
     * las citas pedidas por la web no lo tienen hasta que el taller envía el presupuesto.
     */
    public static function porEnlace(int|string $id, mixed $token): ?self
    {
        if (!is_string($token) || $token === '') {
            return null;
        }

        $presupuesto = self::with('bike.user')->find($id);

        return $presupuesto?->bike?->user && hash_equals((string) $presupuesto->token_presupuesto, $token)
            ? $presupuesto
            : null;
    }

    /**
     * Guarda la respuesta del cliente. Devuelve false si ya estaba respondido o en el taller,
     * para que un enlace antiguo no devuelva una orden al principio.
     */
    public function responder(bool $acepta): bool
    {
        $guardado = self::whereKey($this->id)
            ->whereIn('estado', self::SIN_RESPONDER)
            ->update(['estado' => $acepta ? 'pendiente' : 'denegado']);

        $this->refresh();

        return $guardado > 0;
    }

    /**
     * Se le acaba de enviar. Si lo había rechazado, al volver a ofrecérselo puede contestar otra vez.
     * No toca updated_at, que en las terminadas es el día en que se terminaron.
     */
    public static function marcarEnviado(int|string $id): void
    {
        $presupuesto = DB::table('appointments')->where('id', $id);
        (clone $presupuesto)->update(['presupuesto_enviado' => true]);
        $presupuesto->where('estado', 'denegado')->update(['estado' => 'presupuesto']);
    }

    public function confirmationUrl(): string
    {
        if (empty($this->token_presupuesto)) {
            $this->forceFill([
                'token_presupuesto' => Str::random(64),
            ]);
            $this->save();
        }

        return self::buildConfirmationUrl($this->id, $this->token_presupuesto);
    }

    /** En qué punto está, explicado para el cliente */
    public function estadoParaCliente(): string
    {
        return match ($this->estado) {
            'pendiente' => 'Aceptada, en cola',
            'en proceso', 'reparacion' => 'En reparación',
            'completada' => 'Terminada',
            'denegado' => 'Rechazada',
            default => 'Sin confirmar',
        };
    }

    /** Trabajos con su importe final, tal y como los ve el cliente */
    public function lineas(): Collection
    {
        return DB::table('appointment_component')
            ->join('components', 'appointment_component.componente_id', '=', 'components.id')
            ->where('appointment_component.appointment_id', $this->id)
            ->orderBy('appointment_component.id')
            ->select('appointment_component.*', 'components.nombre as componente_nombre')
            ->get()
            ->each(function ($linea) {
                $linea->bruto = (float) $linea->total_precio + (float) ($linea->precio_material ?? 0);
                $linea->rebaja = round($linea->bruto * (float) $linea->descuento / 100, 2);
                $linea->importe = max($linea->bruto - $linea->rebaja, 0);
                // En las líneas de «material» lo que dice de qué se trata es el texto
                $linea->nombre = filled($linea->texto) && str_contains(strtolower($linea->componente_nombre), 'material')
                    ? $linea->texto
                    : $linea->componente_nombre;
            });
    }

    /**
     * Guarda la lista completa de trabajos y recalcula los totales.
     * Los que ya estaban conservan si están hechos y quién los hizo.
     */
    public function guardarTrabajos(array $trabajos): void
    {
        $conMaterial = Schema::hasColumn('appointment_component', 'precio_material');
        $guardados = DB::table('appointment_component')
            ->where('appointment_id', $this->id)
            ->orderBy('id')
            ->get(['id', 'componente_id'])
            ->groupBy('componente_id');

        $total = $rebajado = $minutos = 0;

        foreach ($trabajos as $trabajo) {
            $bruto = $trabajo['total_precio'] + $trabajo['precio_material'];
            $rebaja = round($bruto * $trabajo['descuento'] / 100, 2);
            $total += max($bruto - $rebaja, 0);
            $rebajado += $rebaja;
            $minutos += $trabajo['horas_trabajo'];

            if (!$conMaterial) {
                unset($trabajo['precio_material']);
            }

            $trabajo['updated_at'] = now();

            if ($fila = $guardados->get($trabajo['componente_id'])?->shift()) {
                DB::table('appointment_component')->where('id', $fila->id)->update($trabajo);
            } else {
                DB::table('appointment_component')->insert($trabajo + ['appointment_id' => $this->id, 'created_at' => now()]);
            }
        }

        // Los que se han quitado de la lista
        DB::table('appointment_component')->whereIn('id', $guardados->flatten()->pluck('id'))->delete();

        $this->update([
            'precio_total' => round($total, 2),
            'descuento' => round($rebajado, 2),
            'horas_total' => $minutos,
            'tiempo_reparacion' => $this->minutosPorHacer(),
        ]);
    }

    /** Minutos de los trabajos que faltan por marcar como hechos */
    public function minutosPorHacer(): int
    {
        return (int) $this->lineas()->reject(fn ($trabajo) => $trabajo->checked)->sum('horas_trabajo');
    }

    public function bike()
    {
        return $this->belongsTo(Bike::class, 'bike_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function componentes(): BelongsToMany
    {
        $pivotColumns = ['horas_trabajo', 'total_precio', 'texto', 'checked', 'usuario_taller_id'];

        if (Schema::hasColumn('appointment_component', 'precio_material')) {
            $pivotColumns[] = 'precio_material';
        }

        return $this->belongsToMany(Component::class, 'appointment_component', 'appointment_id', 'componente_id')
            ->withPivot($pivotColumns);
    }

    /** Por cliente, teléfono, bici, trabajo o ID del programa: «orbea juan» encuentra la Orbea de Juan */
    protected function buscarPalabra($query, string $palabra): void
    {
        $texto = "%{$palabra}%";

        $query->whereHas('bike', fn ($bici) => $bici
                ->where('nombre', 'like', $texto)
                ->orWhere('marca', 'like', $texto)
                ->orWhereHas('user', fn ($cliente) => $cliente
                    ->where('name', 'like', $texto)
                    // Hay teléfonos guardados con espacios
                    ->orWhereRaw("REPLACE(telefono, ' ', '') LIKE ?", [$texto])))
            ->orWhereHas('componentes', fn ($trabajo) => $trabajo->where('nombre', 'like', $texto))
            ->orWhere('idprograma', 'like', $texto);
    }
}
