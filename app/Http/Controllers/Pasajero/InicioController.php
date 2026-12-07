<?php

namespace App\Http\Controllers\Pasajero;

use App\Http\Controllers\Controller;
use App\Models\Espera;
use App\Models\Paradero;
use App\Models\ReporteOcupacion;
use App\Models\Ruta;
use App\Models\Validacion;
use App\Services\Seguimiento;
use Illuminate\Http\Request;

class InicioController extends Controller
{
    /** Ubicación por defecto en la demo cuando el navegador no da una ubicación en Lima (cerca de Av. Risso, Lince). */
    public const UBICACION_DEMO = [-12.0822, -77.0368];

    private function rutaElegida(Request $request): Ruta
    {
        $id = $request->integer('ruta') ?: $request->user()->favoritos()->value('ruta_id');

        return Ruta::with('linea', 'paraderos')->find($id) ?? Ruta::with('linea', 'paraderos')->firstOrFail();
    }

    private function paraderoElegido(Request $request, Ruta $ruta): Paradero
    {
        $paraderos = $ruta->paraderos;
        $id = $request->integer('paradero');
        if ($id && $p = $paraderos->firstWhere('id', $id)) {
            return $p;
        }
        $espera = $request->user()->esperas()->where('estado', 'esperando')->where('ruta_id', $ruta->id)->first();
        if ($espera && $p = $paraderos->firstWhere('id', $espera->paradero_id)) {
            return $p;
        }

        return $paraderos->firstWhere('nombre', 'Av. Javier Prado')
            ?? $paraderos->get(intdiv($paraderos->count(), 2));
    }

    public function inicio(Request $request)
    {
        $ruta = $this->rutaElegida($request);
        $paradero = $this->paraderoElegido($request, $ruta);

        return view('pasajero.inicio', [
            'ruta' => $ruta,
            'rutas' => Ruta::with('linea')->get(),
            'paradero' => $paradero,
            'espera' => $request->user()->esperas()->where('estado', 'esperando')->with('paradero', 'ruta.linea')->latest()->first(),
        ]);
    }

    public function rutas(Request $request)
    {
        $favoritos = $request->user()->favoritos()->pluck('ruta_id');
        $rutas = Ruta::with('linea')->withCount(['viajesEnCurso', 'paraderos'])->get();

        return view('pasajero.rutas', compact('rutas', 'favoritos'));
    }

    public function ruta(Request $request, Ruta $ruta)
    {
        $ruta->load('linea', 'paraderos');

        return view('pasajero.ruta', [
            'ruta' => $ruta,
            'paradero' => $this->paraderoElegido($request, $ruta),
            'favorito' => $request->user()->favoritos()->where('ruta_id', $ruta->id)->exists(),
        ]);
    }

    public function planificar(Request $request)
    {
        $paraderos = Paradero::orderBy('nombre')->get()->unique('nombre')->values();
        $destino = $request->filled('destino') ? Paradero::find($request->integer('destino')) : null;
        $lat = $request->filled('lat') ? (float) $request->input('lat') : self::UBICACION_DEMO[0];
        $lng = $request->filled('lng') ? (float) $request->input('lng') : self::UBICACION_DEMO[1];
        $opciones = collect();

        if ($destino) {
            $rutas = Ruta::with('linea', 'paraderos')
                ->whereHas('paraderos', fn ($q) => $q->where('nombre', $destino->nombre))->get();

            foreach ($rutas as $ruta) {
                $fin = $ruta->paraderos->firstWhere('nombre', $destino->nombre);
                $antes = $ruta->paraderos->filter(fn ($p) => $p->pivot->orden < $fin->pivot->orden);
                if ($antes->isEmpty()) {
                    continue;
                }
                $subida = $antes->sortBy(fn ($p) => Seguimiento::distancia($lat, $lng, $p->lat, $p->lng))->first();
                $caminata = (int) round(Seguimiento::distancia($lat, $lng, $subida->lat, $subida->lng) * 1.25);
                $metrosBus = $fin->pivot->distancia_m - $subida->pivot->distancia_m;
                $minCaminata = (int) max(1, ceil($caminata / 80));
                $minBus = (int) max(1, ceil($metrosBus / 6.5 / 60));

                $salidas = $ruta->viajesEnCurso()->with('vehiculo', 'ruta.paraderos')->get()
                    ->map(fn ($v) => Seguimiento::minutos($v, Seguimiento::metrosHasta($v, $subida->pivot->distancia_m)))
                    ->filter(fn ($m) => $m !== null)->unique()->sort()->values();
                $frecuencia = $ruta->horarios()->value('frecuencia_min') ?? 8;
                while ($salidas->count() < 3) {
                    $salidas->push(($salidas->last() ?? 0) + $frecuencia);
                }

                $opciones->push([
                    'ruta' => $ruta,
                    'subida' => $subida,
                    'bajada' => $fin,
                    'caminata_m' => $caminata,
                    'min_caminata' => $minCaminata,
                    'min_bus' => $minBus,
                    'paradas' => $fin->pivot->orden - $subida->pivot->orden,
                    'total' => $minCaminata + $minBus,
                    'salidas' => $salidas->take(3),
                ]);
            }
            $opciones = $opciones->sortBy('total')->values();
        }

        return view('pasajero.planificar', compact('paraderos', 'destino', 'opciones', 'lat', 'lng'));
    }

    public function favoritos(Request $request)
    {
        $rutas = Ruta::with('linea')->withCount('viajesEnCurso')
            ->whereIn('id', $request->user()->favoritos()->pluck('ruta_id'))->get();

        return view('pasajero.favoritos', compact('rutas'));
    }

    public function alternarFavorito(Request $request, Ruta $ruta)
    {
        $fav = $request->user()->favoritos()->where('ruta_id', $ruta->id)->first();
        $fav ? $fav->delete() : $request->user()->favoritos()->create(['ruta_id' => $ruta->id]);

        return back()->with('ok', $fav ? 'Ruta quitada de favoritos.' : 'Ruta guardada en favoritos.');
    }

    public function mas(Request $request)
    {
        $viajes = Validacion::with('viaje.ruta.linea', 'viaje.vehiculo', 'paradero', 'pago')
            ->where('user_id', $request->user()->id)->latest()->take(10)->get();

        return view('pasajero.mas', compact('viajes'));
    }

    public function esperar(Request $request)
    {
        $datos = $request->validate([
            'ruta_id' => ['required', 'exists:rutas,id'],
            'paradero_id' => ['required', 'exists:paraderos,id'],
            'personas' => ['nullable', 'integer', 'between:1,6'],
        ]);
        $request->user()->esperas()->where('estado', 'esperando')->update(['estado' => 'cancelado']);
        Espera::create([...$datos, 'user_id' => $request->user()->id, 'personas' => $datos['personas'] ?? 1]);

        return back()->with('ok', 'Listo: el chofer sabe que lo esperas en el paradero.');
    }

    public function cancelarEspera(Request $request)
    {
        $request->user()->esperas()->where('estado', 'esperando')->update(['estado' => 'cancelado']);

        return back()->with('ok', 'Aviso cancelado.');
    }

    /** El pasajero dice qué tan lleno va el bus. Solo puede hacerlo si pagó en ese viaje. */
    public function reportarOcupacion(Request $request)
    {
        $datos = $request->validate([
            'viaje_id' => ['required', 'exists:viajes,id'],
            'nivel' => ['required', 'integer', 'between:1,5'],
        ]);
        $pago = Validacion::where('viaje_id', $datos['viaje_id'])->where('user_id', $request->user()->id)->exists();
        abort_unless($pago, 403, 'Solo puede reportar quien pagó en este bus.');

        ReporteOcupacion::updateOrCreate(
            ['viaje_id' => $datos['viaje_id'], 'user_id' => $request->user()->id],
            ['nivel' => $datos['nivel']],
        );

        return $request->expectsJson()
            ? response()->json(['ok' => true, 'etiqueta' => ReporteOcupacion::NIVELES[$datos['nivel']]])
            : back()->with('ok', '¡Gracias por avisar!');
    }

    /** Lo consulta cada página del pasajero: saldo y si hay un pasaje recién pagado sin calificar. */
    public function estado(Request $request)
    {
        $user = $request->user();
        $validacion = Validacion::with('viaje.ruta.linea', 'viaje.vehiculo', 'pago')
            ->where('user_id', $user->id)
            ->where('created_at', '>=', now()->subMinutes(60))
            ->whereHas('viaje', fn ($q) => $q->where('estado', 'en_curso'))
            ->latest()->first();

        $pendiente = null;
        if ($validacion && ! ReporteOcupacion::where('viaje_id', $validacion->viaje_id)->where('user_id', $user->id)->exists()) {
            $pendiente = [
                'viaje_id' => $validacion->viaje_id,
                'ruta' => $validacion->viaje->ruta->linea->codigo,
                'placa' => $validacion->viaje->vehiculo->placa,
                'monto' => number_format($validacion->pago->monto, 2),
                'hora' => $validacion->created_at->format('H:i'),
            ];
        }

        return response()->json([
            'saldo' => number_format($user->billetera?->saldo ?? 0, 2),
            'pendiente' => $pendiente,
        ]);
    }
}
