<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReporteOcupacion extends Model
{
    public const NIVELES = [
        1 => 'Vacío',
        2 => 'Poco lleno',
        3 => 'Moderado',
        4 => 'Lleno',
        5 => 'Repleto',
    ];

    protected $table = 'reportes_ocupacion';

    protected $fillable = ['viaje_id', 'user_id', 'nivel', 'created_at', 'updated_at'];

    public function viaje(): BelongsTo
    {
        return $this->belongsTo(Viaje::class);
    }
}
