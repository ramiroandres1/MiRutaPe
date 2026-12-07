<?php

namespace App\Http\Controllers;

use App\Models\Espera;
use App\Models\Pago;
use App\Models\PosicionGps;
use App\Models\User;
use App\Models\Validacion;
use App\Models\Viaje;
use App\Services\Seguimiento;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ChoferController extends Controller
{
    private function viajeActual(Request $request): ?Viaje
    {
        return Viaje::with('ruta.linea', 'ruta.paraderos', 'vehiculo')
            ->where('chofer_id', $request->user()->id)->where('estado', 'en_curso')->latest('inicio')->first();
    }

    public function inicio(Request $request)
    {
        $user = $request->user();
        $viaje = $this->viajeActual($request);
        if ($viaje) {
            return view('chofer.viaje', compact('viaje'));
        }

        $vehiculo = $user->vehiculoAsignado()->with('ruta.linea', 'ruta.paraderos', 'ruta.horarios')->first();
        $hoy = Viaje::where('chofer_id', $user->id)->whereDate('inicio', today())->where('estado', 'cerrado');
        $resumen = [
            'viajes' => (clone $hoy)->count(),
            'pasajeros' => Validacion::whereIn('viaje_id', (clone $hoy)->pluck('id'))->count(),
        ];

        return view('chofer.iniciar', compact('vehiculo', 'resumen'));
    }

    public function iniciar(Request $request)
    {
        $vehiculo = $request->user()->vehiculoAsignado;
        abort_unless($vehiculo && $vehiculo->ruta_id, 422, 'No tienes un vehículo con ruta asignada.');

        if (! $this->viajeActual($request)) {
            Viaje::where('vehiculo_id', $vehiculo->id)->where('estado', 'en_curso')
                ->update(['estado' => 'cerrado', 'fin' => now()]);
            Viaje::create([
                'ruta_id' => $vehiculo->ruta_id,
                'vehiculo_id' => $vehiculo->id,
                'chofer_id' => $request->user()->id,
                'inicio' => now(),
                'estado' => 'en_curso',
                'velocidad_ms' => 7.0,
            ]);
        }

        return redirect()->route('chofer.inicio');
    }

    public function cerrar(Request $request)
    {
        $viaje = $this->viajeActual($request);
        if ($viaje) {
            $viaje->update(['estado' => 'cerrado', 'fin' => now()]);
            $pasajeros = $viaje->validaciones()->count();
            $total = $viaje->validaciones()->join('pagos', 'pagos.id', '=', 'validaciones.pago_id')->sum('pagos.monto');

            return redirect()->route('chofer.inicio')
                ->with('ok', "Ruta cerrada: {$pasajeros} pasajeros, S/ ".number_format($total, 2).' recaudados.');
        }

        return redirect()->route('chofer.inicio');
    }

    /** Lo consulta la pantalla del chofer cada pocos segundos. */
    public function estado(Request $request)
    {
        $viaje = $this->viajeActual($request);
        if (! $viaje) {
            return response()->json(['cerrado' => true]);
        }

        $ruta = $viaje->ruta;
        $estado = Seguimiento::estado($viaje);
        $avance = $estado['avance_m'];
        $total = Seguimiento::geometria($ruta)['total'];

        // GPS simulado: se guarda como si llegara del celular (máx. una posición cada 5 s).
        $ultima = $viaje->posiciones()->latest('created_at')->value('created_at');
        if (! $ultima || now()->diffInSeconds($ultima, true) >= 5) {
            PosicionGps::create(['viaje_id' => $viaje->id, 'lat' => $estado['lat'], 'lng' => $estado['lng'],
                'velocidad' => $estado['velocidad'], 'created_at' => now()]);
        }

        $esperas = Espera::where('ruta_id', $ruta->id)->where('estado', 'esperando')
            ->selectRaw('paradero_id, SUM(personas) as personas, COUNT(*) as avisos')
            ->groupBy('paradero_id')->get()->keyBy('paradero_id');

        $paraderos = $ruta->paraderos->map(function ($p) use ($viaje, $avance, $esperas) {
            $metros = $p->pivot->distancia_m - $avance;

            return [
                'id' => $p->id,
                'nombre' => $p->nombre,
                'orden' => $p->pivot->orden,
                'lat' => $p->lat,
                'lng' => $p->lng,
                'pasado' => $metros < -15,
                'metros' => (int) max(0, $metros),
                'minutos' => Seguimiento::minutos($viaje, max(0, $metros)),
                'esperan' => (int) ($esperas[$p->id]->personas ?? 0),
            ];
        })->values();

        $proximas = $paraderos->filter(fn ($p) => ! $p['pasado'] && $p['esperan'] > 0)->values();
        $segundos = now()->getTimestamp() - $viaje->inicio->getTimestamp();
        $desvio = (int) round(($segundos - $avance / 6.5) / 60);

        return response()->json([
            ...$estado,
            'a_bordo' => $viaje->a_bordo,
            'capacidad' => $viaje->vehiculo->capacidad,
            'paraderos' => $paraderos,
            'solicitudes' => $proximas->take(4),
            'personas_esperando' => $proximas->sum('esperan'),
            'fin_de_ruta' => $avance >= $total - 20,
            'desvio_min' => $desvio,
            'recaudado' => number_format($viaje->validaciones()->join('pagos', 'pagos.id', '=', 'validaciones.pago_id')->sum('pagos.monto'), 2),
            'pasajeros' => $viaje->validaciones()->count(),
        ]);
    }

    /** El chofer confirma que recogió a los pasajeros que esperaban en un paradero. */
    public function recogida(Request $request)
    {
        $request->validate(['paradero_id' => ['required', 'integer']]);
        $viaje = $this->viajeActual($request);
        abort_unless($viaje, 422);

        $esperas = Espera::where('ruta_id', $viaje->ruta_id)->where('paradero_id', $request->integer('paradero_id'))
            ->where('estado', 'esperando');
        $personas = (int) (clone $esperas)->sum('personas');
        $esperas->update(['estado' => 'recogido', 'viaje_id' => $viaje->id]);

        return response()->json(['ok' => true, 'personas' => $personas, 'hora' => now()->format('H:i')]);
    }

    /** Escaneo del QR del pasajero: verifica saldo, cobra el pasaje y registra la validación (CU05). */
    public function validar(Request $request)
    {
        $request->validate(['codigo' => ['required', 'string', 'max:60']]);
        $viaje = $this->viajeActual($request);
        if (! $viaje) {
            return response()->json(['ok' => false, 'mensaje' => 'Primero inicia la ruta.'], 422);
        }

        $codigo = strtoupper(trim($request->input('codigo')));
        $pasajero = User::where('qr_token', $codigo)->where('rol', 'pasajero')->with('billetera')->first();
        if (! $pasajero) {
            return response()->json(['ok' => false, 'mensaje' => 'Código QR no válido.'], 422);
        }
        if (Validacion::where('viaje_id', $viaje->id)->where('user_id', $pasajero->id)->exists()) {
            return response()->json(['ok' => false, 'mensaje' => 'Este QR ya pagó en este viaje.'], 422);
        }
        $tarifa = (float) $viaje->ruta->tarifa;
        if ((float) $pasajero->billetera->saldo < $tarifa) {
            return response()->json(['ok' => false, 'mensaje' => "Saldo insuficiente ({$pasajero->primerNombre()} tiene S/ ".number_format($pasajero->billetera->saldo, 2).'). Debe recargar.'], 422);
        }

        $estado = Seguimiento::estado($viaje);
        $paradero = Seguimiento::paraderoCercano($viaje->ruta, $estado['lat'], $estado['lng']);

        DB::transaction(function () use ($viaje, $pasajero, $tarifa, $paradero) {
            $pago = Pago::create(['billetera_id' => $pasajero->billetera->id, 'tipo' => 'pasaje', 'metodo' => 'saldo',
                'monto' => $tarifa, 'referencia' => 'Viaje #'.$viaje->id, 'estado' => 'aprobado']);
            Validacion::create(['viaje_id' => $viaje->id, 'user_id' => $pasajero->id, 'pago_id' => $pago->id,
                'paradero_id' => $paradero?->id]);
            $pasajero->billetera->decrement('saldo', $tarifa);
            $viaje->increment('a_bordo');
            Espera::where('user_id', $pasajero->id)->where('estado', 'esperando')
                ->update(['estado' => 'recogido', 'viaje_id' => $viaje->id]);
        });

        return response()->json([
            'ok' => true,
            'mensaje' => 'Pasaje pagado',
            'pasajero' => $pasajero->name,
            'monto' => number_format($tarifa, 2),
            'a_bordo' => $viaje->fresh()->a_bordo,
        ]);
    }

    /** Ajuste manual de pasajeros a bordo: positivo = bajaron, negativo = subieron sin app. */
    public function bajadas(Request $request)
    {
        $request->validate(['cantidad' => ['required', 'integer', 'between:-10,10']]);
        $viaje = $this->viajeActual($request);
        abort_unless($viaje, 422);
        $viaje->update(['a_bordo' => max(0, $viaje->a_bordo - $request->integer('cantidad'))]);

        return response()->json(['ok' => true, 'a_bordo' => $viaje->a_bordo]);
    }
}
