<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Horario extends Model
{
    protected $fillable = ['ruta_id', 'hora_inicio', 'hora_fin', 'frecuencia_min'];

    public function ruta(): BelongsTo
    {
        return $this->belongsTo(Ruta::class);
    }
}
