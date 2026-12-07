<?php

namespace Database\Seeders;

use App\Models\Billetera;
use App\Models\Empresa;
use App\Models\Espera;
use App\Models\Horario;
use App\Models\Linea;
use App\Models\Pago;
use App\Models\Paradero;
use App\Models\ReporteOcupacion;
use App\Models\Ruta;
use App\Models\User;
use App\Models\Validacion;
use App\Models\Vehiculo;
use App\Models\Viaje;
use App\Services\Seguimiento;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Datos de demostración. Las rutas son de ejemplo: siguen avenidas reales de Lima
 * (Av. Arequipa y Av. Javier Prado), pero los paraderos y horarios son inventados.
 *
 * Cuentas de prueba (contraseña: demo1234):
 *   pasajero@miruta.pe · chofer@miruta.pe · dueno@miruta.pe · admin@miruta.pe
 */
class DatabaseSeeder extends Seeder
{
    private const CLAVE = 'demo1234';

    /** Todo en una transacción y la contraseña cifrada una sola vez: así la siembra tarda segundos también en SQLite. */
    public function run(): void
    {
        $this->clave = Hash::make(self::CLAVE);
        DB::transaction(fn () => $this->sembrar());
    }

    private string $clave;

    private function sembrar(): void
    {
        mt_srand(2026);

        // --- Usuarios principales ---
        $lucia = User::create(['name' => 'Lucía Ramos', 'dni' => '70000001', 'telefono' => '987654321',
            'rol' => 'pasajero', 'email' => 'pasajero@miruta.pe', 'password' => $this->clave]);
        $carlos = User::create(['name' => 'Carlos Quispe', 'dni' => '40000001', 'telefono' => '912345678',
            'rol' => 'chofer', 'email' => 'chofer@miruta.pe', 'password' => $this->clave]);
        $jorge = User::create(['name' => 'Jorge Mendoza', 'dni' => '10000001', 'telefono' => '999111222',
            'rol' => 'propietario', 'email' => 'dueno@miruta.pe', 'password' => $this->clave]);
        User::create(['name' => 'Administración Mi Ruta', 'dni' => '00000001',
            'rol' => 'admin', 'email' => 'admin@miruta.pe', 'password' => $this->clave]);
        $rosa = User::create(['name' => 'Rosa Huamán', 'dni' => '10000002',
            'rol' => 'propietario', 'email' => 'rosa@miruta.pe', 'password' => $this->clave]);

        $nombresChofer = ['Miguel Torres', 'Pedro Salazar', 'Luis Chávez', 'Javier Flores', 'Andrés Rojas'];
        $choferes = collect($nombresChofer)->map(fn ($n, $i) => User::create([
            'name' => $n, 'dni' => (string) (40000002 + $i), 'rol' => 'chofer',
            'email' => 'chofer'.($i + 2).'@miruta.pe', 'password' => $this->clave,
        ]));

        $nombres = ['Ana', 'José', 'María', 'Diego', 'Carmen', 'Renzo', 'Valeria', 'Bruno', 'Sofía', 'Kevin',
            'Daniela', 'Óscar', 'Paola', 'Gonzalo', 'Fiorella', 'Martín', 'Milagros', 'Iván', 'Camila', 'Hugo',
            'Ximena', 'Raúl', 'Gabriela', 'Franco', 'Lorena', 'Sebastián', 'Patricia', 'Aldo', 'Rocío', 'Elmer',
            'Nadia', 'Piero', 'Silvia', 'César', 'Brenda', 'Víctor', 'Andrea', 'Jhon', 'Katherine', 'Walter'];
        $apellidos = ['García', 'Flores', 'Quispe', 'Rojas', 'Mamani', 'Vargas', 'Castillo', 'Paredes', 'Díaz', 'Ríos'];
        $pasajeros = collect([$lucia]);
        foreach ($nombres as $i => $n) {
            $pasajeros->push(User::create([
                'name' => $n.' '.$apellidos[$i % 10], 'dni' => (string) (70000002 + $i), 'rol' => 'pasajero',
                'email' => 'pasajero'.($i + 2).'@miruta.pe', 'password' => $this->clave,
            ]));
        }

        // --- Empresa, líneas y rutas ---
        $empresa = Empresa::create(['ruc' => '20601234567', 'razon_social' => 'Transportes Lima Sur S.A.C.', 'telefono' => '014567890']);
        $linea24 = Linea::create(['empresa_id' => $empresa->id, 'codigo' => '24A', 'nombre' => 'Línea 24A']);
        $linea15 = Linea::create(['empresa_id' => $empresa->id, 'codigo' => '15', 'nombre' => 'Línea 15']);

        $r24 = $this->crearRuta($linea24, 'Ruta 24A', 'Centro', 'Miraflores', 2.00, '#F59E0B', [
            [-12.05170, -77.03460, 'Centro', 'Plaza San Martín'],
            [-12.05420, -77.03550],
            [-12.05720, -77.03640, 'Paseo Colón', 'Paseo Colón y Jr. Belén'],
            [-12.06050, -77.03730],
            [-12.06420, -77.03700, 'Av. 28 de Julio', 'Av. Arequipa y Av. 28 de Julio'],
            [-12.06900, -77.03650],
            [-12.07350, -77.03590, 'Santa Beatriz', 'Av. Arequipa cdra. 12'],
            [-12.07800, -77.03530],
            [-12.08100, -77.03490, 'Av. Risso', 'Av. Arequipa y Av. Risso'],
            [-12.08500, -77.03430],
            [-12.08800, -77.03390],
            [-12.09050, -77.03360, 'Av. Javier Prado', 'Av. Arequipa y Av. Javier Prado'],
            [-12.09450, -77.03320],
            [-12.09850, -77.03280, 'Av. Aramburú', 'Av. Arequipa y Av. Aramburú'],
            [-12.10300, -77.03230],
            [-12.10700, -77.03170],
            [-12.11100, -77.03110, 'Av. Angamos', 'Av. Arequipa y Av. Angamos'],
            [-12.11500, -77.03050],
            [-12.11800, -77.03000],
            [-12.11980, -77.02980, 'Óvalo de Miraflores', 'Óvalo de Miraflores'],
            [-12.12180, -77.02960, 'Miraflores', 'Parque Kennedy'],
        ]);

        $r15 = $this->crearRuta($linea15, 'Ruta 15', 'San Isidro', 'Monterrico', 2.50, '#2563EB', [
            [-12.09050, -77.03360, 'Av. Javier Prado', 'Av. Arequipa y Av. Javier Prado'],
            [-12.09120, -77.02950],
            [-12.09160, -77.02620, 'Paseo de la República', 'Av. Javier Prado y Vía Expresa'],
            [-12.09140, -77.02100],
            [-12.09100, -77.01500],
            [-12.09060, -77.01000, 'Av. Las Artes', 'Av. Javier Prado y Av. Las Artes'],
            [-12.09030, -77.00380, 'Av. Aviación', 'Av. Javier Prado y Av. Aviación'],
            [-12.08960, -76.99700, 'Av. San Luis', 'Av. Javier Prado y Av. San Luis'],
            [-12.08880, -76.99000],
            [-12.08780, -76.98300, 'Av. Circunvalación', 'Av. Javier Prado y Av. Circunvalación'],
            [-12.08650, -76.97800],
            [-12.08560, -76.97500, 'Monterrico', 'Frente al Jockey Plaza'],
        ]);

        foreach ([$r24, $r15] as $ruta) {
            Horario::create(['ruta_id' => $ruta->id, 'hora_inicio' => '05:30', 'hora_fin' => '23:00', 'frecuencia_min' => 8]);
        }

        // --- Flota ---
        $flota = [
            ['ABC-123', 'Hyundai County', $r24, $jorge, $carlos],
            ['B2X-451', 'Mercedes-Benz Sprinter', $r24, $jorge, $choferes[0]],
            ['C7M-882', 'Hyundai County', $r24, $jorge, $choferes[1]],
            ['D4K-219', 'Toyota Coaster', $r24, $rosa, $choferes[2]],
            ['F1P-330', 'Mercedes-Benz Sprinter', $r15, $rosa, $choferes[3]],
            ['G8R-774', 'Hyundai County', $r15, $rosa, $choferes[4]],
        ];
        $vehiculos = collect($flota)->map(fn ($f) => Vehiculo::create([
            'empresa_id' => $empresa->id, 'placa' => $f[0], 'modelo' => $f[1], 'ruta_id' => $f[2]->id,
            'propietario_id' => $f[3]->id, 'chofer_id' => $f[4]->id, 'capacidad' => 32,
        ]));

        // --- Historial de 7 días (viajes cerrados con pasajes cobrados) ---
        $billeteras = Billetera::whereIn('user_id', $pasajeros->pluck('id'))->pluck('id', 'user_id');
        foreach (range(7, 1) as $diasAtras) {
            foreach ($vehiculos as $v) {
                $ruta = $v->ruta_id === $r24->id ? $r24 : $r15;
                $hora = Carbon::today()->subDays($diasAtras)->setTime(6, mt_rand(0, 40));
                for ($n = 0; $n < 6; $n++) {
                    $this->viajeCerrado($v, $ruta, $hora->copy(), $pasajeros, $billeteras);
                    $hora->addMinutes(mt_rand(90, 140));
                }
            }
        }
        // Viajes de hoy ya terminados
        foreach ($vehiculos->slice(1) as $v) {
            $ruta = $v->ruta_id === $r24->id ? $r24 : $r15;
            $hora = Carbon::today()->setTime(6, mt_rand(0, 30));
            while ($hora->copy()->addMinutes(40)->lt(now()->subMinutes(30)) && $hora->hour < 21) {
                $this->viajeCerrado($v, $ruta, $hora->copy(), $pasajeros, $billeteras);
                $hora->addMinutes(mt_rand(90, 130));
            }
        }

        // --- Recargas de los pasajeros (los 4 métodos) ---
        $metodos = ['yape', 'yape', 'yape', 'plin', 'plin', 'tarjeta', 'tarjeta', 'transferencia'];
        $filas = [];
        foreach ($billeteras as $billeteraId) {
            foreach (range(1, mt_rand(3, 6)) as $i) {
                $fecha = now()->subDays(mt_rand(0, 8))->subMinutes(mt_rand(0, 900));
                $filas[] = ['billetera_id' => $billeteraId, 'tipo' => 'recarga', 'metodo' => $metodos[array_rand($metodos)],
                    'monto' => [10, 10, 20, 20, 30, 50][mt_rand(0, 5)], 'referencia' => 'DEMO-'.strtoupper(bin2hex(random_bytes(4))),
                    'estado' => 'aprobado', 'created_at' => $fecha, 'updated_at' => $fecha];
            }
        }
        foreach (array_chunk($filas, 500) as $lote) {
            Pago::insert($lote);
        }
        // Saldo de ejemplo (el historial es inventado, así que no se recalcula desde los pagos)
        foreach ($billeteras as $billeteraId) {
            Billetera::whereKey($billeteraId)->update(['saldo' => mt_rand(4, 80) / 2]);
        }
        Billetera::where('user_id', $lucia->id)->update(['saldo' => 15.50]);

        // --- Buses circulando ahora (GPS simulado, recorren la ruta en bucle) ---
        $enRuta = [[$vehiculos[1], $r24, 0.05], [$vehiculos[2], $r24, 0.40], [$vehiculos[3], $r24, 0.72],
            [$vehiculos[4], $r15, 0.15], [$vehiculos[5], $r15, 0.62]];
        $niveles = [[2, 2, 3], [3, 3, 4, 3], [4, 5, 4], [1, 2], [3, 2, 3]];
        foreach ($enRuta as $i => [$v, $ruta, $fraccion]) {
            $viaje = Viaje::create([
                'ruta_id' => $ruta->id, 'vehiculo_id' => $v->id, 'chofer_id' => $v->chofer_id,
                'inicio' => now()->subMinutes(20), 'estado' => 'en_curso', 'bucle' => true,
                'desfase_m' => (int) ($ruta->longitud_m * $fraccion), 'velocidad_ms' => [6.2, 6.8, 5.9, 7.4, 6.6][$i],
            ]);
            $abordo = $pasajeros->slice(1)->random(mt_rand(10, 24));
            foreach ($abordo as $p) {
                $this->cobrarPasaje($viaje, $ruta, $p, $billeteras[$p->id], now()->subMinutes(mt_rand(1, 18)));
            }
            $viaje->update(['a_bordo' => $abordo->count()]);
            foreach ($niveles[$i] as $k => $nivel) {
                ReporteOcupacion::create(['viaje_id' => $viaje->id, 'user_id' => $abordo->values()[$k]->id,
                    'nivel' => $nivel, 'created_at' => now()->subMinutes(mt_rand(1, 12)), 'updated_at' => now()->subMinutes(mt_rand(1, 12))]);
            }
        }

        // --- Pasajeros esperando en paraderos de la 24A ---
        $paraderos24 = $r24->paraderos()->get()->keyBy('nombre');
        foreach ([['Av. Javier Prado', 3], ['Av. Aramburú', 1], ['Av. Angamos', 2], ['Santa Beatriz', 2]] as $k => [$nombre, $personas]) {
            Espera::create(['user_id' => $pasajeros[30 + $k]->id, 'ruta_id' => $r24->id,
                'paradero_id' => $paraderos24[$nombre]->id, 'personas' => $personas]);
        }

        // Favorito de Lucía
        $lucia->favoritos()->create(['ruta_id' => $r24->id]);
    }

    /** Crea la ruta con su recorrido; los puntos con nombre son paraderos. */
    private function crearRuta(Linea $linea, string $nombre, string $origen, string $destino, float $tarifa, string $color, array $puntos): Ruta
    {
        $ruta = Ruta::create([
            'linea_id' => $linea->id, 'nombre' => $nombre, 'origen' => $origen, 'destino' => $destino,
            'recorrido' => array_map(fn ($p) => [$p[0], $p[1]], $puntos), 'tarifa' => $tarifa, 'color' => $color,
        ]);
        $g = Seguimiento::geometria($ruta);
        $orden = 1;
        foreach ($puntos as $i => $p) {
            if (! isset($p[2])) {
                continue;
            }
            $paradero = Paradero::firstOrCreate(['nombre' => $p[2], 'lat' => $p[0], 'lng' => $p[1]], ['calles' => $p[3]]);
            $ruta->paraderos()->attach($paradero->id, ['orden' => $orden++, 'distancia_m' => (int) $g['acumulado'][$i]]);
        }
        $ruta->update(['longitud_m' => (int) $g['total'], 'duracion_estimada' => (int) ceil($g['total'] / 6.5 / 60)]);

        return $ruta;
    }

    private function viajeCerrado(Vehiculo $v, Ruta $ruta, Carbon $inicio, $pasajeros, $billeteras): void
    {
        $viaje = Viaje::create([
            'ruta_id' => $ruta->id, 'vehiculo_id' => $v->id, 'chofer_id' => $v->chofer_id,
            'inicio' => $inicio, 'fin' => $inicio->copy()->addMinutes($ruta->duracion_estimada + mt_rand(2, 10)),
            'estado' => 'cerrado', 'velocidad_ms' => 6.5,
        ]);
        foreach ($pasajeros->random(mt_rand(14, 30)) as $p) {
            $this->cobrarPasaje($viaje, $ruta, $p, $billeteras[$p->id], $inicio->copy()->addMinutes(mt_rand(0, $ruta->duracion_estimada)));
        }
    }

    private function cobrarPasaje(Viaje $viaje, Ruta $ruta, User $pasajero, int $billeteraId, Carbon $cuando): void
    {
        $pago = Pago::create(['billetera_id' => $billeteraId, 'tipo' => 'pasaje', 'metodo' => 'saldo',
            'monto' => $ruta->tarifa, 'referencia' => 'Viaje #'.$viaje->id, 'estado' => 'aprobado',
            'created_at' => $cuando, 'updated_at' => $cuando]);
        $paradero = $ruta->paraderos->random();
        Validacion::create(['viaje_id' => $viaje->id, 'user_id' => $pasajero->id, 'pago_id' => $pago->id,
            'paradero_id' => $paradero->id, 'created_at' => $cuando, 'updated_at' => $cuando]);
    }
}
