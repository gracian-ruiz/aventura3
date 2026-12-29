<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AlquilerMaterial extends Model
{
    use HasFactory;

    protected $table = 'alquiler_material';

    protected $fillable = [
        'alquiler_id',
        'material_id',
        'precio_unitario',
        'subtotal',
        'descuento',
        'estado',
        'fecha_inicio',
        'fecha_fin',
        'reserva_precio',
    ];

    public function alquiler()
    {
        return $this->belongsTo(Alquiler::class);
    }

    public function material()
    {
        return $this->belongsTo(Material::class)->withTrashed();
    }
}
