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
use App\Models\VentaPago;
use App\Services\CajaService;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class VentaController extends Controller
{
    protected $cajaService;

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
        $activo = Estado::where('nombre_estado', 'ACTIVO')
            ->where('categoria', 'general')
            ->first();

        $listas = ListaPrecio::select('id_lista as id', 'nombre_lista as text')
            ->when($buscar, function ($query, $buscar) {
                return $query->where('nombre_lista', 'LIKE', '%' . $buscar . '%');
            })
            ->where('id_estado', $activo->id_estado)
            ->limit(10)
            ->get();

        return response()->json([
            'results' => $listas
        ]);
    }

    public function obtenerProductosPorLista(Request $request): JsonResponse
    {
        $idLista = $request->get('id_lista');
        if (!$idLista) {
            return response()->json([], 400);
        }

        $buscar = $request->get('buscar');
        $activo = Estado::where('nombre_estado', 'ACTIVO')
            ->where('categoria', 'general')
            ->first();

        $productos = Producto::select(
            'productos.id_producto',
            'productos.codigo',
            'productos.descripcion',
            'productos.stock_actual',
            'productos.costo_actual',
            'productos.codigo_barras',
            'cat.nombre_categoria as categoria',
            'pxl.margen_ganancia',
            DB::raw('ROUND(productos.costo_actual / NULLIF(1 - (pxl.margen_ganancia / 100.0), 0), 2) as precio_venta')
        )
            ->join('precios_por_lista as pxl', function($join) use ($idLista) {
                $join->on('productos.id_producto', '=', 'pxl.id_producto')
                    ->where('pxl.id_lista', '=', $idLista);
            })
            ->join('categorias as cat', 'productos.id_categoria', '=', 'cat.id_categoria')
            ->where('productos.id_estado', $activo->id_estado)
            ->when($buscar, function ($query, $buscar) {
                return $query->where(function($q) use ($buscar) {
                    $q->where('productos.descripcion', 'LIKE', "%{$buscar}%")
                        ->orWhere('productos.codigo', 'LIKE', "%{$buscar}%")
                        ->orWhere('productos.codigo_barras', '=', $buscar);
                });
            })
            ->limit(24)
            ->get();

        return response()->json($productos);
    }

    /**
     * Procesa y liquida una venta en el POS incorporando Multi-Moneda y Pagos Mixtos Dinámicos
     */
    public function procesarVenta(Request $request) {
        // Validar la estructura mínima requerida para facturar incorporando la tasa activa
        $request->validate([
            'id_lista_aplicada'          => 'required|integer',
            'cliente'                    => 'nullable|string|max:150',
            'metodo_pago'                => 'required|in:EFECTIVO,TARJETA,MIXTO',
            'tasa_cambio'                => 'required|numeric|gt:0', // <-- NUEVA VALIDACIÓN DE TASA VIVA
            'productos'                  => 'required|array|min:1',
            'productos.*.id_producto'    => 'required|integer',
            'productos.*.cantidad'       => 'required|numeric|gt:0',
            'abonos_desglose'            => 'required|array|min:1',
            'abonos_desglose.*.tipo'     => 'required|string|in:EFECTIVO_COR,EFECTIVO_USD,TARJETA',
            'abonos_desglose.*.monto_original' => 'required|numeric|gte:0',
            'abonos_desglose.*.equivalente_nio'=> 'required|numeric|gte:0',
        ]);

        // 1. Capturar la sesión de caja activa mediante el servicio
        $caja = $this->cajaService->obtenerCajaActivaHoy();
        if (!$caja) {
            return $this->error("No se puede facturar porque no hay ninguna sesión de caja abierta.");
        }

        DB::beginTransaction();

        try {
            $productosCarrito = $request->input('productos');
            $abonosDesglose = $request->input('abonos_desglose');
            $tasaActivaVenta = floatval($request->input('tasa_cambio')); // <-- CAPTURA DE TASA DINÁMICA DEL FRONTEND
            $totalVenta = 0;
            $idsProductos = array_unique(array_column($productosCarrito, 'id_producto'));
            $preciosLista = DB::table('productos as p')
                ->join('precios_por_lista as pxl', 'p.id_producto', '=', 'pxl.id_producto')
                ->where('pxl.id_lista', $request->input('id_lista_aplicada'))
                ->whereIn('p.id_producto', $idsProductos)
                ->select('p.id_producto', 'p.costo_actual', 'pxl.margen_ganancia')
                ->get()
                ->keyBy('id_producto');
            $preciosAplicados = [];

            // Calcular el precio real en el backend usando el margen sobre el precio final.
            foreach ($productosCarrito as $item) {
                $configuracionPrecio = $preciosLista->get($item['id_producto']);
                if (!$configuracionPrecio) {
                    throw new Exception("El producto con ID {$item['id_producto']} no pertenece a la lista de precios seleccionada.");
                }

                $divisorMargen = 1 - ((float) $configuracionPrecio->margen_ganancia / 100);
                if ($divisorMargen <= 0) {
                    throw new Exception("El margen configurado para el producto con ID {$item['id_producto']} debe ser menor al 100%.");
                }

                $precioAplicado = round((float) $configuracionPrecio->costo_actual / $divisorMargen, 2);
                $preciosAplicados[$item['id_producto']] = $precioAplicado;
                $totalVenta += $item['cantidad'] * $precioAplicado;
            }

            // Generar el consecutivo de factura de forma interna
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

            // Procesar el desglose de productos y sus movimientos de inventario
            foreach ($productosCarrito as $item) {
                $producto = Producto::find($item['id_producto']);
                if (!$producto) {
                    throw new Exception("El producto con ID {$item['id_producto']} ya no existe en el catálogo.");
                }

                if ($producto->stock_actual < $item['cantidad']) {
                    throw new Exception("Stock insuficiente para el producto '{$producto->descripcion}'. Stock actual: {$producto->stock_actual}, cantidad solicitada: {$item['cantidad']}.");
                }

                // Insertar el detalle de la factura
                DetalleVenta::create([
                    'id_venta'        => $venta->id_venta,
                    'id_producto'     => $item['id_producto'],
                    'cantidad'        => $item['cantidad'],
                    'precio_aplicado' => $preciosAplicados[$item['id_producto']],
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

                // Restar el stock decimal o entero de manera uniforme
                $producto->decrement('stock_actual', $item['cantidad']);
            }

            // === 3. PERSISTENCIA DE ABONOS Y AFECTACIÓN FINANCIERA CENTRALIZADA ===
            $totalEfectivoNioFactura = 0;
            $totalEfectivoUsdFactura = 0;
            $totalTarjetaFactura     = 0;

            foreach ($abonosDesglose as $abono) {
                // Registrar cada abono físico aplicando la tasa de cambio enviada por el POS
                VentaPago::create([
                    'id_venta'        => $venta->id_venta,
                    'tipo_pago'       => $abono['tipo'],
                    'monto_original'  => $abono['monto_original'],
                    'tasa_cambio'     => ($abono['tipo'] === 'EFECTIVO_USD') ? $tasaActivaVenta : 1.0000,
                    'equivalente_nio' => $abono['equivalente_nio']
                ]);

                if ($abono['tipo'] === 'EFECTIVO_COR') {
                    $totalEfectivoNioFactura += $abono['equivalente_nio'];
                }
                elseif ($abono['tipo'] === 'EFECTIVO_USD') {
                    $totalEfectivoNioFactura += $abono['equivalente_nio'];
                    $totalEfectivoUsdFactura += $abono['monto_original'];
                }
                elseif ($abono['tipo'] === 'TARJETA') {
                    $totalTarjetaFactura     += $abono['equivalente_nio'];
                }
            }

            // === 4. ASIGNACIÓN INTEGRAL EN LA SESIÓN Y LIBRO DE CAJA ===

            // A) Si la venta incluyó abono en tarjeta
            if ($totalTarjetaFactura > 0) {
                $caja->informativo_tarjetas += $totalTarjetaFactura;
            }

            // B) Si la venta incluyó efectivo, generamos UN SOLO movimiento consolidado
            if ($totalEfectivoNioFactura > 0) {
                $caja->total_ventas_efectivo  += $totalEfectivoNioFactura;
                $caja->total_teorico_esperado += $totalEfectivoNioFactura;

                // Construimos un concepto descriptivo dinámico usando la tasa activa
                $conceptoIngreso = "VENTA EFECTIVO NIO - FACTURA N° {$noFactura}";

                if ($totalEfectivoUsdFactura > 0) {
                    $conceptoIngreso = ($totalEfectivoNioFactura > ($totalEfectivoUsdFactura * $tasaActivaVenta))
                        ? "VENTA MIXTA (EFECTIVO NIO + \$ {$totalEfectivoUsdFactura}) - FACTURA N° {$noFactura}"
                        : "VENTA EFECTIVO USD (\$ {$totalEfectivoUsdFactura}) - FACTURA N° {$noFactura}";
                }

                CajaMovimiento::create([
                    'id_apertura' => $caja->id_apertura,
                    'tipo'        => 'INGRESO',
                    'monto'       => $totalEfectivoNioFactura,
                    'concepto'    => $conceptoIngreso,
                ]);
            }

            // C) Descontar el vuelto físico global en córdobas que salió de la caja
            $totalAbonadoNIO = $totalEfectivoNioFactura + $totalTarjetaFactura;
            $vueltoEntregado = $totalAbonadoNIO - $totalVenta;

            if ($vueltoEntregado > 0.01) {
                $caja->total_ventas_efectivo  -= $vueltoEntregado;
                $caja->total_teorico_esperado -= $vueltoEntregado;

                CajaMovimiento::create([
                    'id_apertura' => $caja->id_apertura,
                    'tipo'        => 'EGRESO',
                    'monto'       => $vueltoEntregado,
                    'concepto'    => "VUELTO ENTREGADO EN C\$ - FACTURA N° {$noFactura}",
                ]);
            }

            $caja->save();
            DB::commit();

            return $this->success([
                'message'  => 'Venta registrada correctamente.',
                'data'     => $venta,
                'id_venta' => $venta->id_venta
            ]);

        } catch (Exception $e) {
            DB::rollBack();
            return $this->error("Error al procesar la venta: " . $e->getMessage());
        }
    }

    public function mostrarVentas(Request $request) {
        try {
            $fechaInicio = Carbon::today()->startOfDay();
            $fechaFin = Carbon::today()->endOfDay();

            if ($request->filled('rango_fechas')) {
                $fechas = explode(' al ', $request->get('rango_fechas'));
                if (count($fechas) === 2) {
                    $fechaInicio = Carbon::createFromFormat('d-m-Y', trim($fechas[0]))->startOfDay();
                    $fechaFin = Carbon::createFromFormat('d-m-Y', trim($fechas[1]))->endOfDay();
                }
            }

            $estados = Estado::whereIn('nombre_estado', ['FACTURADA', 'ANULADA'])->pluck('id_estado', 'nombre_estado');
            $idFacturada = $estados->get('FACTURADA', 0);
            $idAnulada   = $estados->get('ANULADA', 0);

            $ventasPeriodo = Venta::whereBetween('created_at', [Carbon::today()->startOfDay(), Carbon::today()->endOfDay()])->get();
            $facturadas = $ventasPeriodo->where('id_estado', $idFacturada);
            $anuladas   = $ventasPeriodo->where('id_estado', $idAnulada);

            $metricas = [
                'total_facturado'  => number_format($facturadas->sum('total_venta'), 2, '.', ''),
                'count_facturadas' => $facturadas->count(),
                'total_anulado'    => number_format($anuladas->sum('total_venta'), 2, '.', ''),
                'count_anuladas'   => $anuladas->count(),
            ];

            $query = Venta::with(['estado', 'listaPrecio'])->whereBetween('created_at', [$fechaInicio, $fechaFin]);

            if ($request->filled('id_estado')) {
                $query->where('id_estado', $request->get('id_estado'));
            }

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

            return $this->success([
                'metricas'    => $metricas,
                'listaVentas' => $query->latest()->get(),
            ]);

        } catch (Exception $e) {
            return $this->error("Error al mostrar las ventas: " . $e->getMessage());
        }
    }

    public function obtenerDetallesVenta($id) {
        try {
            $venta = Venta::with(['detalles.producto', 'pagos', 'estado', 'usuario', 'listaPrecio'])->findOrFail($id);
            return $this->success($venta);
        } catch (Exception $e) {
            return $this->error("Error al mostrar el detalle de la venta: " . $e->getMessage());
        }
    }

    /**
     * Anula la venta, revierte el stock e impacta la caja leyendo el desglose real de abonos
     */
    public function anularVenta($id)
    {
        DB::beginTransaction();
        try {
            $venta = Venta::with(['detalles.producto', 'pagos', 'estado'])->findOrFail($id);

            // La caja se consulta por la apertura asociada, no por fecha ni
            // por la primera sesión activa disponible. El bloqueo evita que
            // una anulación y un cierre concurrentes pasen ambos la validación.
            $cajaAsociada = $venta->id_apertura
                ? CajaSesion::query()->lockForUpdate()->find($venta->id_apertura)
                : null;

            if ($cajaAsociada && ($cajaAsociada->fecha_cierre !== null || $cajaAsociada->estado?->nombre_estado === 'CERRADA')) {
                DB::rollBack();
                return response()->json([
                    'status' => 'error',
                    'message' => 'No es posible anular esta operación porque la caja asociada ya fue cerrada.'
                ], 422);
            }

            if ($venta->estado && $venta->estado->nombre_estado === 'ANULADA') {
                return $this->error("Esta factura ya se encuentra anulada");
            }

            $estadoAnulado = Estado::where('nombre_estado', 'ANULADA')->first();
            if (!$estadoAnulado) {
                throw new Exception("El estado 'ANULADA' no está parametrizado.");
            }

            // 1. Revertir inventario físico de productos
            foreach ($venta->detalles as $detalle) {
                $producto = $detalle->producto;
                if ($producto) {
                    $producto->stock_actual += $detalle->cantidad;
                    $producto->save();

                    MovimientoInventario::create([
                        'id_producto'     => $producto->id_producto,
                        'tipo_movimiento' => 'ENTRADA',
                        'cantidad'        => $detalle->cantidad,
                        'id_usuario'      => Auth::id() ?? 1,
                        'referencia'      => 'ANUL. FACT: ' . $venta->no_factura,
                        'created_at'      => now()
                    ]);
                }
            }

            // 2. Revertir los canales de dinero basándonos en la tabla venta_pagos
            if ($cajaAsociada) {
                foreach ($venta->pagos as $pago) {
                    if ($pago->tipo_pago === 'EFECTIVO_COR' || $pago->tipo_pago === 'EFECTIVO_USD') {
                        $cajaAsociada->total_ventas_efectivo  -= $pago->equivalente_nio;
                        $cajaAsociada->total_teorico_esperado -= $pago->equivalente_nio;

                        CajaMovimiento::create([
                            'id_apertura' => $cajaAsociada->id_apertura,
                            'tipo'        => 'EGRESO',
                            'monto'       => $pago->equivalente_nio,
                            'concepto'    => "ANULACIÓN DE COBRO EFECTIVO ({$pago->tipo_pago}) - FAC N° {$venta->no_factura}",
                        ]);
                    }
                    elseif ($pago->tipo_pago === 'TARJETA') {
                        $cajaAsociada->informativo_tarjetas -= $pago->equivalente_nio;
                    }
                }

                // SINCRONIZACIÓN DE ANULACIÓN: Al anular, se reintegra el vuelto original restado para balancear la sesión
                $totalAbonado = $venta->pagos->sum('equivalente_nio');
                $vueltoOriginal = $totalAbonado - $venta->total_venta;

                if ($vueltoOriginal > 0.01) {
                    $cajaAsociada->total_ventas_efectivo  += $vueltoOriginal;
                    $cajaAsociada->total_teorico_esperado += $vueltoOriginal;

                    CajaMovimiento::create([
                        'id_apertura' => $cajaAsociada->id_apertura,
                        'tipo'        => 'INGRESO',
                        'monto'       => $vueltoOriginal,
                        'concepto'    => "REINTEGRO DE VUELTO POR ANULACIÓN - FAC N° {$venta->no_factura}",
                    ]);
                }

                $cajaAsociada->save();
            }

            $venta->id_estado = $estadoAnulado->id_estado;
            $venta->save();

            DB::commit();

            return response()->json([
                'status'  => 'success',
                'message' => "La factura {$venta->no_factura} fue anulada y el stock/caja se restablecieron correctamente."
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
        $venta = Venta::with(['detalles.producto.unidad', 'usuario', 'estado', 'listaPrecio'])->findOrFail($id);

        $itemsMapeados = $venta->detalles->map(function ($detalle) {
            return [
                'codigo'      => $detalle->producto->codigo ?? '',
                'descripcion' => $detalle->producto->descripcion ?? 'PRODUCTO SIN NOMBRE',
                'unidad'      => $detalle->producto->unidad->descripcion ?? 'UND',
                'cantidad'    => (float) $detalle->cantidad,
                'precio'      => (float) $detalle->precio_aplicado,
                'total'       => (float) $detalle->subtotal,
            ];
        })->toArray();

        $pagosDetallados = $venta->pagos->map(function($pago) {
            return [
                'metodo' => str_replace('_', ' ', $pago->tipo_pago),
                'monto'  => (float) $pago->equivalente_nio
            ];
        })->toArray();

        // Si no hay pagos registrados, usamos el método de pago original
        if (empty($pagosDetallados)) {
            $pagosDetallados = [['metodo' => $venta->metodo_pago ?? 'EFECTIVO', 'monto' => (float)$venta->total_venta]];
        }

        $ticketData = [
            'empresa' => [
                'empresa_nombre' => 'CARNICERIA/ABARROTERIA',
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
                'metodo_pago'     => $venta->metodo_pago ?? 'EFECTIVO',
                'pagos' => $pagosDetallados
            ],
            'items' => $itemsMapeados,
            'totales' => [
                'subtotal'    => (float) $venta->total_venta,
                'total_pagar' => (float) $venta->total_venta,
            ]
        ];

        $html = view('facturas.ticket_print', compact('ticketData'))->render();
        return response()->json([
            'html' => $html,
            'ticketData' => $ticketData
        ]);
    }

    /**
     * Retorna la vista HTML renderizada del ticket de Fin de Día de la caja activa.
     */
    public function previsualizarFinDia(Request $request)
    {
        try {
            // 1. Obtener la caja activa
            $caja = $this->cajaService->obtenerCajaActivaHoy();

            if (!$caja) {
                return response()->json([
                    'status'  => 'error',
                    'message' => 'No hay una sesión de caja activa.'
                ], 400);
            }

            $estadoFacturada = Estado::where('nombre_estado', 'FACTURADA')->first();

            // 2. Traer las ventas de esta sesión
            $ventasRaw = Venta::with(['pagos', 'usuario'])
                ->where('id_apertura', $caja->id_apertura)
                ->where('id_estado', $estadoFacturada->id_estado)
                ->orderBy('created_at', 'asc')
                ->get();

            // AGREGA ESTO PARA DEPURAR
            \Log::info("DEBUG FIN DE DIA:", [
                'caja_id' => $caja->id_apertura,
                'estado_id' => $estadoFacturada->id_estado,
                'total_ventas_encontradas' => $ventasRaw->count(),
                'ids_encontrados' => $ventasRaw->pluck('no_factura')->toArray()
            ]);

            $ventasMapeadas = [];
            $totalGeneral = 0;
            $totalEfectivoNeto = 0;
            $totalTarjeta = 0;

            foreach ($ventasRaw as $item) {
                $montoTotal = (float) $item->total_venta;
                $totalGeneral += $montoTotal;

                $efectivoAbonado = 0;
                $tarjetaAbonada = 0;

                if ($item->pagos->count() > 0) {
                    \Log::info("DEBUG PAGOS FACTURA {$item->no_factura}:", $item->pagos->pluck('tipo_pago')->toArray());
                    foreach ($item->pagos as $pago) {
                        if (in_array($pago->tipo_pago, ['EFECTIVO_COR', 'EFECTIVO_USD'])) {
                            $efectivoAbonado += (float) $pago->equivalente_nio;
                        } elseif ($pago->tipo_pago === 'TARJETA') {
                            $tarjetaAbonada += (float) $pago->equivalente_nio;
                        }
                    }
                } else {
                    if ($item->metodo_pago === 'TARJETA') {
                        $tarjetaAbonada = $montoTotal;
                    } else {
                        $efectivoAbonado = $montoTotal;
                    }
                }

                $totalRecibido = $efectivoAbonado + $tarjetaAbonada;
                $vueltoEntregado = $totalRecibido - $montoTotal;

                if ($vueltoEntregado > 0.01 && $efectivoAbonado > 0) {
                    $efectivoAbonado -= $vueltoEntregado;
                }

                $totalEfectivoNeto += $efectivoAbonado;
                $totalTarjeta += $tarjetaAbonada;

                $ventasMapeadas[] = [
                    'numero' => $item->no_factura ?? 'S/N',
                    'hora'   => $item->created_at->format('h:i A'),
                    'total'  => $montoTotal
                ];
            }

            // 3. Estructurar el Ticket Data igual que en tu otro método
            $ticketData = [
                'empresa' => [
                    'empresa_nombre' => 'CARNICERIA/ABARROTERIA',
                    'nombre'         => 'LA CAPITAL DEL CORTE',
                    'direccion'      => 'Ciudad Sandino zona 11, De la iglesia cristo viene 1 cuadra al Norte.',
                    'telefono'       => '86801557',
                ],
                'caja' => [
                    'fecha_impresion' => now()->format('d/m/Y h:i A'),
                    'cajero'          => Auth::user()->nombre ?? 'Cajero Core',
                    'cantidad_items'  => count($ventasMapeadas)
                ],
                'ventas'  => $ventasMapeadas,
                'totales' => [
                    'general'  => $totalGeneral,
                    'efectivo' => $totalEfectivoNeto,
                    'tarjeta'  => $totalTarjeta,
                ]
            ];

            // Renderizar la vista
            $html = view('facturas.ticket_fin_dia_print', ['data' => $ticketData])->render();

            return response()->json([
                'html' => $html,
                'ticketData' => $ticketData
            ]);

        } catch (Exception $e) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Error al generar el reporte: ' . $e->getMessage()
            ], 500);
        }
    }
}
