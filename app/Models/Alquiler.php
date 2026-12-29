<?php

namespace App\Models;

use App\Models\Concerns\BuscaPorPalabras;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Alquiler extends Model
{
    use BuscaPorPalabras, HasFactory;

    /** Mientras está así, su material sigue ocupado */
    public const ABIERTOS = ['activo', 'reservado'];

    protected $table = 'alquileres';

    protected $fillable = [
        'usuario_id',
        'fecha_inicio',
        'fecha_fin',
        'total_dias',
        'total_precio',
        'descuento',
        'estado',
        'observaciones',
        'reserva_precio',
        'web',
        'incidencia',
        'fallo',
        'notificacion',
    ];

    public function usuario()
    {
        return $this->belongsTo(UsuarioAlquiler::class, 'usuario_id');
    }

    public function materiales()
    {
        return $this->belongsToMany(Material::class, 'alquiler_material')
                    ->withTrashed() // el eliminado sigue saliendo en sus alquileres
                    ->withPivot('id', 'precio_unitario', 'subtotal', 'descuento', 'estado', 'fecha_inicio', 'reserva_precio', 'fecha_fin')
                    ->withTimestamps();
    }

    public function lineas()
    {
        return $this->hasMany(AlquilerMaterial::class);
    }

    public function fotos()
    {
        return $this->hasMany(UsuarioAlquilerFoto::class, 'alquiler_id');
    }

    public function estaAbierto(): bool
    {
        return in_array($this->estado, self::ABIERTOS, true);
    }

    /** Se tenía que haber devuelto y sigue sin finalizar */
    public function sinDevolver(): bool
    {
        return $this->estado === 'activo' && $this->fecha_fin < today()->toDateString();
    }

    /** Días de alquiler, contando el primero y el último */
    public static function dias($inicio, $fin): int
    {
        return Carbon::parse($inicio)->diffInDays(Carbon::parse($fin)) + 1;
    }

    /** Guarda las fotos del DNI en la zona privada: solo las puede ver el personal */
    public function guardarFotosDni(?array $archivos): void
    {
        foreach ($archivos ?? [] as $archivo) {
            $this->fotos()->create(['ruta' => $archivo->store('private/dnis'), 'tipo' => 'dni']);
        }
    }

    public function borrarFotosDni(): void
    {
        Storage::delete($this->fotos()->pluck('ruta')->all());
        $this->fotos()->delete();
    }

    protected function buscarPalabra($query, string $palabra): void
    {
        $query->whereHas('usuario', fn ($q) => $q->buscar($palabra))
            ->orWhereHas('materiales', fn ($q) => $q->where('nombre', 'like', "%{$palabra}%"));
        if (ctype_digit($palabra)) {
            $query->orWhere('alquileres.id', $palabra);
        }
    }
}
