<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Ruta extends Model
{
    protected $fillable = ['linea_id', 'nombre', 'origen', 'destino', 'recorrido', 'longitud_m',
        'duracion_estimada', 'tarifa', 'color'];

    protected function casts(): array
    {
        return ['recorrido' => 'array', 'tarifa' => 'decimal:2'];
    }

    public function linea(): BelongsTo
    {
        return $this->belongsTo(Linea::class);
    }

    public function paraderos(): BelongsToMany
    {
        return $this->belongsToMany(Paradero::class, 'ruta_paradero')
            ->withPivot('orden', 'distancia_m')
            ->orderByPivot('orden');
    }

    public function viajes(): HasMany
    {
        return $this->hasMany(Viaje::class);
    }

    public function viajesEnCurso(): HasMany
    {
        return $this->viajes()->where('estado', 'en_curso');
    }

    public function horarios(): HasMany
    {
        return $this->hasMany(Horario::class);
    }

    public function codigo(): string
    {
        return $this->linea->codigo;
    }
}
