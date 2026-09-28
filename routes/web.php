<?php

use App\Http\Controllers\ArqueoController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\BackupController;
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

// Estado firmado de operaciones largas. No depende de la conexión a la base
// activa para que el progreso siga disponible durante una restauración.
Route::get('/backups/operaciones/{operation}/estado', [BackupController::class, 'estado'])
    ->where('operation', '[a-fA-F0-9-]{36}')
    ->name('backups.operaciones.estado')
    ->middleware('signed');


// Rutas protegidas
Route::middleware('auth')->group(function () {
    Route::controller(SecurityController::class)->group(function () {
        Route::get("profile/change-password", "showChangePassword")->name("password.force.change");
        Route::put("profile/change-password", "updatePassword")->name("password.update.custom");
    });

    Route::controller(PermissionController::class)->group(function () {
        Route::get("/Permisos", "index")->name("permission.index")->middleware('permiso:Permisos,ver');
        Route::get("/Permisos/matriz", "obtenerMatrizPermisos")->name("permission.matriz");
        Route::post("/savePermissions", "savePermissions")->name("permission.savePermissions")->middleware('permiso:Permisos,crear');
    });

    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::post('/solicitar-cambio-precio', [FacturacionController::class, 'solicitarCambioPrecio'])->name('solicitarCambioPrecio');

    Route::prefix('backups')->controller(BackupController::class)->group(function () {
        Route::get('/', 'index')->name('backups.index')->middleware('permiso:Backups,ver');
        Route::post('/generar', 'generar')->name('backups.generar')->middleware('permiso:Backups,crear');
        Route::post('/generar-logico', 'generarLogico')->name('backups.generar-logico')->middleware('permiso:Backups,crear');
        Route::post('/restaurar', 'restaurar')->name('backups.restaurar')->middleware('permiso:Backups,anular');
        Route::get('/descargar/{filename}', 'descargar')->name('backups.descargar')->middleware('permiso:Backups,imprimir');
    });

    Route::prefix('configuracion')->controller(ConfiguracionController::class)->group(function () {
        Route::get('/', 'index')->name('configuracion');
        Route::post('/store', 'store')->name('saveConfiguration');
    });

    Route::controller(UsersController::class)->group(function () {
        Route::get("/Profile", "userProfile")->name("users.profile");
        Route::get("/users", "index")->name("users.index")->middleware('permiso:Usuarios,ver');
        Route::get("/listar", "listar")->name("users.listar");
        Route::get("/roles/listar", "listarRoles")->name("users.roles.listar");
        Route::post("/store", "store")->name("users.store")->middleware('permiso:Usuarios,crear');
        Route::post("/roles/store", "storeRole")->name("users.roles.store")->middleware('permiso:Usuarios,crear');
        Route::put("/update", "update")->name("users.update")->middleware('permiso:Usuarios,editar');
        Route::put("/roles/update", "updateRole")->name("users.roles.update")->middleware('permiso:Usuarios,editar');
        Route::put("/baja/{id}", "baja")->name("users.baja")->middleware('permiso:Usuarios,anular');
        Route::put("/alta/{id}", "alta")->name("users.alta")->middleware('permiso:Usuarios,anular');
        Route::put("/roles/baja/{id}", "bajaRole")->name("users.roles.baja")->middleware('permiso:Usuarios,anular');
        Route::put("/roles/alta/{id}", "altaRole")->name("users.roles.alta")->middleware('permiso:Usuarios,anular');
        Route::get("/obtenerUsuariosSelect2", "obtenerUsuariosSelect2")->name("users.UsuariosSelect2");
    });

    Route::prefix('ListasPrecio')->controller(ListaPrecioController::class)->group(function () {
        Route::get('/', 'index')->name("listaPrecio")->middleware('permiso:Listas de precios,ver');
        Route::get('/asignar_productos/{idListaPrecio}', 'asignarProductos')->name("listaPrecio.asignar_productos")->middleware('permiso:Listas de precios,crear');
        Route::post('/allPriceList', 'obtenerListasPrecios')->name("listaPrecio.allPriceList");
        Route::post('/obtenerDetalleLista', 'obtenerDetalleLista')->name("listaPrecio.obtenerDetalleLista");
        Route::post('/guardarMargenes', 'guardarMargenes')->name("listaPrecio.guardarMargenes")->middleware('permiso:Listas de precios,crear');
        Route::match(['post', 'put'], '/create', 'create')->name("listaPrecio.create")->middleware('permiso:Listas de precios,editar');
        Route::put('/alta/{id}', 'alta')->name("listaPrecio.alta")->middleware('permiso:Listas de precios,anular');
        Route::put('/baja/{id}', 'baja')->name("listaPrecio.baja")->middleware('permiso:Listas de precios,anular');
    });

    Route::prefix('Estados')->controller(EstadosController::class)->group(function () {
        Route::post('/obtenerEstados', 'obtenerEstados')->name("estados.obtenerEstados");
    });

    Route::prefix('UMedidas')->controller(UnidadesMedidaController::class)->group(function () {
        Route::get('/', 'index')->name("umedida")->middleware('permiso:Unidad Medida,ver');
        Route::post('/listar', 'listar')->name("umedida.listar");
        Route::post('/guardarUM', 'guardarUM')->name("umedida.guardarUM")->middleware('permiso:Unidad Medida,crear');
        Route::put('/actualizarUM', 'actualizarUM')->name("umedida.actualizarUM")->middleware('permiso:Unidad Medida,editar');
        Route::put("/baja/{id}", "baja")->name("umedida.baja")->middleware('permiso:Unidad Medida,anular');
        Route::put("/alta/{id}", "alta")->name("umedida.alta")->middleware('permiso:Unidad Medida,anular');
    });

    Route::prefix('Categorias')->controller(CategoriaController::class)->group(function () {
        Route::get('/', 'index')->middleware('permiso:Categorías,ver')->name("categoria");
        Route::get('/listar', 'listar')->name("categorias.listar");
        Route::post('/store', 'store')->name("categorias.store")->middleware('permiso:Categorías,crear');
        Route::put('/update', 'update')->name("categorias.update")->middleware('permiso:Categorías,editar');
        Route::put("/baja/{id}", "baja")->name("categorias.baja")->middleware('permiso:Categorías,anular');
        Route::put("/alta/{id}", "alta")->name("categorias.alta")->middleware('permiso:Categorías,anular');
    });

    Route::prefix('Productos')->controller(ProductoController::class)->group(function () {
        Route::get('/', 'index')->name("productos")->middleware('permiso:Productos,ver');
        Route::get('/obtenerProductosSelect2', 'obtenerProductosSelect2')->name("productos.obtenerProductosSelect2");
        Route::post('/obtenerProductos', 'obtenerProductos')->name("productos.obtenerProductos");
        Route::post('/previsualizarCodigo', 'previsualizarCodigo')->name("productos.previsualizarCodigo");
        Route::post('/cambiarEstado', 'cambiarEstado')->name("productos.cambiarEstado")->middleware('permiso:Productos,anular');
        Route::post('/obtenerKardex', 'obtenerKardex')->name("productos.obtenerKardex");
        Route::match(['post', 'put'],'/guardarProducto', 'guardarProducto')->name("productos.guardarProducto")->middleware('permiso:Productos,crear');
    });

    // RUTAS BLINDADAS: Nadie puede facturar ni comprar si la caja no está abierta hoy
    Route::middleware(['caja.activa'])->group(function () {
        Route::prefix('Ventas')->controller(VentaController::class)->group(function () {
            Route::get('/', 'index')->name("ventas")->middleware('permiso:Facturación,ver');
            Route::get('/listaVentas', 'listaVentas')->name("ventas.listaVentas")->middleware('permiso:Lista de Facturas,ver');
            Route::get('/obtenerListaPrecios', 'obtenerListaPrecios')->name("ventas.obtenerListaPrecios");
            Route::get('/obtenerProductosPorLista', 'obtenerProductosPorLista')->name("ventas.obtenerProductosPorLista");
            Route::post('/procesarVenta', 'procesarVenta')->name("ventas.procesarVenta")->middleware('permiso:Facturación,crear');

            Route::get('/mostrarVentas', 'mostrarVentas')->name("ventas.mostrarVentas");
            Route::get('/detalle_ventas/{id}', 'obtenerDetallesVenta')->name("ventas.obtenerDetallesVenta");
            Route::post('/anularVenta/{id}', 'anularVenta')->name("ventas.anularVenta")->middleware('permiso:Lista de Facturas,anular');
            Route::post('/previsualizarTicket/{id}', 'previsualizarTicket')->name("ventas.previsualizarTicket")->middleware('permiso:Facturación,imprimir');
            Route::post('/previsualizarFinDia', 'previsualizarFinDia')->name("ventas.previsualizarFinDia")->middleware('permiso:Arqueo,imprimir');
        });

        Route::prefix('Compras')->controller(CompraController::class)->group(function () {
            Route::get('/', 'index')->name("compras")->middleware('permiso:Registrar Compras,ver');
            Route::post('/guardarCompra', 'guardarCompra')->name("compras.guardarCompra")->middleware('permiso:Registrar Compras,crear');
        });

    });

    Route::prefix('Arqueo')->controller(ArqueoController::class)->group(function () {
        Route::get('/', 'index')->name("arqueo")->middleware('permiso:Arqueo,ver');
        Route::get('/arqueo/estado', [ArqueoController::class, 'obtenerEstadoCaja'])->name('arqueo.estado');
        Route::post('/arqueo/aperturar', [ArqueoController::class, 'aperturar'])->name('arqueo.aperturar')->middleware('permiso:Arqueo,crear');
        Route::post('/arqueo/cerrar', [ArqueoController::class, 'cerrar'])->name('arqueo.cerrar')->middleware('permiso:Arqueo,anular');
        Route::post('/arqueo/guardar-movimiento', [ArqueoController::class, 'guardarMovimiento'])->name('arqueo.guardarMovimiento')->middleware('permiso:Arqueo,editar');
        Route::match(['get', 'post'], '/arqueo/generar-ticket-cierre', [ArqueoController::class, 'generarTicketCierre'])->name('arqueo.ticketCierre')->middleware('permiso:Arqueo,imprimir');
        Route::get('/historial', [ArqueoController::class, 'historial'])->name('arqueo.historial')->middleware('permiso:Arqueo,ver');
        Route::get('/historial/{id}/imprimir', [ArqueoController::class, 'imprimir'])->name('arqueo.historial.imprimir')->middleware('permiso:Arqueo,imprimir');
        Route::get('/historial/{id}', [ArqueoController::class, 'detalle'])->name('arqueo.historial.detalle')->middleware('permiso:Arqueo,ver');
    });
});
