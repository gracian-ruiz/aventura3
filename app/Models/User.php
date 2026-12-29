<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Models\Concerns\BuscaPorPalabras;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use BuscaPorPalabras, HasApiTokens, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'telefono',
        'dni',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
    ];

    public function isAdmin()
    {
        return $this->role === 'admin';
    }

    /** Cuenta del taller (no es un cliente) */
    public function esPersonal(): bool
    {
        return !in_array($this->role, ['user', 'premium'], true);
    }

    /** Quien puede tener órdenes asignadas */
    public function scopePersonal($query)
    {
        return $query->whereIn('role', ['admin', 'taller', 'mecanico']);
    }

    public function isUser()
    {
        return $this->role === 'user';
    }

    public function isPremium()
    {
        return $this->role === 'premium';
    }

    public function bikes()
    {
        return $this->hasMany(\App\Models\Bike::class, 'user_id');
    }

    /** Presupuestos y órdenes de sus bicis que siguen sin terminar */
    public function trabajosAbiertos()
    {
        return Appointment::whereIn('estado', Appointment::ABIERTAS)
            ->whereIn('bike_id', $this->bikes()->select('id'));
    }

    protected function buscarPalabra($query, string $palabra): void
    {
        $query->where('name', 'like', "%{$palabra}%")
            ->orWhere('email', 'like', "%{$palabra}%")
            ->orWhere('dni', 'like', "%{$palabra}%")
            // Hay teléfonos guardados con espacios
            ->orWhereRaw("REPLACE(telefono, ' ', '') LIKE ?", ["%{$palabra}%"]);
    }
}
