<?php

namespace App\Http\Controllers;

use App\Models\Paradero;
use App\Models\Ruta;
use App\Services\Seguimiento;
use Illuminate\Http\Request;

/** Posición en vivo de los buses de una ruta (el mapa la consulta cada pocos segundos). */
class SeguimientoController extends Controller
{
    public function buses(Request $request, Ruta $ruta)
    {
        $ruta->load('paraderos');
        $paradero = $request->filled('paradero') ? Paradero::find($request->integer('paradero')) : null;

        $viajes = $ruta->viajesEnCurso()->with('vehiculo', 'ruta.paraderos')->get();
        $buses = $viajes
            ->map(fn ($v) => Seguimiento::estado($v, $paradero))
            ->values();

        $mejor = $paradero
            ? $buses->filter(fn ($b) => $b['destino']['metros'] !== null)->sortBy('destino.metros')->first()
            : null;

        // Hora estimada en cada paradero: el bus que llega antes.
        $llegadas = $ruta->paraderos->map(function ($p) use ($viajes) {
            $min = null;
            foreach ($viajes as $v) {
                $m = Seguimiento::minutos($v, Seguimiento::metrosHasta($v, $p->pivot->distancia_m));
                if ($m !== null && ($min === null || $m < $min)) {
                    $min = $m;
                }
            }

            return ['id' => $p->id, 'minutos' => $min, 'hora' => $min === null ? null : now()->addMinutes($min)->format('H:i')];
        });

        return response()->json([
            'ruta' => $ruta->id,
            'buses' => $buses,
            'mejor' => $mejor,
            'llegadas' => $llegadas,
            'hora' => now()->format('H:i:s'),
        ]);
    }
}
