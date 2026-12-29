<?php

namespace App\Models;

use App\Models\Concerns\BuscaPorPalabras;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Material extends Model
{
    // Al eliminarlo deja de verse, pero sigue saliendo en los alquileres que ya tenía
    use BuscaPorPalabras, HasFactory, SoftDeletes;

    /** Tipos de material y cómo se muestran */
    public const TIPOS = [
        'mtb26' => 'MTB 26',
        'mtb29' => 'MTB 29',
        'mtb29doble' => 'MTB 29 Doble',
        'electricarigida' => 'Eléctrica Rígida',
        'electricadoble' => 'Eléctrica Doble',
        'electricapaseo' => 'Eléctrica Paseo',
        'carretera' => 'Carretera',
        'paseo' => 'Paseo',
        'niños' => 'Niños',
        'casco' => 'Casco',
        'material' => 'Material',
        'bidones' => 'Bidones',
    ];

    /** Lo que se puede pedir en el formulario de la web */
    public const TIPOS_WEB = ['mtb26', 'mtb29', 'mtb29doble', 'electricapaseo', 'electricadoble', 'electricarigida', 'carretera', 'paseo', 'niños'];

    public const ESTADOS = ['disponible' => 'Disponible', 'mantenimiento' => 'En mantenimiento'];

    protected $fillable = [
        'tipo',
        'nombre',
        'talla',
        'stock',
        'stock_disponible',
        'estado',
        'descripcion',
        'categoria',
        'observaciones',
        'precio_dia',
        'amortizacion',
        'reserva_precio'
    ];

    public function alquileres()
    {
        return $this->belongsToMany(Alquiler::class, 'alquiler_material')
                    ->withPivot('id', 'estado', 'fecha_inicio', 'fecha_fin', 'precio_unitario', 'subtotal', 'descuento', 'reserva_precio')
                    ->withTimestamps();
    }

    /** Alquileres por los que ahora mismo está fuera de la tienda */
    public function alquileresEnCurso()
    {
        return $this->alquileres()->where('alquileres.estado', 'activo')->wherePivot('estado', 'activo');
    }

    /**
     * Material que se puede alquilar entre dos fechas: está disponible y no tiene otro
     * alquiler ni reserva que se cruce con ellas. Lo ya devuelto no cuenta.
     */
    public function scopeLibres($query, string $inicio, string $fin)
    {
        return $query->where('materials.estado', 'disponible')
            ->whereNotExists(fn ($q) => $q->selectRaw('1')
                ->from('alquiler_material')
                ->join('alquileres', 'alquileres.id', '=', 'alquiler_material.alquiler_id')
                ->whereColumn('alquiler_material.material_id', 'materials.id')
                ->where('alquiler_material.estado', 'activo')
                ->whereIn('alquileres.estado', Alquiler::ABIERTOS)
                ->where('alquiler_material.fecha_inicio', '<=', $fin)
                ->where('alquiler_material.fecha_fin', '>=', $inicio));
    }

    public function getTipoTextoAttribute(): string
    {
        return self::TIPOS[$this->tipo] ?? ucfirst((string) $this->tipo);
    }

    /** Nombre con la talla: "TREK MADONE (L)" */
    public function getNombreCompletoAttribute(): string
    {
        return $this->nombre . (filled($this->talla) ? " ({$this->talla})" : '');
    }

    protected function buscarPalabra($query, string $palabra): void
    {
        // También por el tipo tal como se ve en pantalla ("eléctrica", "doble")
        $sinTildes = fn (string $texto) => \Illuminate\Support\Str::lower(\Illuminate\Support\Str::ascii($texto));
        $tipos = array_keys(array_filter(self::TIPOS, fn ($tipo) => str_contains($sinTildes($tipo), $sinTildes($palabra))));

        $query->where('nombre', 'like', "%{$palabra}%")
            ->orWhere('talla', $palabra)
            ->orWhere('tipo', 'like', "%{$palabra}%")
            ->orWhereIn('tipo', $tipos);
    }
}
