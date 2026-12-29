<?php

namespace App\Models;

use App\Models\Concerns\BuscaPorPalabras;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UsuarioAlquiler extends Model
{
    use BuscaPorPalabras, HasFactory;

    protected $table = 'usuarios_alquiler';
    protected $primaryKey = 'id';

    protected $fillable = [
        'nombre',
        'email',
        'telefono',
        'dni',
        'direccion'
    ];

    public function alquileres()
    {
        return $this->hasMany(Alquiler::class, 'usuario_id');
    }

    /** DNI sin espacios, puntos ni guiones y en mayúsculas */
    public static function limpiarDni(?string $dni): string
    {
        return mb_strtoupper(preg_replace('/[\s.\-]+/u', '', (string) $dni));
    }

    /** Hay fichas antiguas con «-» o «x» en lugar del DNI: eso no identifica a nadie */
    public static function dniCompleto(?string $dni): bool
    {
        return strlen(preg_replace('/[^A-Za-z0-9]+/', '', (string) $dni)) >= 5;
    }

    /** Clientes con ese DNI, aunque se guardara con espacios, guiones o minúsculas */
    public function scopeConDni($query, ?string $dni)
    {
        if (! self::dniCompleto($dni)) {
            return $query->whereRaw('0 = 1');
        }

        return $query->whereRaw("UPPER(REPLACE(REPLACE(REPLACE(dni, ' ', ''), '-', ''), '.', '')) = ?", [self::limpiarDni($dni)]);
    }

    protected function buscarPalabra($query, string $palabra): void
    {
        $query->where('nombre', 'like', "%{$palabra}%")
            ->orWhere('email', 'like', "%{$palabra}%")
            ->orWhere('dni', 'like', "%{$palabra}%")
            // Hay teléfonos guardados con espacios
            ->orWhereRaw("REPLACE(telefono, ' ', '') LIKE ?", ["%{$palabra}%"]);
    }
}
