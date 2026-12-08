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
 * Datos de demostración. Las rutas son de ejemplo: siguen avenidas reales de Lima y el Callao
 * (Av. Arequipa, Javier Prado, Salaverry, Del Ejército, Grau en Barranco, Faucett, etc.),
 * pero los paraderos y horarios son inventados.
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

        $nombresChofer = ['Miguel Torres', 'Pedro Salazar', 'Luis Chávez', 'Javier Flores', 'Andrés Rojas',
            'Ricardo Gómez', 'Fernando Ccori', 'Julio Huertas', 'Manuel Palacios', 'Wilmer Soto'];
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

        // Miraflores → Chorrillos (dos rutas)
        $r73 = $this->crearRuta($this->linea($empresa, '73'), 'Ruta 73', 'Miraflores', 'Chorrillos', 2.00, '#16A34A', [
            [-12.12180, -77.02960, 'Miraflores', 'Parque Kennedy'],
            [-12.12420, -77.02970],
            [-12.12620, -77.02980, 'Av. Larco', 'Av. Larco y Av. Benavides'],
            [-12.12950, -77.03000],
            [-12.13150, -77.02950, 'Av. Armendáriz', 'Av. Larco y Av. Armendáriz'],
            [-12.13380, -77.02620],
            [-12.13620, -77.02320],
            [-12.14000, -77.02180, 'Barranco Norte', 'Av. Grau y Av. San Martín'],
            [-12.14480, -77.02130],
            [-12.14950, -77.02150, 'Barranco', 'Plaza de Barranco'],
            [-12.15420, -77.02160],
            [-12.15900, -77.02100, 'Defensores del Morro', 'Av. Defensores del Morro cdra. 2'],
            [-12.16400, -77.02250],
            [-12.16850, -77.02450, 'Chorrillos', 'Plaza de Armas de Chorrillos'],
        ]);
        $r18 = $this->crearRuta($this->linea($empresa, '18'), 'Ruta 18', 'Miraflores', 'Chorrillos', 2.50, '#9333EA', [
            [-12.11980, -77.02980, 'Óvalo de Miraflores', 'Óvalo de Miraflores'],
            [-12.12250, -77.02720],
            [-12.12700, -77.02550, 'Vía Expresa', 'Av. Benavides y Vía Expresa'],
            [-12.13250, -77.02460],
            [-12.13800, -77.02300, 'Av. Paseo de la República', 'Av. Paseo de la República y Av. 28 de Julio, Barranco'],
            [-12.14250, -77.02050],
            [-12.14650, -77.01900, 'Barranco Este', 'Av. Bolognesi, Barranco'],
            [-12.15300, -77.01800],
            [-12.15850, -77.01720],
            [-12.16300, -77.01650, 'Av. Huaylas', 'Av. Defensores del Morro y Av. Huaylas'],
            [-12.17100, -77.01400],
            [-12.17700, -77.01200, 'Matellini', 'Av. Ariosto Matellini, Chorrillos'],
        ]);

        // Jesús María → Miraflores (dos rutas)
        $r9 = $this->crearRuta($this->linea($empresa, '9'), 'Ruta 9', 'Jesús María', 'Miraflores', 2.00, '#DC2626', [
            [-12.07100, -77.04480, 'Jesús María', 'Campo de Marte'],
            [-12.07600, -77.04580],
            [-12.08100, -77.04680, 'Residencial San Felipe', 'Av. Salaverry y Av. Gregorio Escobedo'],
            [-12.08600, -77.04780],
            [-12.09050, -77.04850, 'Javier Prado Oeste', 'Av. Salaverry y Av. Javier Prado'],
            [-12.09500, -77.04800],
            [-12.09900, -77.04600, 'El Olivar', 'Av. Pezet, San Isidro'],
            [-12.10350, -77.04300],
            [-12.10800, -77.04000],
            [-12.11120, -77.03830, 'Óvalo Gutiérrez', 'Óvalo Gutiérrez'],
            [-12.11500, -77.03500],
            [-12.11800, -77.03200, 'Comandante Espinar', 'Av. Comandante Espinar cdra. 6'],
            [-12.11980, -77.02980, 'Óvalo de Miraflores', 'Óvalo de Miraflores'],
        ]);
        $r40 = $this->crearRuta($this->linea($empresa, '40'), 'Ruta 40', 'Jesús María', 'Miraflores', 2.50, '#0D9488', [
            [-12.07700, -77.05450, 'Av. Brasil', 'Av. Brasil cdra. 22, Jesús María'],
            [-12.08200, -77.05800],
            [-12.08650, -77.06150, 'Av. Pershing', 'Av. Brasil y Av. Faustino Sánchez Carrión'],
            [-12.09100, -77.06100],
            [-12.09500, -77.06000, 'Magdalena', 'Av. Del Ejército, Magdalena del Mar'],
            [-12.10000, -77.05700],
            [-12.10500, -77.05300, 'Av. Del Ejército', 'Av. Del Ejército, San Isidro'],
            [-12.11000, -77.04800],
            [-12.11450, -77.04350, 'Miraflores Oeste', 'Av. Del Ejército y Av. Santa Cruz'],
            [-12.11800, -77.03800],
            [-12.12000, -77.03350, 'Av. José Pardo', 'Av. José Pardo cdra. 5'],
            [-12.12180, -77.02960, 'Miraflores', 'Parque Kennedy'],
        ]);

        // Callao
        $r12c = $this->crearRuta($this->linea($empresa, '12C'), 'Ruta 12C', 'Callao', 'Aeropuerto', 2.00, '#DB2777', [
            [-12.06180, -77.14850, 'Callao', 'Plaza Grau'],
            [-12.05900, -77.14350],
            [-12.05650, -77.13900, 'Av. Sáenz Peña', 'Av. Sáenz Peña, Callao'],
            [-12.05400, -77.13200],
            [-12.05200, -77.12500, 'Av. Guardia Chalaca', 'Av. Guardia Chalaca, Callao'],
            [-12.05050, -77.11800],
            [-12.04950, -77.11000, 'Av. Faucett', 'Av. Elmer Faucett y Av. Óscar R. Benavides'],
            [-12.04300, -77.10850],
            [-12.03600, -77.10700, 'Av. Tomás Valle', 'Av. Elmer Faucett y Av. Tomás Valle'],
            [-12.03000, -77.10600],
            [-12.02400, -77.10900, 'Aeropuerto', 'Aeropuerto Jorge Chávez'],
        ]);

        $rutas = collect([$r24, $r15, $r73, $r18, $r9, $r40, $r12c])->keyBy('id');
        foreach ($rutas as $ruta) {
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
            ['H3T-506', 'Toyota Coaster', $r73, $rosa, $choferes[5]],
            ['J6L-128', 'Hyundai County', $r18, $rosa, $choferes[6]],
            ['K2V-947', 'Mercedes-Benz Sprinter', $r9, $rosa, $choferes[7]],
            ['M5N-613', 'Toyota Coaster', $r40, $rosa, $choferes[8]],
            ['P9C-275', 'Hyundai County', $r12c, $rosa, $choferes[9]],
        ];
        $vehiculos = collect($flota)->map(fn ($f) => Vehiculo::create([
            'empresa_id' => $empresa->id, 'placa' => $f[0], 'modelo' => $f[1], 'ruta_id' => $f[2]->id,
            'propietario_id' => $f[3]->id, 'chofer_id' => $f[4]->id, 'capacidad' => 32,
        ]));

        // --- Historial de 7 días (viajes cerrados con pasajes cobrados) ---
        $billeteras = Billetera::whereIn('user_id', $pasajeros->pluck('id'))->pluck('id', 'user_id');
        foreach (range(7, 1) as $diasAtras) {
            foreach ($vehiculos as $v) {
                $ruta = $rutas[$v->ruta_id];
                $hora = Carbon::today()->subDays($diasAtras)->setTime(6, mt_rand(0, 40));
                for ($n = 0; $n < 6; $n++) {
                    $this->viajeCerrado($v, $ruta, $hora->copy(), $pasajeros, $billeteras);
                    $hora->addMinutes(mt_rand(90, 140));
                }
            }
        }
        // Viajes de hoy ya terminados
        foreach ($vehiculos->slice(1) as $v) {
            $ruta = $rutas[$v->ruta_id];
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
            [$vehiculos[4], $r15, 0.15], [$vehiculos[5], $r15, 0.62],
            [$vehiculos[6], $r73, 0.30], [$vehiculos[7], $r18, 0.55], [$vehiculos[8], $r9, 0.20],
            [$vehiculos[9], $r40, 0.45], [$vehiculos[10], $r12c, 0.35]];
        $niveles = [[2, 2, 3], [3, 3, 4, 3], [4, 5, 4], [1, 2], [3, 2, 3],
            [2, 3, 2], [4, 4, 3], [3, 3], [1, 2, 1], [5, 4, 5]];
        foreach ($enRuta as $i => [$v, $ruta, $fraccion]) {
            $viaje = Viaje::create([
                'ruta_id' => $ruta->id, 'vehiculo_id' => $v->id, 'chofer_id' => $v->chofer_id,
                'inicio' => now()->subMinutes(20), 'estado' => 'en_curso', 'bucle' => true,
                'desfase_m' => (int) ($ruta->longitud_m * $fraccion), 'velocidad_ms' => [6.2, 6.8, 5.9, 7.4, 6.6, 6.0, 7.0, 6.4, 6.9, 7.6][$i],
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

    private function linea(Empresa $empresa, string $codigo): Linea
    {
        return Linea::create(['empresa_id' => $empresa->id, 'codigo' => $codigo, 'nombre' => 'Línea '.$codigo]);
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
