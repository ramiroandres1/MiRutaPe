<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = ['name', 'dni', 'telefono', 'rol', 'email', 'password'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (User $user) {
            $user->qr_token ??= 'MRP-'.Str::upper(Str::random(12));
        });

        static::created(function (User $user) {
            if ($user->rol === 'pasajero') {
                $user->billetera()->create(['saldo' => 0]);
            }
        });
    }

    public function billetera(): HasOne
    {
        return $this->hasOne(Billetera::class);
    }

    public function favoritos(): HasMany
    {
        return $this->hasMany(Favorito::class);
    }

    public function vehiculosPropios(): HasMany
    {
        return $this->hasMany(Vehiculo::class, 'propietario_id');
    }

    public function vehiculoAsignado(): HasOne
    {
        return $this->hasOne(Vehiculo::class, 'chofer_id');
    }

    public function viajes(): HasMany
    {
        return $this->hasMany(Viaje::class, 'chofer_id');
    }

    public function esperas(): HasMany
    {
        return $this->hasMany(Espera::class);
    }

    public function inicioSegunRol(): string
    {
        return match ($this->rol) {
            'chofer' => route('chofer.inicio'),
            'propietario', 'admin' => route('panel.inicio'),
            default => route('pasajero.inicio'),
        };
    }

    public function primerNombre(): string
    {
        return Str::before($this->name, ' ');
    }
}
