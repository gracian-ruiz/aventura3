<?php

namespace App\Models;

use App\Models\Concerns\BuscaPorPalabras;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Revision extends Model
{
    use BuscaPorPalabras, HasFactory;

    protected $fillable = ['bike_id', 'componente_id', 'fecha_revision', 'descripcion', 'proxima_revision','revision'];
    protected $table = 'revisions';

    protected function buscarPalabra($query, string $palabra): void
    {
        $query->where('descripcion', 'like', "%{$palabra}%")
            ->orWhereHas('componente', fn ($componente) => $componente->where('nombre', 'like', "%{$palabra}%"))
            ->orWhereHas('bike', fn ($bici) => $bici->buscar($palabra));
    }

    public function bike()
    {
        return $this->belongsTo(Bike::class, 'bike_id');
    }

    public function componente()
    {
        return $this->belongsTo(Component::class, 'componente_id');
    }
}

