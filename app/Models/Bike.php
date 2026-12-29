<?php

namespace App\Models;

use App\Models\Concerns\BuscaPorPalabras;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Bike extends Model
{
    use BuscaPorPalabras, HasFactory;

    protected $fillable = ['user_id', 'nombre', 'marca', 'anio_modelo', 'kilometros', 'color'];

    /** Reglas de los datos de una bici, comunes a todos sus formularios */
    public static function reglas(): array
    {
        return [
            'nombre' => 'required|string|max:255',
            'marca' => 'required|string|max:255',
            // Los modelos del año siguiente se venden antes de que acabe el actual
            'anio_modelo' => 'required|integer|min:1901|max:' . (date('Y') + 1),
            'kilometros' => 'nullable|integer|min:0|max:999999',
            'color' => 'nullable|string|max:100',
        ];
    }

    protected function buscarPalabra($query, string $palabra): void
    {
        $query->where('nombre', 'like', "%{$palabra}%")
            ->orWhere('marca', 'like', "%{$palabra}%")
            ->orWhereHas('user', fn ($dueno) => $dueno->where('name', 'like', "%{$palabra}%"));
    }

    public function user()
    {
        return $this->belongsTo(\App\Models\User::class, 'user_id');
    }


    public function revisions()
    {
        return $this->hasMany(Revision::class);
    }

    public function components()
    {
        return $this->hasMany(Component::class);
    }
    public function appointments()
    {
        return $this->hasMany(\App\Models\Appointment::class, 'bike_id');
    }
}
