<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Viaje extends Model
{
    protected $fillable = ['ruta_id', 'vehiculo_id', 'chofer_id', 'inicio', 'fin', 'estado', 'bucle',
        'desfase_m', 'velocidad_ms', 'a_bordo'];

    protected function casts(): array
    {
        return ['inicio' => 'datetime', 'fin' => 'datetime', 'bucle' => 'boolean', 'velocidad_ms' => 'float'];
    }

    public function ruta(): BelongsTo
    {
        return $this->belongsTo(Ruta::class);
    }

    public function vehiculo(): BelongsTo
    {
        return $this->belongsTo(Vehiculo::class);
    }

    public function chofer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'chofer_id');
    }

    public function validaciones(): HasMany
    {
        return $this->hasMany(Validacion::class);
    }

    public function reportes(): HasMany
    {
        return $this->hasMany(ReporteOcupacion::class);
    }

    public function posiciones(): HasMany
    {
        return $this->hasMany(PosicionGps::class);
    }
}
