<?php

namespace App\Http\Controllers;

use App\Models\CajaMovimiento;
use App\Models\Categoria;
use App\Models\Compra;
use App\Models\CompraDetalle;
use App\Models\Estado;
use App\Models\MovimientoInventario;
use App\Models\Producto;
use App\Models\UnidadesMedida;
use App\Services\CajaService;
use App\Services\CodigoProductoService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class CompraController extends Controller
{
    protected $cajaService;

    public function __construct(CajaService $cajaService)
    {
        $this->cajaService = $cajaService;
    }

    public function index()
    {
        $categorias = Categoria::all();
        $unidades = UnidadesMedida::all();
        return view('compras.index', compact('categorias', 'unidades'));
    }

    public function guardarCompra(Request $request)
    {
        $request->validate([
            'codigo_factura' => 'required|string',
            'proveedor_nombre' => 'required|string',
            'total_compra' => 'required|numeric',
            'metodo_pago' => 'required|in:EFECTIVO,TARJETA,BOLSILLO',
            'productos' => 'required|array|min:1'
        ]);

        // Capturar la sesión de caja si existe
        $caja = $this->cajaService->obtenerCajaActivaHoy();

        // REGLA DE NEGOCIO: Solo el EFECTIVO está obligado a tener una caja abierta
        if ($request->metodo_pago === 'EFECTIVO' && !$caja) {
            return response()->json(['error' => 'No se puede registrar la compra en EFECTIVO porque no hay una sesión de caja abierta para justificar el egreso.'], 400);
        }

        DB::beginTransaction();

        try {
            $activo = Estado::where('nombre_estado', 'ACTIVO')
                ->where('categoria', 'general')
                ->first();

            // Guardar la cabecera de la compra
            $compra = Compra::create([
                'codigo_factura' => $request->codigo_factura,
                'total_compra' => $request->total_compra,
                'proveedor_nombre' => $request->proveedor_nombre ?? 'PROVEEDOR GENERAL',
                'id_estado' => $activo->id_estado,
                'id_usuario' => Auth::id() ?? 1,
                'id_apertura' => $caja ? $caja->id_apertura : null, // Si es tarjeta/bolsillo con caja cerrada, se guarda null sin romper la app
                'metodo_pago' => $request->metodo_pago
            ]);

            foreach ($request->productos as $item) {
                $idProducto = $item['id_producto'];
                $cantidadNueva = (float) $item['cantidad'];
                $costoNuevo = (float) $item['costo_unitario'];

                // Si el producto es NUEVO
                if ($item['es_nuevo'] === true) {
                    $codigoAutogenerado = CodigoProductoService::generar($item['id_categoria']);
                    $nuevoProducto = new Producto();

                    $nuevoProducto->codigo = $codigoAutogenerado;

                    // === NUEVO: Asignar código de barras enviado desde el JS ===
                    $nuevoProducto->codigo_barras = !empty($item['codigo_barra']) ? $item['codigo_barra'] : null;

                    $nuevoProducto->descripcion = $item['descripcion'];
                    $nuevoProducto->id_categoria = $item['id_categoria'];
                    $nuevoProducto->id_unidad = $item['id_unidad_medida'];
                    $nuevoProducto->id_estado = $activo->id_estado;

                    $nuevoProducto->stock_actual = $cantidadNueva;
                    $nuevoProducto->costo_actual = $costoNuevo;
                    $nuevoProducto->save();

                    $idProducto = $nuevoProducto->id_producto;
                } else {
                    // Si el producto es EXISTENTE (Aplicamos CPP)
                    $producto = Producto::findOrFail($idProducto);

                    $stockActual = (float) $producto->stock_actual;
                    $costoActual = (float) $producto->costo_actual;

                    $totalUnidadesFuturas = $stockActual + $cantidadNueva;

                    if ($totalUnidadesFuturas > 0) {
                        $valorInventarioActual = $stockActual * $costoActual;
                        $valorNuevaInversion = $cantidadNueva * $costoNuevo;

                        $nuevoCostoPromedio = ($valorInventarioActual + $valorNuevaInversion) / $totalUnidadesFuturas;
                        $producto->costo_actual = round($nuevoCostoPromedio, 2);
                    } else {
                        $producto->costo_actual = $costoNuevo;
                    }

                    $producto->stock_actual = $totalUnidadesFuturas;
                    $producto->save();
                }

                // Registrar el detalle de la compra
                $detalle = new CompraDetalle();
                $detalle->id_compra = $compra->id_compra;
                $detalle->id_producto = $idProducto;
                $detalle->cantidad = $cantidadNueva;
                $detalle->costo_unitario = $costoNuevo;
                $detalle->subtotal = $item['subtotal'];
                $detalle->save();

                // Movimiento de Kardex (Aumenta stock siempre)
                MovimientoInventario::create([
                    'id_producto'     => $idProducto,
                    'tipo_movimiento' => 'ENTRADA',
                    'cantidad'        => $cantidadNueva,
                    'id_usuario'      => Auth::id() ?? 1,
                    'referencia'      => "COMPRA DE MERCADERÍA ({$compra->metodo_pago}) - FACTURA N° {$compra->codigo_factura}",
                    'created_at'      => now()
                ]);
            }

            // === AFECTACIÓN FINANCIERA SEGÚN CANAL ===
            if ($compra->metodo_pago === 'EFECTIVO') {
                // Afecta directamente el dinero líquido que el cajero debe rendir
                $caja->total_teorico_esperado -= $request->total_compra;

                CajaMovimiento::create([
                    'id_apertura' => $caja->id_apertura,
                    'tipo'        => 'EGRESO',
                    'monto'       => $request->total_compra,
                    'concepto'    => "COMPRA DE MERCADERÍA (EFECTIVO) - FACTURA N° {$compra->codigo_factura}",
                ]);

                $caja->save();
            }

            DB::commit();

            // Retorno estructurado compatible con tu JS (data.status === 'success')
            return response()->json([
                'status' => 'success',
                'message' => 'Compra registrada correctamente',
                'compra' => $compra,
            ], 200);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['status' => 'error', 'message' => 'Error al guardar la compra: ' . $e->getMessage()], 500);
        }
    }
}
