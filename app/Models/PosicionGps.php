<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PosicionGps extends Model
{
    protected $table = 'posiciones_gps';

    public $timestamps = false;

    protected $fillable = ['viaje_id', 'lat', 'lng', 'velocidad', 'created_at'];
}
