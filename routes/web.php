<?php

use App\Http\Controllers\ArqueoController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\CategoriaController;
use App\Http\Controllers\CompraController;
use App\Http\Controllers\ConfiguracionController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EstadosController;
use App\Http\Controllers\FacturacionController;
use App\Http\Controllers\ListaPrecioController;
use App\Http\Controllers\PermissionController;
use App\Http\Controllers\ProductoController;
use App\Http\Controllers\SecurityController;
use App\Http\Controllers\TransaccionController;
use App\Http\Controllers\UnidadesMedidaController;
use App\Http\Controllers\UsersController;
use App\Http\Controllers\VentaController;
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
        Route::get("/users", "index")->name("users.index");
        Route::get("/listar", "listar")->name("users.listar");
        Route::post("/store", "store")->name("users.store");
        Route::put("/update", "update")->name("users.update");
    });

    Route::prefix('ListasPrecio')->controller(ListaPrecioController::class)->group(function () {
        Route::get('/', 'index')->name("listaPrecio");
        Route::get('/asignar_productos/{idListaPrecio}', 'asignarProductos')->name("listaPrecio.asignar_productos");
        Route::post('/allPriceList', 'obtenerListasPrecios')->name("listaPrecio.allPriceList");
        Route::post('/obtenerDetalleLista', 'obtenerDetalleLista')->name("listaPrecio.obtenerDetalleLista");
        Route::post('/guardarMargenes', 'guardarMargenes')->name("listaPrecio.guardarMargenes");
        Route::match(['post', 'put'], '/create', 'create')->name("listaPrecio.create");
    });

    Route::prefix('Estados')->controller(EstadosController::class)->group(function () {
        Route::post('/obtenerEstados', 'obtenerEstados')->name("estados.obtenerEstados");
    });

    Route::prefix('UMedidas')->controller(UnidadesMedidaController::class)->group(function () {
        Route::get('/', 'index')->name("umedida");
        Route::post('/listar', 'listar')->name("umedida.listar");
        Route::post('/guardarUM', 'guardarUM')->name("umedida.guardarUM");
        Route::put('/actualizarUM', 'actualizarUM')->name("umedida.actualizarUM");
    });

    Route::prefix('Categorias')->controller(CategoriaController::class)->group(function () {
        Route::get('/', 'index')->name("categoria");
        Route::get('/listar', 'listar')->name("categorias.listar");
        Route::post('/store', 'store')->name("categorias.store");
        Route::put('/update', 'update')->name("categorias.update");
    });

    Route::prefix('Productos')->controller(ProductoController::class)->group(function () {
        Route::get('/', 'index')->name("productos");
        Route::get('/obtenerProductosSelect2', 'obtenerProductosSelect2')->name("productos.obtenerProductosSelect2");
        Route::post('/obtenerProductos', 'obtenerProductos')->name("productos.obtenerProductos");
        Route::post('/previsualizarCodigo', 'previsualizarCodigo')->name("productos.previsualizarCodigo");
        Route::post('/cambiarEstado', 'cambiarEstado')->name("productos.cambiarEstado");
        Route::post('/obtenerKardex', 'obtenerKardex')->name("productos.obtenerKardex");
        Route::match(['post', 'put'],'/guardarProducto', 'guardarProducto')->name("productos.guardarProducto");
    });

    // RUTAS BLINDADAS: Nadie puede facturar ni comprar si la caja no está abierta hoy
    Route::middleware(['caja.activa'])->group(function () {
        Route::prefix('Ventas')->controller(VentaController::class)->group(function () {
            Route::get('/', 'index')->name("ventas");
            Route::get('/listaVentas', 'listaVentas')->name("ventas.listaVentas");
            Route::get('/obtenerListaPrecios', 'obtenerListaPrecios')->name("ventas.obtenerListaPrecios");
            Route::get('/obtenerProductosPorLista', 'obtenerProductosPorLista')->name("ventas.obtenerProductosPorLista");
            Route::post('/procesarVenta', 'procesarVenta')->name("ventas.procesarVenta");

            Route::get('/mostrarVentas', 'mostrarVentas')->name("ventas.mostrarVentas");
            Route::get('/detalle_ventas/{id}', 'obtenerDetallesVenta')->name("ventas.obtenerDetallesVenta");
            Route::post('/anularVenta/{id}', 'anularVenta')->name("ventas.anularVenta");
            Route::post('/previsualizarTicket/{id}', 'previsualizarTicket')->name("ventas.previsualizarTicket");
            Route::post('/previsualizarFinDia', 'previsualizarFinDia')->name("ventas.previsualizarFinDia");
        });

        Route::prefix('Compras')->controller(CompraController::class)->group(function () {
            Route::get('/', 'index')->name("compras");
            Route::post('/guardarCompra', 'guardarCompra')->name("compras.guardarCompra");
        });

    });

    Route::prefix('Arqueo')->controller(ArqueoController::class)->group(function () {
        Route::get('/', 'index')->name("arqueo");
        Route::get('/arqueo/estado', [ArqueoController::class, 'obtenerEstadoCaja'])->name('arqueo.estado');
        Route::post('/arqueo/aperturar', [ArqueoController::class, 'aperturar'])->name('arqueo.aperturar');
        Route::post('/arqueo/cerrar', [ArqueoController::class, 'cerrar'])->name('arqueo.cerrar');
        Route::post('/arqueo/guardar-movimiento', [ArqueoController::class, 'guardarMovimiento'])->name('arqueo.guardarMovimiento');
        Route::get('/arqueo/generar-ticket-cierre', [ArqueoController::class, 'generarTicketCierre'])->name('arqueo.ticketCierre');
    });
});
