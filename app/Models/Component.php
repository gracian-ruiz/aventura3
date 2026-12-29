<?php

namespace App\Models;

use App\Models\Concerns\BuscaPorPalabras;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Component extends Model
{
    use BuscaPorPalabras, HasFactory;

    protected $fillable = ['nombre', 'fecha_preaviso', 'fecha_revision', 'hora_taller', 'precio','orden','descripcion', 'enviar_mensaje'];
    protected $table = 'components';

    protected $casts = [
        'enviar_mensaje' => 'boolean',
    ];

    protected function buscarPalabra($query, string $palabra): void
    {
        $query->where('nombre', 'like', "%{$palabra}%")->orWhere('descripcion', 'like', "%{$palabra}%");
    }

    public function revisiones()
    {
        return $this->hasMany(Revision::class, 'componente_id');
    }

    public function bike()
    {
        return $this->belongsTo(Bike::class, 'bike_id');
    }
    public function appointments()
    {
        return $this->belongsToMany(Appointment::class, 'appointment_component', 'component_id', 'appointment_id');
    }
}
