<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Pago extends Model
{
    public const METODOS = [
        'yape' => 'Yape',
        'plin' => 'Plin',
        'tarjeta' => 'Tarjeta',
        'transferencia' => 'Transferencia',
        'saldo' => 'Saldo',
    ];

    protected $fillable = ['billetera_id', 'tipo', 'metodo', 'monto', 'referencia', 'estado', 'created_at'];

    protected function casts(): array
    {
        return ['monto' => 'decimal:2'];
    }

    public function billetera(): BelongsTo
    {
        return $this->belongsTo(Billetera::class);
    }

    public function validacion(): HasOne
    {
        return $this->hasOne(Validacion::class);
    }

    public function metodoNombre(): string
    {
        return self::METODOS[$this->metodo] ?? $this->metodo;
    }
}
