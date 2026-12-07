<?php

namespace App\Http\Controllers;

use App\Models\Billetera;
use App\Models\Empresa;
use App\Models\Pago;
use App\Models\Ruta;
use App\Models\User;
use App\Models\Vehiculo;
use App\Models\Viaje;
use App\Services\Seguimiento;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Panel web del dueño (propietario) y del administrador.
 * El dueño solo ve sus vehículos; el administrador ve toda la flota y las recargas.
 */
class PanelController extends Controller
{
    /** Reparto de lo recaudado. Es una decisión abierta del proyecto; aquí 70 % dueño y 30 % chofer. */
    public const REPARTO_PROPIETARIO = 0.70;

    private function esAdmin(Request $request): bool
    {
        return $request->user()->rol === 'admin';
    }

    private function vehiculos(Request $request)
    {
        return Vehiculo::query()->when(! $this->esAdmin($request),
            fn ($q) => $q->where('propietario_id', $request->user()->id));
    }

    /** Pasajes cobrados (pagos unidos a su validación y viaje), filtrados por los vehículos visibles. */
    private function pasajes(array $ids)
    {
        return DB::table('validaciones')
            ->join('pagos', 'pagos.id', '=', 'validaciones.pago_id')
            ->join('viajes', 'viajes.id', '=', 'validaciones.viaje_id')
            ->whereIn('viajes.vehiculo_id', $ids);
    }

    public function inicio(Request $request)
    {
        $vehiculos = $this->vehiculos($request)->with('ruta.linea', 'chofer')->orderBy('placa')->get();
        $ids = $vehiculos->pluck('id')->all();
        $hoy = today();

        $porVehiculo = $this->pasajes($ids)->whereDate('validaciones.created_at', $hoy)
            ->selectRaw('viajes.vehiculo_id, COUNT(*) as pasajeros, SUM(pagos.monto) as total')
            ->groupBy('viajes.vehiculo_id')->get()->keyBy('vehiculo_id');
        $viajesHoy = Viaje::whereIn('vehiculo_id', $ids)->whereDate('inicio', $hoy)
            ->selectRaw('vehiculo_id, COUNT(*) as total')->groupBy('vehiculo_id')->pluck('total', 'vehiculo_id');
        $enCurso = Viaje::with('ruta.paraderos', 'vehiculo')->whereIn('vehiculo_id', $ids)
            ->where('estado', 'en_curso')->get()->keyBy('vehiculo_id');

        $filas = $vehiculos->map(function ($v) use ($porVehiculo, $viajesHoy, $enCurso) {
            $total = (float) ($porVehiculo[$v->id]->total ?? 0);
            $viaje = $enCurso[$v->id] ?? null;

            return [
                'vehiculo' => $v,
                'en_ruta' => (bool) $viaje,
                'ocupacion' => $viaje ? Seguimiento::ocupacion($viaje) : null,
                'a_bordo' => $viaje?->a_bordo,
                'viajes' => (int) ($viajesHoy[$v->id] ?? 0),
                'pasajeros' => (int) ($porVehiculo[$v->id]->pasajeros ?? 0),
                'total' => $total,
                'propietario' => round($total * self::REPARTO_PROPIETARIO, 2),
                'chofer' => round($total * (1 - self::REPARTO_PROPIETARIO), 2),
            ];
        });

        // Últimos 7 días
        $desde = $hoy->copy()->subDays(6);
        $porDia = $this->pasajes($ids)->where('validaciones.created_at', '>=', $desde)
            ->selectRaw('DATE(validaciones.created_at) as dia, SUM(pagos.monto) as total, COUNT(*) as pasajeros')
            ->groupBy('dia')->get()->keyBy('dia');
        $semana = collect(range(6, 0))->map(function ($d) use ($hoy, $porDia) {
            $fecha = $hoy->copy()->subDays($d);
            $fila = $porDia[$fecha->toDateString()] ?? null;

            return ['fecha' => $fecha, 'total' => (float) ($fila->total ?? 0), 'pasajeros' => (int) ($fila->pasajeros ?? 0)];
        });

        $recargas = null;
        if ($this->esAdmin($request)) {
            $recargas = Pago::where('tipo', 'recarga')->where('estado', 'aprobado')->where('created_at', '>=', $desde)
                ->selectRaw('metodo, COUNT(*) as cantidad, SUM(monto) as total')->groupBy('metodo')
                ->orderByDesc('total')->get();
        }

        return view('panel.inicio', [
            'filas' => $filas,
            'semana' => $semana,
            'recargas' => $recargas,
            'kpi' => [
                'recaudado' => $filas->sum('total'),
                'pasajeros' => $filas->sum('pasajeros'),
                'viajes' => $filas->sum('viajes'),
                'en_ruta' => $filas->where('en_ruta', true)->count(),
                'flota' => $filas->count(),
                'ayer' => $semana[5]['total'],
                'saldo_billeteras' => $this->esAdmin($request) ? (float) Billetera::sum('saldo') : null,
            ],
            'reparto' => self::REPARTO_PROPIETARIO,
        ]);
    }

    /** Posición de los buses visibles para el mapa del panel. */
    public function buses(Request $request)
    {
        $ids = $this->vehiculos($request)->pluck('id');
        $buses = Viaje::with('ruta.linea', 'ruta.paraderos', 'vehiculo', 'chofer')
            ->whereIn('vehiculo_id', $ids)->where('estado', 'en_curso')->get()
            ->map(fn ($v) => [
                ...Seguimiento::estado($v),
                'ruta' => $v->ruta->linea->codigo,
                'color' => $v->ruta->color,
                'chofer' => $v->chofer?->name,
                'a_bordo' => $v->a_bordo,
                'capacidad' => $v->vehiculo->capacidad,
            ]);
        $rutas = Ruta::with('linea')->whereIn('id', $this->vehiculos($request)->pluck('ruta_id'))->get()
            ->map(fn ($r) => ['id' => $r->id, 'codigo' => $r->linea->codigo, 'color' => $r->color, 'recorrido' => $r->recorrido]);

        return response()->json(['buses' => $buses, 'rutas' => $rutas]);
    }

    public function flota(Request $request)
    {
        $vehiculos = $this->vehiculos($request)->with('ruta.linea', 'chofer', 'propietario')
            ->withCount(['viajes as viajes_semana' => fn ($q) => $q->where('inicio', '>=', today()->subDays(6))])
            ->orderBy('placa')->get();

        return view('panel.flota', [
            'vehiculos' => $vehiculos,
            'rutas' => Ruta::with('linea')->get(),
            'propietarios' => User::where('rol', 'propietario')->orderBy('name')->get(),
            'choferes' => User::where('rol', 'chofer')->whereDoesntHave('vehiculoAsignado')->orderBy('name')->get(),
        ]);
    }

    public function guardarVehiculo(Request $request)
    {
        $datos = $request->validate([
            'placa' => ['required', 'regex:/^[A-Z0-9]{3}-[A-Z0-9]{3}$/i', 'unique:vehiculos,placa'],
            'modelo' => ['nullable', 'string', 'max:60'],
            'capacidad' => ['required', 'integer', 'between:10,90'],
            'ruta_id' => ['required', 'exists:rutas,id'],
            'propietario_id' => ['required', 'exists:users,id'],
            'chofer_id' => ['nullable', 'exists:users,id'],
        ], ['placa.regex' => 'La placa tiene el formato ABC-123.']);
        $datos['placa'] = strtoupper($datos['placa']);
        Vehiculo::create([...$datos, 'empresa_id' => Empresa::value('id')]);

        return back()->with('ok', "Vehículo {$datos['placa']} registrado.");
    }

    public function choferes()
    {
        $choferes = User::where('rol', 'chofer')->with('vehiculoAsignado.ruta.linea')
            ->withCount(['viajes as viajes_semana' => fn ($q) => $q->where('inicio', '>=', today()->subDays(6))])
            ->orderBy('name')->get();

        return view('panel.choferes', compact('choferes'));
    }

    public function guardarChofer(Request $request)
    {
        $datos = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'dni' => ['required', 'digits:8', 'unique:users,dni'],
            'telefono' => ['nullable', 'digits:9'],
            'email' => ['required', 'email', 'unique:users,email'],
        ]);
        User::create([...$datos, 'rol' => 'chofer', 'password' => 'demo1234']);

        return back()->with('ok', "Chofer {$datos['name']} registrado. Contraseña inicial: demo1234.");
    }

    public function rutas()
    {
        $rutas = Ruta::with('linea.empresa', 'paraderos', 'horarios')->withCount('viajesEnCurso')->get();

        return view('panel.rutas', compact('rutas'));
    }

    public function pagos(Request $request)
    {
        $admin = $this->esAdmin($request);
        $ids = $this->vehiculos($request)->pluck('id');

        $pagos = Pago::with('billetera.user', 'validacion.viaje.vehiculo', 'validacion.viaje.ruta.linea')
            ->when(! $admin, fn ($q) => $q->where('tipo', 'pasaje')
                ->whereHas('validacion.viaje', fn ($v) => $v->whereIn('vehiculo_id', $ids)))
            ->when($request->filled('tipo'), fn ($q) => $q->where('tipo', $request->input('tipo')))
            ->when($request->filled('metodo'), fn ($q) => $q->where('metodo', $request->input('metodo')))
            ->latest()->paginate(25)->withQueryString();

        return view('panel.pagos', compact('pagos', 'admin'));
    }
}
