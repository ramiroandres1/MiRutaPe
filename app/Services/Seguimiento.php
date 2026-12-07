<?php

namespace App\Services;

use App\Models\Paradero;
use App\Models\ReporteOcupacion;
use App\Models\Ruta;
use App\Models\Viaje;
use Illuminate\Support\Collection;

/**
 * Calcula dónde está cada bus, cuánto le falta a cada paradero y qué tan lleno va.
 *
 * En el MVP el GPS es simulado: la posición sale del tiempo transcurrido desde que
 * empezó el viaje y de la velocidad del bus, recorriendo la polilínea de la ruta.
 * Así la demo funciona siempre, sin un proceso aparte. En la versión real la
 * posición llega del celular del chofer (tabla posiciones_gps).
 */
class Seguimiento
{
    /** @var array<int, array{puntos: array, acumulado: array, total: float}> */
    private static array $geometrias = [];

    public static function distancia(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $r = 6371000;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        return 2 * $r * asin(min(1, sqrt($a)));
    }

    /** Longitud acumulada de cada punto del recorrido. */
    public static function geometria(Ruta $ruta): array
    {
        if (isset(self::$geometrias[$ruta->id])) {
            return self::$geometrias[$ruta->id];
        }

        $puntos = $ruta->recorrido;
        $acumulado = [0.0];
        for ($i = 1; $i < count($puntos); $i++) {
            $acumulado[$i] = $acumulado[$i - 1] + self::distancia($puntos[$i - 1][0], $puntos[$i - 1][1], $puntos[$i][0], $puntos[$i][1]);
        }

        return self::$geometrias[$ruta->id] = [
            'puntos' => $puntos,
            'acumulado' => $acumulado,
            'total' => end($acumulado),
        ];
    }

    /** Punto [lat, lng] a cierta distancia del inicio del recorrido. */
    public static function puntoEn(Ruta $ruta, float $metros): array
    {
        $g = self::geometria($ruta);
        $metros = max(0, min($metros, $g['total']));
        foreach ($g['acumulado'] as $i => $d) {
            if ($i === 0) {
                continue;
            }
            if ($d >= $metros) {
                $tramo = $d - $g['acumulado'][$i - 1];
                $t = $tramo > 0 ? ($metros - $g['acumulado'][$i - 1]) / $tramo : 0;
                [$aLat, $aLng] = $g['puntos'][$i - 1];
                [$bLat, $bLng] = $g['puntos'][$i];

                return [$aLat + ($bLat - $aLat) * $t, $aLng + ($bLng - $aLng) * $t, $i];
            }
        }
        $ultimo = end($g['puntos']);

        return [$ultimo[0], $ultimo[1], count($g['puntos']) - 1];
    }

    /** Distancia del recorrido más cercana a un punto (para ubicar un paradero o al pasajero). */
    public static function proyectar(Ruta $ruta, float $lat, float $lng): float
    {
        $g = self::geometria($ruta);
        $mejor = INF;
        $metros = 0;
        foreach ($g['puntos'] as $i => [$pLat, $pLng]) {
            $d = self::distancia($lat, $lng, $pLat, $pLng);
            if ($d < $mejor) {
                $mejor = $d;
                $metros = $g['acumulado'][$i];
            }
        }

        return $metros;
    }

    /** Metros recorridos por el bus desde el inicio de la ruta. */
    public static function avance(Viaje $viaje): float
    {
        $total = self::geometria($viaje->ruta)['total'];
        $segundos = max(0, now()->getTimestamp() - $viaje->inicio->getTimestamp());
        $recorrido = $viaje->desfase_m + $segundos * $viaje->velocidad_ms;

        if ($viaje->estado === 'cerrado') {
            return $total;
        }

        return $viaje->bucle ? fmod($recorrido, $total) : min($recorrido, $total);
    }

    /** Velocidad que se muestra (km/h): varía un poco para que se vea realista. */
    public static function velocidadKmh(Viaje $viaje): int
    {
        $base = $viaje->velocidad_ms * 3.6;
        $variacion = sin(now()->getTimestamp() / 23 + $viaje->id) * 0.18;

        return (int) round($base * (1 + $variacion));
    }

    /** Metros que le faltan al bus para llegar a un punto del recorrido (null si ya pasó). */
    public static function metrosHasta(Viaje $viaje, float $destino, ?float $avance = null): ?float
    {
        $avance ??= self::avance($viaje);
        if ($destino >= $avance) {
            return $destino - $avance;
        }

        return $viaje->bucle ? self::geometria($viaje->ruta)['total'] - $avance + $destino : null;
    }

    public static function minutos(Viaje $viaje, ?float $metros): ?int
    {
        if ($metros === null) {
            return null;
        }

        return (int) max(0, ceil($metros / $viaje->velocidad_ms / 60));
    }

    /**
     * Nivel de ocupación según los pasajeros: el más votado en los últimos 15 minutos.
     * Si hay empate gana el nivel más alto (es mejor avisar que va lleno).
     */
    public static function ocupacion(Viaje $viaje): ?array
    {
        $votos = ReporteOcupacion::where('viaje_id', $viaje->id)
            // Los buses de demostración (bucle) conservan sus reportes para que la demo no se quede vacía.
            ->when(! $viaje->bucle, fn ($q) => $q->where('updated_at', '>=', now()->subMinutes(15)))
            ->selectRaw('nivel, COUNT(*) as total')
            ->groupBy('nivel')
            ->pluck('total', 'nivel');

        if ($votos->isEmpty()) {
            return null;
        }

        $max = $votos->max();
        $nivel = $votos->filter(fn ($t) => $t === $max)->keys()->max();

        return [
            'nivel' => (int) $nivel,
            'etiqueta' => ReporteOcupacion::NIVELES[$nivel],
            'votos' => (int) $votos->sum(),
        ];
    }

    /** Paraderos de la ruta con su distancia desde el inicio. */
    public static function paraderos(Ruta $ruta): Collection
    {
        return $ruta->relationLoaded('paraderos') ? $ruta->paraderos : $ruta->paraderos()->get();
    }

    /** Estado completo de un viaje, listo para el mapa. */
    public static function estado(Viaje $viaje, ?Paradero $destino = null): array
    {
        $ruta = $viaje->ruta;
        $avance = self::avance($viaje);
        [$lat, $lng, $indice] = self::puntoEn($ruta, $avance);
        $paraderos = self::paraderos($ruta);

        $siguiente = $paraderos->first(fn ($p) => $p->pivot->distancia_m > $avance + 15)
            ?? ($viaje->bucle ? $paraderos->first() : null);

        $estado = [
            'viaje_id' => $viaje->id,
            'placa' => $viaje->vehiculo->placa,
            'lat' => round($lat, 6),
            'lng' => round($lng, 6),
            'avance_m' => (int) $avance,
            'velocidad' => self::velocidadKmh($viaje),
            'ocupacion' => self::ocupacion($viaje),
            'siguiente' => $siguiente ? [
                'id' => $siguiente->id,
                'nombre' => $siguiente->nombre,
                'metros' => (int) self::metrosHasta($viaje, $siguiente->pivot->distancia_m, $avance),
                'minutos' => self::minutos($viaje, self::metrosHasta($viaje, $siguiente->pivot->distancia_m, $avance)),
            ] : null,
        ];

        if ($destino) {
            $pivot = $paraderos->firstWhere('id', $destino->id)?->pivot;
            $metros = $pivot ? self::metrosHasta($viaje, $pivot->distancia_m, $avance) : null;
            $estado['destino'] = [
                'metros' => $metros === null ? null : (int) $metros,
                'minutos' => self::minutos($viaje, $metros),
            ];
        }

        return $estado;
    }

    /** El bus que llega antes a un paradero. */
    public static function masCercano(Ruta $ruta, Paradero $paradero): ?array
    {
        $mejor = null;
        foreach ($ruta->viajesEnCurso()->with('vehiculo', 'ruta.paraderos')->get() as $viaje) {
            $e = self::estado($viaje, $paradero);
            if ($e['destino']['metros'] === null) {
                continue;
            }
            if (! $mejor || $e['destino']['metros'] < $mejor['destino']['metros']) {
                $mejor = $e;
            }
        }

        return $mejor;
    }

    /** Paradero de la ruta más cercano a un punto. */
    public static function paraderoCercano(Ruta $ruta, float $lat, float $lng): ?Paradero
    {
        return self::paraderos($ruta)
            ->sortBy(fn ($p) => self::distancia($lat, $lng, $p->lat, $p->lng))
            ->first();
    }
}
