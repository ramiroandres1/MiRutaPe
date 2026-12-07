<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Linea extends Model
{
    protected $fillable = ['empresa_id', 'codigo', 'nombre'];

    public function empresa(): BelongsTo
    {
        return $this->belongsTo(Empresa::class);
    }

    public function rutas(): HasMany
    {
        return $this->hasMany(Ruta::class);
    }
}
