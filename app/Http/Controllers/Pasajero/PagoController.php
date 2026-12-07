<?php

namespace App\Http\Controllers\Pasajero;

use App\Http\Controllers\Controller;
use App\Models\Pago;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Billetera y recargas. TODO ES SIMULADO: no hay pasarela ni se cobra dinero real.
 * Cada método tiene su pantalla para mostrar cómo sería el flujo en la app final.
 */
class PagoController extends Controller
{
    public const MONTOS = [5, 10, 20, 50];

    public function billetera(Request $request)
    {
        $user = $request->user()->load('billetera');
        $pagos = $user->billetera->pagos()->with('validacion.viaje.ruta.linea')->latest()->take(15)->get();

        return view('pasajero.pagar', compact('user', 'pagos'));
    }

    public function recargar()
    {
        return view('pasajero.recargar', ['montos' => self::MONTOS]);
    }

    public function metodo(Request $request, string $metodo)
    {
        $monto = $this->monto($request);
        if (! $monto) {
            return redirect()->route('pasajero.recargar')->withErrors(['monto' => 'Elige un monto entre S/ 1 y S/ 500.']);
        }

        return view('pasajero.recargar-metodo', compact('metodo', 'monto'));
    }

    public function confirmar(Request $request, string $metodo)
    {
        $monto = $this->monto($request);
        abort_unless($monto, 422);

        $reglas = match ($metodo) {
            'yape', 'plin' => [
                'celular' => ['required', 'digits:9', 'starts_with:9'],
                'codigo' => ['required', 'digits:6'],
            ],
            'tarjeta' => [
                'numero' => ['required', 'regex:/^[0-9 ]{15,19}$/'],
                'titular' => ['required', 'string', 'max:80'],
                'vencimiento' => ['required', 'regex:/^(0[1-9]|1[0-2])\/[0-9]{2}$/'],
                'cvv' => ['required', 'digits_between:3,4'],
            ],
            'transferencia' => [
                'banco' => ['required', 'in:BCP,Interbank,BBVA,Scotiabank'],
                'operacion' => ['required', 'digits_between:6,12'],
            ],
        };
        $datos = $request->validate($reglas, [
            'celular.*' => 'Ingresa un celular de 9 dígitos que empiece con 9.',
            'codigo.*' => 'El código de aprobación tiene 6 dígitos.',
            'numero.*' => 'Revisa el número de la tarjeta.',
            'vencimiento.*' => 'Usa el formato MM/AA.',
            'cvv.*' => 'El CVV tiene 3 o 4 dígitos.',
            'operacion.*' => 'El número de operación tiene entre 6 y 12 dígitos.',
        ]);

        // Simulación: la tarjeta de prueba que termina en 0002 se rechaza, para mostrar ese caso.
        $rechazado = $metodo === 'tarjeta' && str_ends_with(str_replace(' ', '', $datos['numero']), '0002');
        $billetera = $request->user()->billetera;

        DB::transaction(function () use ($billetera, $metodo, $monto, $rechazado) {
            $billetera->pagos()->create([
                'tipo' => 'recarga',
                'metodo' => $metodo,
                'monto' => $monto,
                'referencia' => 'DEMO-'.Str::upper($metodo).'-'.random_int(100000, 999999),
                'estado' => $rechazado ? 'rechazado' : 'aprobado',
            ]);
            if (! $rechazado) {
                $billetera->increment('saldo', $monto);
            }
        });

        if ($rechazado) {
            return back()->withInput()->withErrors(['numero' => 'Pago rechazado por el banco (tarjeta de prueba 0002). Prueba con otra tarjeta.']);
        }

        return redirect()->route('pasajero.pagar')
            ->with('ok', 'Recarga aprobada: S/ '.number_format($monto, 2).' con '.Pago::METODOS[$metodo].'.');
    }

    private function monto(Request $request): ?float
    {
        $monto = (float) $request->input('monto');

        return $monto >= 1 && $monto <= 500 ? round($monto, 2) : null;
    }
}
