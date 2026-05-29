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
use Laravel\Reverb\Loggers\Log;

class CompraController extends Controller
{
    protected $cajaService; // <-- PROPIEDAD AGREGADA

    // Constructor inyectando el CajaService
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

    public function guardarCompra(Request $request){
        $request->validate([
            'codigo_factura' => 'required|string',
            'proveedor_nombre' => 'required|string',
            'total_compra' => 'required|numeric',
            'metodo_pago' => 'required|in:EFECTIVO,TARJETA',
            'productos' => 'required|array|min:1'
        ]);

        // 1. Validar la existencia de una caja abierta para poder realizar egresos
        $caja = $this->cajaService->obtenerCajaActivaHoy();
        if (!$caja) {
            return $this->error("No se puede registrar la compra porque no hay una sesión de caja abierta para justificar el egreso.");
        }

        DB::beginTransaction();

        try {
            $activo = Estado::where('nombre_estado', 'ACTIVO')->first();

            // Aquí iría la lógica para guardar la compra y los productos relacionados
             $compra = Compra::create([
                 'codigo_factura' => $request->codigo_factura,
                 'total_compra' => $request->total_compra,
                 'proveedor_nombre' => $request->proveedor_nombre ?? 'PROVEEDOR GENERAL',
                 'id_estado' => $activo->id_estado,
                 'id_usuario' => Auth::id() ?? 1,
                 'id_apertura' => $caja->id_apertura,
                 'metodo_pago' => $request->metodo_pago
                 // Otros campos necesarios
             ]);

             foreach ($request->productos as $item) {
                 $idProducto = $item['id_producto'];
                 $cantidadNueva = (float) $item['cantidad'];
                 $costoNuevo = (float) $item['costo_unitario'];

                 // 2. Si el producto es NUEVO
                 if ($item['es_nuevo'] === true) {
                     // Generamos el código correlativo actualizado en este milisegundo
                     $codigoAutogenerado = CodigoProductoService::generar($item['id_categoria']);
                     $nuevoProducto = new Producto();

                     $nuevoProducto->codigo =  $codigoAutogenerado;
                     $nuevoProducto->descripcion = $item['descripcion'];
                     $nuevoProducto->id_categoria = $item['id_categoria'];
                     $nuevoProducto->id_unidad = $item['id_unidad_medida'];
                     $nuevoProducto->id_estado = $activo->id_estado; // ID correspondiente a 'ACTIVO'

                     // Al no tener existencias previas, el CPP es igual al costo de compra
                     $nuevoProducto->stock_actual = $cantidadNueva;
                     $nuevoProducto->costo_actual = $costoNuevo;
                     $nuevoProducto->save();

                     $idProducto = $nuevoProducto->id_producto;
                 } else {
                     // 3. Si el producto es EXISTENTE (Aplicamos CPP)
                     $producto = Producto::findOrFail($idProducto);

                     $stockActual = (float) $producto->stock_actual;
                     $costoActual = (float) $producto->costo_actual;

                     // Evitamos división por cero en caso de que el stock actual sea negativo o cero
                     $totalUnidadesFuturas = $stockActual + $cantidadNueva;

                     if ($totalUnidadesFuturas > 0) {
                         // Aplicación de la fórmula CPP
                         $valorInventarioActual = $stockActual * $costoActual;
                         $valorNuevaInversion = $cantidadNueva * $costoNuevo;

                         $nuevoCostoPromedio = ($valorInventarioActual + $valorNuevaInversion) / $totalUnidadesFuturas;

                         // Redondeamos a 2 decimales para almacenar en la base de datos
                         $producto->costo_actual = round($nuevoCostoPromedio, 2);
                     } else {
                         // Si por alguna razón el stock acumulado da cero o menos, se asume el último costo
                         $producto->costo_actual = $costoNuevo;
                     }

                     // Actualizamos el stock físico sumando las nuevas unidades
                     $producto->stock_actual = $totalUnidadesFuturas;
                     $producto->save();
                 }

                 // 4. Registrar el detalle de la compra con el costo real pactado con el proveedor
                 // Nota: Aquí se guarda el costo de factura, NO el costo promedio ponderado.
                 $detalle = new CompraDetalle();
                 $detalle->id_compra = $compra->id_compra;
                 $detalle->id_producto = $idProducto;
                 $detalle->cantidad = $cantidadNueva;
                 $detalle->costo_unitario = $costoNuevo;
                 $detalle->subtotal = $item['subtotal'];
                 $detalle->save();


                 MovimientoInventario::create([
                     'id_producto'     => $idProducto,
                     'tipo_movimiento' => 'ENTRADA',
                     'cantidad'        => $cantidadNueva,
                     'id_usuario'      => Auth::id() ?? 1,
                     'referencia'      => "COMPRA DE MERCADERÍA - FACTURA N° {$compra->codigo_factura}",
                     'created_at'      => now()
                 ]);
             }

            // 3. AFECTACIÓN FINANCIERA: Restar el costo total del dinero físico del sistema
            if ($compra->metodo_pago === 'EFECTIVO') {
                // Si sale de caja física, disminuye directamente el efectivo real esperado
                $caja->total_teorico_esperado -= $request->total_compra;
                CajaMovimiento::create([
                    'id_apertura' => $caja->id_apertura,
                    'tipo'        => 'EGRESO',
                    'monto'       => $request->total_compra,
                    'concepto'    => "COMPRA DE MERCADERÍA - REGISTRO N° {$compra->id_compra}",
                ]);
            } //else {
                // Si se pagó con tarjeta corporativa, disminuye de la cuenta bancaria del arqueo
                // (Opcional: Si cuentas con la columna en tu BD, puedes crear $caja->egresos_tarjeta += ...)
                // Si solo manejas el teórico del dinero líquido de caja, las compras con tarjeta no alteran el efectivo.
            //}
            $caja->save();

             DB::commit();

             $return = [
                 'message' => 'Compra registrada correctamente',
                 'compra' => $compra,
             ];

             return $this->success($return);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['error' => 'Error al guardar la compra: ' . $e->getMessage()], 500);
        }
    }
}
