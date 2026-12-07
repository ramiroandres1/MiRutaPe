<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Espera extends Model
{
    protected $fillable = ['user_id', 'ruta_id', 'paradero_id', 'personas', 'estado', 'viaje_id'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function ruta(): BelongsTo
    {
        return $this->belongsTo(Ruta::class);
    }

    public function paradero(): BelongsTo
    {
        return $this->belongsTo(Paradero::class);
    }
}
