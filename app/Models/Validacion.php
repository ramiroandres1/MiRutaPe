<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Validacion extends Model
{
    protected $table = 'validaciones';

    protected $fillable = ['viaje_id', 'user_id', 'pago_id', 'paradero_id', 'created_at'];

    public function viaje(): BelongsTo
    {
        return $this->belongsTo(Viaje::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function pago(): BelongsTo
    {
        return $this->belongsTo(Pago::class);
    }

    public function paradero(): BelongsTo
    {
        return $this->belongsTo(Paradero::class);
    }
}
