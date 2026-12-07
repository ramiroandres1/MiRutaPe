<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\ChoferController;
use App\Http\Controllers\PanelController;
use App\Http\Controllers\Pasajero\InicioController;
use App\Http\Controllers\Pasajero\PagoController;
use App\Http\Controllers\SeguimientoController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => auth()->check()
    ? redirect(auth()->user()->inicioSegunRol())
    : redirect()->route('login'));

// --- Acceso ---
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'login'])->name('login');
    Route::post('/login', [AuthController::class, 'entrar']);
    Route::get('/registro', [AuthController::class, 'registro'])->name('registro');
    Route::post('/registro', [AuthController::class, 'registrar']);
});
// Entrada rápida de la demo: fuera de 'guest' para poder cambiar de rol con una sesión abierta.
// También por GET, para compartir enlaces directos como /demo/chofer.
Route::match(['get', 'post'], '/demo/{rol}', [AuthController::class, 'demo'])->name('demo');
Route::post('/logout', [AuthController::class, 'salir'])->middleware('auth')->name('logout');

// --- Datos en vivo para los mapas (cualquier usuario con sesión) ---
Route::middleware('auth')->get('/api/rutas/{ruta}/buses', [SeguimientoController::class, 'buses'])->name('api.buses');

// --- Pasajero ---
Route::middleware(['auth', 'rol:pasajero'])->prefix('app')->name('pasajero.')->group(function () {
    Route::get('/', [InicioController::class, 'inicio'])->name('inicio');
    Route::get('/rutas', [InicioController::class, 'rutas'])->name('rutas');
    Route::get('/rutas/{ruta}', [InicioController::class, 'ruta'])->name('ruta');
    Route::get('/planificar', [InicioController::class, 'planificar'])->name('planificar');
    Route::get('/favoritos', [InicioController::class, 'favoritos'])->name('favoritos');
    Route::post('/favoritos/{ruta}', [InicioController::class, 'alternarFavorito'])->name('favorito');
    Route::get('/mas', [InicioController::class, 'mas'])->name('mas');
    Route::post('/esperas', [InicioController::class, 'esperar'])->name('esperar');
    Route::delete('/esperas', [InicioController::class, 'cancelarEspera'])->name('cancelar-espera');
    Route::post('/ocupacion', [InicioController::class, 'reportarOcupacion'])->name('ocupacion');
    Route::get('/estado', [InicioController::class, 'estado'])->name('estado');

    Route::get('/pagar', [PagoController::class, 'billetera'])->name('pagar');
    Route::get('/pagar/recargar', [PagoController::class, 'recargar'])->name('recargar');
    Route::get('/pagar/recargar/{metodo}', [PagoController::class, 'metodo'])->name('recargar.metodo')
        ->whereIn('metodo', ['yape', 'plin', 'tarjeta', 'transferencia']);
    Route::post('/pagar/recargar/{metodo}', [PagoController::class, 'confirmar'])->name('recargar.confirmar')
        ->whereIn('metodo', ['yape', 'plin', 'tarjeta', 'transferencia']);
});

// --- Chofer ---
Route::middleware(['auth', 'rol:chofer'])->prefix('chofer')->name('chofer.')->group(function () {
    Route::get('/', [ChoferController::class, 'inicio'])->name('inicio');
    Route::post('/iniciar', [ChoferController::class, 'iniciar'])->name('iniciar');
    Route::post('/cerrar', [ChoferController::class, 'cerrar'])->name('cerrar');
    Route::get('/estado', [ChoferController::class, 'estado'])->name('estado');
    Route::post('/recogida', [ChoferController::class, 'recogida'])->name('recogida');
    Route::post('/validar', [ChoferController::class, 'validar'])->name('validar');
    Route::post('/bajadas', [ChoferController::class, 'bajadas'])->name('bajadas');
});

// --- Dueño y administrador ---
Route::middleware(['auth', 'rol:propietario,admin'])->prefix('panel')->name('panel.')->group(function () {
    Route::get('/', [PanelController::class, 'inicio'])->name('inicio');
    Route::get('/buses', [PanelController::class, 'buses'])->name('buses');
    Route::get('/flota', [PanelController::class, 'flota'])->name('flota');
    Route::get('/pagos', [PanelController::class, 'pagos'])->name('pagos');
    Route::middleware('rol:admin')->group(function () {
        Route::post('/flota', [PanelController::class, 'guardarVehiculo'])->name('flota.guardar');
        Route::get('/choferes', [PanelController::class, 'choferes'])->name('choferes');
        Route::post('/choferes', [PanelController::class, 'guardarChofer'])->name('choferes.guardar');
        Route::get('/rutas', [PanelController::class, 'rutas'])->name('rutas');
    });
});
