<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tablas del dominio de Mi Ruta Pe (MVP).
 * El recorrido de la ruta se guarda como JSON de [lat, lng] para el prototipo;
 * en la versión final pasa a LINESTRING (SRID 4326), como dice el Informe 2.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('empresas', function (Blueprint $table) {
            $table->id();
            $table->string('ruc', 11)->unique();
            $table->string('razon_social');
            $table->string('telefono', 15)->nullable();
            $table->timestamps();
        });

        Schema::create('lineas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empresa_id')->constrained()->cascadeOnDelete();
            $table->string('codigo', 10);
            $table->string('nombre');
            $table->timestamps();
        });

        Schema::create('rutas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('linea_id')->constrained()->cascadeOnDelete();
            $table->string('nombre');
            $table->string('origen');
            $table->string('destino');
            $table->json('recorrido');
            $table->unsignedInteger('longitud_m')->default(0);
            $table->unsignedInteger('duracion_estimada')->default(0); // minutos
            $table->decimal('tarifa', 6, 2)->default(2.00);
            $table->string('color', 9)->default('#F59E0B');
            $table->timestamps();
        });

        Schema::create('paraderos', function (Blueprint $table) {
            $table->id();
            $table->string('nombre');
            $table->string('calles')->nullable();
            $table->decimal('lat', 10, 7);
            $table->decimal('lng', 10, 7);
            $table->timestamps();
        });

        Schema::create('ruta_paradero', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ruta_id')->constrained()->cascadeOnDelete();
            $table->foreignId('paradero_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('orden');
            $table->unsignedInteger('distancia_m')->default(0); // desde el inicio del recorrido
            $table->unique(['ruta_id', 'orden']);
        });

        Schema::create('vehiculos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empresa_id')->constrained()->cascadeOnDelete();
            $table->foreignId('propietario_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('chofer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('ruta_id')->nullable()->constrained()->nullOnDelete();
            $table->string('placa', 10)->unique();
            $table->string('modelo')->nullable();
            $table->unsignedSmallInteger('capacidad')->default(32);
            $table->timestamps();
        });

        Schema::create('horarios', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ruta_id')->constrained()->cascadeOnDelete();
            $table->time('hora_inicio');
            $table->time('hora_fin');
            $table->unsignedSmallInteger('frecuencia_min')->default(8);
            $table->timestamps();
        });

        Schema::create('viajes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ruta_id')->constrained()->cascadeOnDelete();
            $table->foreignId('vehiculo_id')->constrained()->cascadeOnDelete();
            $table->foreignId('chofer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('inicio');
            $table->dateTime('fin')->nullable();
            $table->enum('estado', ['en_curso', 'cerrado'])->default('en_curso');
            $table->boolean('bucle')->default(false); // buses de demostración que recorren la ruta sin parar
            $table->unsignedInteger('desfase_m')->default(0);
            $table->decimal('velocidad_ms', 5, 2)->default(6.5);
            $table->smallInteger('a_bordo')->default(0); // pagos menos bajadas
            $table->timestamps();
            $table->index(['ruta_id', 'estado']);
        });

        Schema::create('posiciones_gps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('viaje_id')->constrained()->cascadeOnDelete();
            $table->decimal('lat', 10, 7);
            $table->decimal('lng', 10, 7);
            $table->decimal('velocidad', 5, 1)->default(0); // km/h
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('billeteras', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->decimal('saldo', 10, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('pagos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('billetera_id')->constrained()->cascadeOnDelete();
            $table->enum('tipo', ['recarga', 'pasaje']);
            $table->enum('metodo', ['yape', 'plin', 'tarjeta', 'transferencia', 'saldo']);
            $table->decimal('monto', 10, 2);
            $table->string('referencia', 60)->nullable();
            $table->enum('estado', ['aprobado', 'rechazado', 'pendiente'])->default('aprobado');
            $table->timestamps();
            $table->index(['tipo', 'created_at']);
        });

        Schema::create('validaciones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('viaje_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('pago_id')->constrained()->cascadeOnDelete();
            $table->foreignId('paradero_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
            $table->unique(['viaje_id', 'user_id']);
        });

        Schema::create('reportes_ocupacion', function (Blueprint $table) {
            $table->id();
            $table->foreignId('viaje_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('nivel'); // 1 vacío … 5 repleto
            $table->timestamps();
            $table->unique(['viaje_id', 'user_id']);
        });

        Schema::create('esperas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('ruta_id')->constrained()->cascadeOnDelete();
            $table->foreignId('paradero_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('personas')->default(1);
            $table->enum('estado', ['esperando', 'recogido', 'cancelado'])->default('esperando');
            $table->foreignId('viaje_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
            $table->index(['ruta_id', 'estado']);
        });

        Schema::create('favoritos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('ruta_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['user_id', 'ruta_id']);
        });
    }

    public function down(): void
    {
        foreach (['favoritos', 'esperas', 'reportes_ocupacion', 'validaciones', 'pagos', 'billeteras',
            'posiciones_gps', 'viajes', 'horarios', 'vehiculos', 'ruta_paradero', 'paraderos', 'rutas',
            'lineas', 'empresas'] as $tabla) {
            Schema::dropIfExists($tabla);
        }
    }
};
