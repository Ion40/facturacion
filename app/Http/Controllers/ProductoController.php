<?php

namespace App\Http\Controllers;

use App\Models\Categoria;
use App\Models\Producto;
use App\Models\UnidadesMedida;
use App\Services\CodigoProductoService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ProductoController extends Controller
{
    public function index()
    {
        $categorias = Categoria::all();
        $unidades = UnidadesMedida::all();
        return view('productos.index', compact('categorias', 'unidades'));
    }

    public function guardarProducto(Request $request)
    {
        try {
            // 1. Capturar variables del Request
            $id_producto  = $request->input('id_producto'); // Si viene, es actualización
            $codigo       = $request->input('codigo');      // Se usa principalmente en edición
            $descripcion  = $request->input('descripcion');
            $id_unidad    = $request->input('id_unidad');
            $id_categoria = $request->input('id_categoria');
            $costo_actual = $request->input('costo_actual');
            $stock_actual = $request->input('stock_actual'); // Captura el stock inicial
            $id_estado    = $request->input('id_estado');

            // 2. Si es una EDICIÓN, validamos que el código no exista en otro producto
            if ($id_producto && $codigo) {
                $codigo_buscar = trim(mb_strtolower($codigo, 'UTF-8'));
                $existe_producto = Producto::whereRaw('LOWER(codigo) = ?', [$codigo_buscar])
                    ->where('id_producto', '!=', $id_producto)
                    ->first();

                if ($existe_producto) {
                    throw new \Exception("Ya existe un producto registrado con el código '{$codigo}'.");
                }
            }

            // Variables de control para la concurrencia en creación
            $maxIntentos = 3;
            $intento = 0;

            // 3. Ejecutar la Transacción de Base de Datos
            $result = DB::transaction(function () use ($id_producto, $codigo, $descripcion, $id_unidad, $id_categoria, $costo_actual, $stock_actual, $id_estado, $maxIntentos, &$intento) {

                $dataProducto = [
                    'descripcion'  => $descripcion,
                    'id_unidad'    => $id_unidad,
                    'id_categoria' => $id_categoria,
                    'costo_actual' => $costo_actual,
                    'id_estado'    => $id_estado,
                ];

                if ($id_producto) {
                    // --- MODO ACTUALIZACIÓN ---
                    $dataProducto['codigo'] = $codigo; // En edición se respeta el código enviado
                    $dataProducto['updated_at'] = now();

                    Producto::where('id_producto', $id_producto)->update($dataProducto);

                    return [
                        'message' => 'Producto actualizado correctamente.',
                        'codigo'  => $codigo
                    ];

                } else {
                    // --- MODO CREACIÓN ---
                    $dataProducto['created_at'] = now();
                    $dataProducto['stock_actual'] = $stock_actual; // Se asigna el stock inicial de apertura

                    // Bucle para resolver colisiones de código en tiempo real
                    while ($intento < $maxIntentos) {
                        try {
                            $intento++;

                            // Generamos el código correlativo actualizado en este milisegundo
                            $codigoAutogenerado = \App\Services\CodigoProductoService::generar($id_categoria);
                            $dataProducto['codigo'] = $codigoAutogenerado;

                            // Intentamos la inserción directa en SQL Server
                            $nuevo_id_producto = DB::table('productos')->insertGetId($dataProducto);

                            // Generar el movimiento de inventario de entrada por apertura si la inserción fue exitosa
                            if ($stock_actual >= 0) {
                                DB::table('movimientos_inventario')->insert([
                                    'id_producto'     => $nuevo_id_producto,
                                    'tipo_movimiento' => 'ENTRADA',
                                    'cantidad'        => $stock_actual,
                                    'created_at'      => now(),
                                    'id_usuario'      => \Illuminate\Support\Facades\Auth::id() ?? 1,
                                    'referencia'      => "Apertura de inventario inicial. Código asignado: {$codigoAutogenerado}",
                                ]);
                            }

                            return [
                                'message' => "Producto y movimiento de inventario registrados correctamente con el código: {$codigoAutogenerado}.",
                                'codigo'  => $codigoAutogenerado
                            ];

                        } catch (\Illuminate\Database\QueryException $e) {
                            // Capturar el código de error de SQL Server
                            $errorCode = $e->errorInfo[1] ?? null;

                            // Errores 2627 y 2601 corresponden a violaciones de índices UNIQUE / Primary Key en SQL Server
                            if (($errorCode == 2627 || $errorCode == 2601) && $intento < $maxIntentos) {
                                \Illuminate\Support\Facades\Log::warning("Colisión de código detectada para categoría {$id_categoria}. Reintentando generación (Intento {$intento})...");
                                continue; // El bucle se repite y vuelve a calcular un nuevo código
                            }

                            // Si es otro tipo de error de base de datos, lo lanzamos para romper la transacción
                            throw $e;
                        }
                    }

                    throw new \Exception("No se pudo asignar un código único libre de colisiones tras {$maxIntentos} intentos.");
                }
            });

            // Retorna éxito usando tu trait ApiResponseHelper
            return $this->success($result);

        } catch (\Exception $e) {
            // Mantiene tu mismo estándar de registro de logs y respuesta de error
            Log::error("Error procesando producto: " . $e->getMessage());
            return $this->error("Error procesando producto: " . $e->getMessage());
        }
    }

    public function previsualizarCodigo(Request $request)
    {
        try {
            $id_categoria = $request->input('id_categoria');
            if (!$id_categoria) return $this->error("Falta categoría");

            $codigoSugerido = CodigoProductoService::generar($id_categoria);
            return $this->success(['codigo' => $codigoSugerido]);
        } catch (\Exception $e) {
            return $this->error($e->getMessage());
        }
    }
}
