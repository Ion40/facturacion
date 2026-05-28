<?php

namespace App\Http\Controllers;

use App\Models\CajaMovimiento;
use App\Models\CajaSesion;
use App\Models\DetalleVenta;
use App\Models\Estado;
use App\Models\ListaPrecio;
use App\Models\MovimientoInventario;
use App\Models\Producto;
use App\Models\Venta;
use App\Services\CajaService;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class VentaController extends Controller
{
    protected $cajaService; // <-- PROPIEDAD AGREGADA

    // Constructor inyectando el CajaService
    public function __construct(CajaService $cajaService)
    {
        $this->cajaService = $cajaService;
    }

    public function index() {
        return view('venta.index');
    }

    public function listaVentas() {
        $estados = Estado::whereIn('nombre_estado', ['FACTURADA', 'ANULADA'])->pluck('id_estado', 'nombre_estado');
        return view('venta.listaVentas', compact('estados'));
    }

    public function obtenerListaPrecios(Request $request): JsonResponse
    {
        $buscar = $request->get('term');

        $activo = Estado::where('nombre_estado', 'ACTIVO')->first();

        $listas = ListaPrecio::select('id_lista as id', 'nombre_lista as text')
            ->when($buscar, function ($query, $buscar) {
                return $query->where('nombre_lista', 'LIKE', '%' . $buscar . '%');
            })
            ->where('id_estado', $activo->id_estado) // Opcional: Solo traer listas activas si manejas estados
            ->limit(10) // Limitar resultados por rendimiento
            ->get();

        // Select2 espera estrictamente un objeto con la propiedad "results"
        return response()->json([
            'results' => $listas
        ]);
    }

    public function obtenerProductosPorLista(Request $request): JsonResponse
    {
        // Validar que se reciba el ID de la lista
        $idLista = $request->get('id_lista');
        if (!$idLista) {
            return response()->json([], 400);
        }

        $buscar = $request->get('buscar');

        $activo = Estado::where('nombre_estado', 'ACTIVO')->first();

        // Construimos la consulta sobre el modelo de Producto
        $productos = Producto::select(
            'productos.id_producto',
            'productos.codigo',
            'productos.descripcion',
            'productos.stock_actual',
            'productos.costo_actual',
            'productos.codigo_barras',
            'pxl.margen_ganancia',
            // Fórmula: costo * (1 + (margen / 100)) calculada desde la DB
            DB::raw('ROUND(productos.costo_actual * (1 + (pxl.margen_ganancia / 100)), 2) as precio_venta')
        )
            // Hacemos el JOIN con tu tabla intermedia real 'precios_por_lista'
            ->join('precios_por_lista as pxl', function($join) use ($idLista) {
                $join->on('productos.id_producto', '=', 'pxl.id_producto')
                    ->where('pxl.id_lista', '=', $idLista);
            })
            // Solo productos activos (asumiendo que 1 es el ID del estado activo)
            ->where('productos.id_estado', $activo->id_estado)
            // Filtro dinámico por código o descripción [F2]
            ->when($buscar, function ($query, $buscar) {
                return $query->where(function($q) use ($buscar) {
                    $q->where('productos.descripcion', 'LIKE', "%{$buscar}%")
                        ->orWhere('productos.codigo', 'LIKE', "%{$buscar}%")
                        ->orWhere('productos.codigo_barras', '=', $buscar);
                });
            })
            ->limit(24) // Romper en bloques para máxima fluidez en la interfaz POS
            ->get();

        return response()->json($productos);
    }

    /**
     * Procesa y liquida una venta en el POS
     * */
    public function procesarVenta(Request $request) {
        //Validar la estructura mínima requerida para facturar
        $request->validate([
            'id_lista_aplicada' => 'required|integer',
            'cliente'           => 'nullable|string|max:150',
            'metodo_pago'       => 'required|in:EFECTIVO,TARJETA',
            'productos'         => 'required|array|min:1',
            'productos.*.id_producto' => 'required|integer',
            'productos.*.cantidad'   => 'required|numeric|gt:0',
            'productos.*.precio'     => 'required|numeric|gte:0',
        ]);

        // 1. Capturar la sesión de caja activa mediante el servicio
        $caja = $this->cajaService->obtenerCajaActivaHoy();
        if (!$caja) {
            return $this->error("No se puede facturar porque no hay ninguna sesión de caja abierta.");
        }

        DB::beginTransaction();

        try {
            $productosCarrito = $request->input('productos');
            $totalVenta = 0;

            // Calcular el total real en el backend para evitar alteraciones del frontend
            foreach ($productosCarrito as $item) {
                $totalVenta += $item['cantidad'] * $item['precio'];
            }

            // Generar el consecutivo de factura de forma interna (ej: 'FAC-00001')
            $ultimaFactura = Venta::orderBy('id_venta', 'desc')->first();
            $siguienteNumero = 1;

            if ($ultimaFactura && preg_match('/FAC-(\d+)/', $ultimaFactura->no_factura, $matches)) {
                $siguienteNumero = intval($matches[1]) + 1;
            }

            $noFactura = 'FAC-' . str_pad($siguienteNumero, 6, '0', STR_PAD_LEFT);

            $estado = Estado::where("nombre_estado", 'FACTURADA')->first();

            // Crear la cabecera de la Venta
            $venta = Venta::create([
                'no_factura'        => $noFactura,
                'cliente'           => $request->input('cliente') ?? 'Cliente Eventual',
                'id_lista_aplicada' => $request->input('id_lista_aplicada'),
                'id_usuario'        => Auth::id() ?? 1,
                'id_estado'         => $estado->id_estado,
                'id_apertura'       => $caja->id_apertura,
                'metodo_pago'       => $request->input('metodo_pago'),
                'total_venta'       => $totalVenta,
                'fecha_venta'       => now(),
            ]);

            //Procesar el desglose de productos y sus movimientos de inventario
            foreach ($productosCarrito as $item) {
                //Validar stock del producto antes de descontar
                $producto = Producto::find($item['id_producto']);
                if (!$producto) {
                    throw new Exception("El producto con ID {$producto->codigo} ya no existe en el catálogo.");
                }

                if ($producto->stock_actual < $item['cantidad']) {
                    throw new Exception("Stock insuficiente para el producto '{$producto->descripcion}'.
                    Stock actual: {$producto->stock_actual}, cantidad solicitada: {$item['cantidad']}.");
                }

                //Insertar el detalle de la factura
                DetalleVenta::create([
                    'id_venta'        => $venta->id_venta,
                    'id_producto'     => $item['id_producto'],
                    'cantidad'        => $item['cantidad'],
                    'precio_aplicado' => $item['precio'],
                ]);

                // Registrar el movimiento de Kardex / Inventario como SALIDA
                MovimientoInventario::create([
                    'id_producto'     => $item['id_producto'],
                    'tipo_movimiento' => 'SALIDA',
                    'cantidad'        => $item['cantidad'],
                    'id_usuario'      => Auth::id() ?? 1,
                    'referencia'      => "VENTA DE MERCADERÍA - FACTURA N° {$noFactura}",
                    'created_at'      => now()
                ]);

                // restar el stock
                $producto->decrement('stock_actual', $item['cantidad']);
            }

            // === 3. AFECTACIÓN FINANCIERA SEGÚN MÉTODO DE PAGO ===
            if ($venta->metodo_pago === 'EFECTIVO') {
                $caja->total_ventas_efectivo += $totalVenta;
                $caja->total_teorico_esperado += $totalVenta; // El efectivo real esperado sube

                // NUEVO: Registrar auditoría detallada en el historial de movimientos de caja
                CajaMovimiento::create([
                    'id_apertura' => $caja->id_apertura,
                    'tipo'        => 'INGRESO',
                    'monto'       => $totalVenta,
                    'concepto'    => "VENTA EN EFECTIVO - FACTURA N° {$noFactura}",
                ]);
            } else {
                $caja->informativo_tarjetas += $totalVenta;  // Solo registro en el campo informativo de tarjetas
                // Nota: El total_teorico_esperado NO se incrementa porque no ingresó papel moneda físico a la caja.
            }
            $caja->save();

            DB::commit();

            $return = [
                'message' => 'Venta registrada correctamente.',
                'data'   => $venta,
                'id_venta' => $venta->id_venta
            ];

            return $this->success($return);

        } catch (Exception $e) {
            DB::rollBack();
            return $this->error("Error al procesar la venta: " . $e->getMessage());
        }
    }

    public function mostrarVentas(Request $request) {
        try {
            // 1. Establecer rango de fechas inicial por defecto (el día de hoy)
            $fechaInicio = Carbon::today()->startOfDay();
            $fechaFin = Carbon::today()->endOfDay();

            // 2. Procesar el rango de fechas dinámico si viene desde el frontend (Flatpickr)
            if ($request->filled('rango_fechas')) {
                // Flatpickr envía: "21-05-2026 al 25-05-2026"
                $fechas = explode(' al ', $request->get('rango_fechas'));

                if (count($fechas) === 2) {
                    $fechaInicio = Carbon::createFromFormat('d-m-Y', trim($fechas[0]))->startOfDay();
                    $fechaFin = Carbon::createFromFormat('d-m-Y', trim($fechas[1]))->endOfDay();
                }
            }

            // 3. Obtener IDs de los estados desde la base de datos
            $estados = Estado::whereIn('nombre_estado', ['FACTURADA', 'ANULADA'])
                ->pluck('id_estado', 'nombre_estado');

            $idFacturada = $estados->get('FACTURADA', 0);
            $idAnulada   = $estados->get('ANULADA', 0);

            // 4. Obtener las ventas del periodo seleccionado para las Métricas de las Cards
            // NOTA: Si prefieres que las métricas SIEMPRE sean de hoy fijo sin importar el Flatpickr,
            // cambia [$fechaInicio, $fechaFin] por [Carbon::today()->startOfDay(), Carbon::today()->endOfDay()]

            //$ventasPeriodo = Venta::whereBetween('created_at', [$fechaInicio, $fechaFin])->get();
            $ventasPeriodo = Venta::whereBetween('created_at', [Carbon::today()->startOfDay(), Carbon::today()->endOfDay()])->get();

            // Filtrar la colección en memoria para ahorrar queries a la BD
            $facturadas = $ventasPeriodo->where('id_estado', $idFacturada);
            $anuladas   = $ventasPeriodo->where('id_estado', $idAnulada);

            $metricas = [
                'total_facturado'  => number_format($facturadas->sum('total_venta'), 2, '.', ''),
                'count_facturadas' => $facturadas->count(),
                'total_anulado'    => number_format($anuladas->sum('total_venta'), 2, '.', ''),
                'count_anuladas'   => $anuladas->count(),
            ];

            // 5. Preparar la consulta base para el listado de la Tabla
            $query = Venta::with(['estado', 'listaPrecio']) // Agregamos cliente por si acaso
            ->whereBetween('created_at', [$fechaInicio, $fechaFin]);

            // 6. Filtrar por el Tab de Estado seleccionado
            if ($request->filled('id_estado')) {
                $query->where('id_estado', $request->get('id_estado'));
            }

            // 7. Filtrar por el Input de Búsqueda Personalizado
            if ($request->filled('buscar')) {
                $busqueda = $request->get('buscar');
                $query->where(function ($q) use ($busqueda) {
                    $q->where('no_factura', 'LIKE', "%{$busqueda}%")
                        ->orWhere('cliente', 'LIKE', "%{$busqueda}%")
                        ->orWhereHas('listaPrecio', function ($q2) use ($busqueda) {
                            $q2->where('nombre_lista', 'LIKE', "%{$busqueda}%");
                        })->orWhereHas('estado', function ($q3) use ($busqueda) {
                            $q3->where('nombre_estado', 'LIKE', "%{$busqueda}%");
                        });
                });
            }

            // 8. Ejecutar la consulta ordenada por lo más reciente
            $listaVentas = $query->latest()->get();

            $resultado = [
                'metricas'    => $metricas,
                'listaVentas' => $listaVentas,
            ];

            return $this->success($resultado);

        } catch (Exception $e) {
            return $this->error("Error al mostrar las ventas: " . $e->getMessage());
        }
    }

    public function obtenerDetallesVenta($id) {
        try {
            $venta = Venta::with(['detalles.producto', 'estado', 'usuario', 'listaPrecio'])
                ->findOrFail($id);

            return $this->success($venta);
        } catch (Exception $e) {
            return $this->error("Error al mostrar el detalle de la venta: " . $e->getMessage());
        }
    }

    /**
     * Anula la venta y revierte el stock físico incrementándolo de nuevo.
     */
    public function anularVenta($id)
    {
        DB::beginTransaction();

        try {
            // Cargamos la venta con sus relaciones usando las FKs correctas
            $venta = Venta::with(['detalles.producto', 'estado'])->findOrFail($id);

            // 1. Evitar re-anulación
            if ($venta->estado && $venta->estado->nombre_estado === 'ANULADA') {
                return $this->error("Esta factura ya se encuentra anulada");
            }

            // 2. Localizar el ID del estado Anulado en tu sistema
            $estadoAnulado = Estado::where('nombre_estado', 'ANULADA')->first();
            if (!$estadoAnulado) {
                throw new Exception("El estado 'ANULADA' no está parametrizado en el sistema.");
            }

            // 3. Revertir inventario por cada artículo facturado
            foreach ($venta->detalles as $detalle) {
                $producto = $detalle->producto;

                if ($producto) {
                    $producto->stock_actual += $detalle->cantidad;
                    $producto->save();

                    // Registramos la devolución física en el kárdex
                    MovimientoInventario::create([
                        'id_producto'     => $producto->id_producto,
                        'tipo_movimiento' => 'ENTRADA',
                        'cantidad'        => $detalle->cantidad,
                        'id_usuario'      => Auth::id() ?? 1, // Fallback por si corres pruebas sin sesión
                        'referencia'      => 'ANUL. FACT: ' . $venta->no_factura,
                        'created_at'      => now()
                    ]);
                }
            }

            // REVERSIÓN DE DINERO EN CAJA:
            // Buscamos si la caja a la que pertenece la factura aún sigue abierta (ACTIVA)
            $cajaAsociada = CajaSesion::where('id_apertura', $venta->id_apertura)
                ->whereHas('estado', function($q) {
                    $q->where('nombre_estado', 'ACTIVA');
                })->first();

            // Si la caja sigue abierta, restamos el dinero del turno para evitar diferencias físicas ficticias
            if ($cajaAsociada) {
                if ($venta->metodo_pago === 'EFECTIVO') {
                    $cajaAsociada->total_ventas_efectivo -= $venta->total_venta;
                    $cajaAsociada->total_teorico_esperado -= $venta->total_venta;

                    CajaMovimiento::create([
                        'id_apertura' => $cajaAsociada->id_apertura,
                        'tipo'        => 'EGRESO', // Sale dinero teórico para corregir el balance
                        'monto'       => $venta->total_venta,
                        'concepto'    => "ANULACIÓN DE FACTURA N° {$venta->no_factura}",
                    ]);
                } else {
                    $cajaAsociada->informativo_tarjetas -= $venta->total_venta;
                }
                $cajaAsociada->save();
            }

            // 4. Actualizar el estado de la cabecera de la venta utilizando tu FK 'id_estado'
            $venta->id_estado = $estadoAnulado->id_estado;
            $venta->save();

            DB::commit();

            return response()->json([
                'status'  => 'success',
                'message' => "La factura {$venta->no_factura} fue anulada y el stock se restableció correctamente."
            ], 200);

        } catch (Exception $e) {
            DB::rollBack();
            return response()->json([
                'status'  => 'error',
                'message' => 'Ocurrió un problema al anular la venta: ' . $e->getMessage()
            ], 500);
        }
    }

    public function previsualizarTicket($id)
    {
        // Carga con las relaciones exactas de tus modelos
        $venta = Venta::with([
            'detalles.producto.unidad',
            'usuario',
            'estado'
        ])->findOrFail($id);

        // Mapeamos el desglose de productos usando tus nombres de columnas
        $itemsMapeados = $venta->detalles->map(function ($detalle) {
            return [
                'codigo'      => $detalle->producto->codigo ?? '',
                'descripcion' => $detalle->producto->descripcion ?? 'PRODUCTO SIN NOMBRE',
                'unidad'      => $detalle->producto->unidad->descripcion ?? 'UND', // Ajustar según tu tabla unidades
                'cantidad'    => (float) $detalle->cantidad,
                'precio'      => (float) $detalle->precio_aplicado,
                'total'       => (float) $detalle->subtotal, // Usamos tu Accessor dinámico 'subtotal'
            ];
        })->toArray();

        // Estructura limpia adaptada a tus campos de base de datos
        $ticketData = [
            'empresa' => [
                'empresa_nombre' => 'CARNICERIA/ABARROTERÍA',
                'nombre'    => 'LA CAPITAL DEL CORTE',
                'direccion' => 'Cuidad sandino zona 11,De la iglesia cristo viene 1 cuadra al Norte.',
                'telefono'  => '86801557',
                'copias' => 2
            ],
            'factura' => [
                'numero'          => $venta->no_factura ?? 'PROV-' . $venta->id_venta,
                'cliente'         => strtoupper($venta->cliente ?? 'CONSUMIDOR FINAL'),
                'fecha'           => $venta->fecha_venta ? $venta->fecha_venta->format('d/m/Y h:i A') : $venta->created_at->format('d/m/Y h:i A'),
                'facturador'      => $venta->usuario->nombre ?? 'Cajero Core',
                'estado'          => $venta->estado->nombre_estado ?? 'VIGENTE',
                'lista_precios'   => $venta->listaPrecio->nombre_lista ?? 'General',
                'total_unidades'  => $venta->detalles->sum('cantidad'),
                'total_items'     => $venta->detalles->count(),
                'metodo_pago'     => $venta->metodo_pago ?? 'EFECTIVO'
            ],
            'items' => $itemsMapeados,
            'totales' => [
                // Al no haber IVA desglosado en fillable, asumimos total como neto o manejamos el cálculo respectivo
                'subtotal'    => (float) $venta->total_venta,
                'total_pagar' => (float) $venta->total_venta,
            ]
        ];

        // Retornamos el HTML renderizado del componente para que el JS lo inyecte en el modal
        $html = view('facturas.ticket_print', compact('ticketData'))->render();

        return response()->json(['html' => $html]);
    }
}
