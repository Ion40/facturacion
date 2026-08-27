<?php

namespace App\Http\Controllers;

use App\Models\Categoria;
use App\Models\Estado;
use App\Models\Producto;
use App\Models\UnidadesMedida;
use App\Services\CodigoProductoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ProductoController extends Controller
{
    public function index()
    {
        $estadoActivo = Estado::where('nombre_estado', 'ACTIVO')
            ->where('categoria', 'general')
            ->first();

        // Las categorías y unidades creadas antes de agregar id_estado tienen
        // ese campo en NULL y también deben seguir disponibles para productos.
        $categorias = Categoria::when($estadoActivo, function ($query) use ($estadoActivo) {
            $query->where(function ($query) use ($estadoActivo) {
                $query->where('id_estado', $estadoActivo->id_estado)
                    ->orWhereNull('id_estado');
            });
        })->orderBy('nombre_categoria')->get();

        $unidades = UnidadesMedida::when($estadoActivo, function ($query) use ($estadoActivo) {
            $query->where(function ($query) use ($estadoActivo) {
                $query->where('id_estado', $estadoActivo->id_estado)
                    ->orWhereNull('id_estado');
            });
        })->orderBy('descripcion')->get();

        return view('productos.index', compact('categorias', 'unidades'));
    }

    public function obtenerProductosSelect2(Request $request): JsonResponse
    {
        $buscar = $request->get('term');
        $activo = Estado::where('nombre_estado', 'ACTIVO')
            ->where('categoria', 'general')
            ->first();

        $listas = Producto::select('id_producto as id', 'descripcion as text', 'codigo', 'id_categoria', 'id_unidad')
            // Cargamos las relaciones trayendo solo las columnas necesarias para no saturar el JSON
            ->with([
                'categoria:id_categoria,nombre_categoria',
                'unidad:id_unidad,descripcion' // Ajusta si tu relación o columna se llama distinto
            ])
            ->when($buscar, function ($query, $buscar) {
                return $query->where('descripcion', 'LIKE', '%' . $buscar . '%')
                    ->orWhere('codigo', 'LIKE', '%' . $buscar . '%')
                    ->orWhere('codigo_barras', '=', $buscar);
            })
            ->where('id_estado', $activo->id_estado)
            ->limit(20)
            ->get();

        return response()->json([
            'results' => $listas
        ]);
    }

    public function guardarProducto(Request $request)
    {
        $id_producto = $request->input('id_producto');
        $request->validate([
            'descripcion'   => 'required|string|max:255',
            'id_unidad'     => 'required|integer',
            'id_categoria'  => 'required|integer',
            'costo_actual'  => 'required|numeric|min:0',
            'stock_actual'  => $id_producto ? 'nullable' : 'required|numeric',
            'codigo_barras' => 'nullable|string|max:50|unique:productos,codigo_barras,' . ($id_producto ?? 'NULL') . ',id_producto',
        ]);

        try {
            // 1. Capturar variables del Request
            $codigo       = $request->input('codigo');      // Se usa principalmente en edición
            $descripcion  = $request->input('descripcion');
            $id_unidad    = $request->input('id_unidad');
            $id_categoria = $request->input('id_categoria');
            $costo_actual = $request->input('costo_actual');
            $stock_actual = $request->input('stock_actual'); // Captura el stock inicial
            $codigo_barras = $request->input('codigo_barras') ? trim($request->input('codigo_barras')) : null;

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

            // El estado inicial siempre se resuelve desde la tabla estados;
            // nunca se acepta el id_estado enviado por el cliente.
            $estadoActivo = Estado::where('nombre_estado', 'ACTIVO')
                ->where('categoria', 'general')
                ->first();

            if (!$estadoActivo) {
                throw new \Exception("El estado 'ACTIVO' no está parametrizado en la base de datos.");
            }

            $idEstadoActivo = $estadoActivo->id_estado;

            // 3. Ejecutar la Transacción de Base de Datos
            $result = DB::transaction(function () use ($id_producto, $codigo, $descripcion, $id_unidad, $id_categoria, $costo_actual, $stock_actual, $idEstadoActivo, $codigo_barras, $maxIntentos, &$intento) {

                $dataProducto = [
                    'descripcion'  => $descripcion,
                    'id_unidad'    => $id_unidad,
                    'id_categoria' => $id_categoria,
                    'costo_actual' => $costo_actual,
                    'codigo_barras' => $codigo_barras,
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
                    $dataProducto['id_estado'] = $idEstadoActivo;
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

    public function obtenerProductos(Request $request)
    {
        try {
            $filtroCategoria = $request->input('filtroCategoria');
            $id_producto = $request->input('id_producto');

            $query = Producto::with(['categoria', 'unidad', 'estado']);

            if ($filtroCategoria) {
                $query->where('id_categoria', $filtroCategoria);
            }

            if ($id_producto) {
                $query->where('id_producto', $id_producto);
            }

            $productos = $query->orderBy('id_producto', 'desc')->get();

            return $this->success($productos);
        } catch (\Exception $e) {
            return $this->error("Error al obtener la lista de productos: ".$e->getMessage());
        }
    }

    public function cambiarEstado(Request $request)
    {
        $id_producto = $request->input('id_producto');
        $nuevo_estado = strtoupper($request->input('estado'));

        if (empty($id_producto) || empty($nuevo_estado)) {
            return $this->error("Faltan parámetros requeridos: id_producto y estado.", 400);
        }

        try {
            // 2. Buscar el ID del estado correspondiente (ACTIVO / INACTIVO) en tu tabla de estados
            $estado = Estado::where('nombre_estado', $nuevo_estado)
                ->where('categoria', 'general')
                ->first();

            if (!$estado) {
                return $this->error("El estado {$nuevo_estado} no existe.", 404);
            }

            // 3. Actualizar el producto con el nuevo id_estado
            $actualizado = Producto::where('id_producto', $id_producto)
                ->update([
                    'id_estado' => $estado->id_estado,
                    'updated_at' => now() // Si usas timestamps
                ]);

            if ($actualizado) {
                $msg = $nuevo_estado === 'INACTIVO'
                    ? 'El producto ha sido deshabilitado con éxito.'
                    : 'El producto ha sido activado con éxito.';

                return $this->success([$msg]);
            }

            return $this->error("Ocurrio un error al actualizar el producto.", 500);

        } catch (\Exception $e) {
            return $this->error($e->getMessage());
        }
    }

    public function obtenerKardex(Request $request)
    {
        $id_producto = $request->input('id_producto');

        if (empty($id_producto)) {
            return $this->error("Falta el parámetro requerido: id_producto.", 400);
        }

        try {
            // 1. Obtener el producto con todos sus movimientos y el usuario que los registró
            // Ordenamos cronológicamente de forma ascendente para estructurar el libro de balance
            $producto = Producto::with(['movimientos' => function($query) {
                $query->with('usuario:id_usuario,nombre')->orderBy('created_at', 'asc');
            }])->find($id_producto);

            if (!$producto) {
                return $this->error('El producto solicitado no existe.', 404);
            }

            $movimientos = [];
            $balanceAcumulado = 0.00;
            $costoFijo = (float) $producto->costo_actual; // Extraído directamente de tu modelo Producto

            // 2. Iterar sobre la relación para calcular el histórico del Kárdex
            foreach ($producto->movimientos as $mov) {
                $cantidad = (float) $mov->cantidad;
                $tipo = strtoupper($mov->tipo_movimiento);
                $entrada = 0.00;
                $salida = 0.00;

                if ($tipo === 'ENTRADA' || $tipo === 'COMPRA') {
                    $balanceAcumulado += $cantidad;
                    $entrada = $cantidad;
                } else if ($tipo === 'SALIDA' || $tipo === 'VENTA') {
                    $balanceAcumulado -= $cantidad;
                    $salida = $cantidad;
                }

                $movimientos[] = [
                    'fecha'                => $mov->created_at ? $mov->created_at->format('d/m/Y h:i A') : '-',
                    'tipo_movimiento'      => $tipo,
                    'documento_referencia' => $mov->referencia ?? '-',
                    'entrada'              => $entrada, // Nueva propiedad
                    'salida'               => $salida,  // Nueva propiedad
                    'costo_unitario'       => (float) $producto->costo_actual,
                    'stock_resultado'      => $balanceAcumulado, // Representa el Stock Actual en ese instante
                    'usuario_registra'     => $mov->usuario ? $mov->usuario->nombre : 'Sistema'
                ];
            }

            // 3. Invertimos el array para que en la interfaz aparezca el movimiento más nuevo arriba
            $movimientos = array_reverse($movimientos);

            // Retornamos las colecciones usando tus métodos helper
            return $this->success([
                'producto' => [
                    'id_producto'  => $producto->id_producto,
                    'codigo'       => $producto->codigo,
                    'descripcion'  => $producto->descripcion,
                    'stock_actual' => $producto->stock_actual
                ],
                'movimientos' => $movimientos
            ]);

        } catch (\Exception $e) {
            return $this->error("Error al procesar el Kárdex: " . $e->getMessage(), 500);
        }
    }
}
