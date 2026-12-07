<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Favorito extends Model
{
    protected $fillable = ['user_id', 'ruta_id'];

    public function ruta(): BelongsTo
    {
        return $this->belongsTo(Ruta::class);
    }
}
