<?php

use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\ConfiguracionController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FacturacionController;
use App\Http\Controllers\ListaPrecioController;
use App\Http\Controllers\PermissionController;
use App\Http\Controllers\SecurityController;
use App\Http\Controllers\UsersController;
use Illuminate\Support\Facades\Route;
// Rutas públicas

Route::middleware('guest')->group(function () {
    Route::get('/', [AuthController::class, 'index'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
});


// Rutas protegidas
Route::middleware('auth')->group(function () {
    Route::controller(SecurityController::class)->group(function () {
        Route::get("profile/change-password", "showChangePassword")->name("password.force.change");
        Route::put("profile/change-password", "updatePassword")->name("password.update.custom");
    });

    Route::controller(PermissionController::class)->group(function () {
        Route::get("/Permisos", "index")->name("permission.index");
        //Route::get("/underMaintenance", "underMaintenance")->name("permission.mantenimiento");
    });

    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::post('/solicitar-cambio-precio', [FacturacionController::class, 'solicitarCambioPrecio'])->name('solicitarCambioPrecio');

    Route::prefix('configuracion')->controller(ConfiguracionController::class)->group(function () {
        Route::get('/', 'index')->name('configuracion');
        Route::post('/store', 'store')->name('saveConfiguration');
    });

    Route::controller(UsersController::class)->group(function () {
        Route::get("/Profile", "userProfile")->name("users.profile");
    });

    Route::prefix('ListasPrecio')->controller(ListaPrecioController::class)->group(function () {
        Route::get('/', 'index')->name("listaPrecio");
        Route::post('/allPriceList', 'obtenerListasPrecios')->name("listaPrecio.allPriceList");
        Route::match(['post', 'put'], '/create', 'create')->name("listaPrecio.create");
    });
});
