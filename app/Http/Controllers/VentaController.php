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
use App\Models\VentaPago; // <-- NUEVO MODELO IMPORTADO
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
        $activo = Estado::where('nombre_estado', 'ACTIVO')->first();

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
        $activo = Estado::where('nombre_estado', 'ACTIVO')->first();

        $productos = Producto::select(
            'productos.id_producto',
            'productos.codigo',
            'productos.descripcion',
            'productos.stock_actual',
            'productos.costo_actual',
            'productos.codigo_barras',
            'pxl.margen_ganancia',
            DB::raw('ROUND(productos.costo_actual * (1 + (pxl.margen_ganancia / 100)), 2) as precio_venta')
        )
            ->join('precios_por_lista as pxl', function($join) use ($idLista) {
                $join->on('productos.id_producto', '=', 'pxl.id_producto')
                    ->where('pxl.id_lista', '=', $idLista);
            })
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
     * Procesa y liquida una venta en el POS incorporando Multi-Moneda y Pagos Mixtos
     */
    public function procesarVenta(Request $request) {
        // Validar la estructura mínima requerida para facturar con el desglose de abonos
        $request->validate([
            'id_lista_aplicada'          => 'required|integer',
            'cliente'                    => 'nullable|string|max:150',
            'metodo_pago'                => 'required|in:EFECTIVO,TARJETA,MIXTO', // <-- Acepta MIXTO
            'productos'                  => 'required|array|min:1',
            'productos.*.id_producto'    => 'required|integer',
            'productos.*.cantidad'       => 'required|numeric|gt:0',
            'productos.*.precio'         => 'required|numeric|gte:0',
            'abonos_desglose'            => 'required|array|min:1', // <-- NUEVA VALIDACIÓN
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
            $totalVenta = 0;

            // Calcular el total real en el backend para evitar alteraciones del frontend
            foreach ($productosCarrito as $item) {
                $totalVenta += $item['cantidad'] * $item['precio'];
            }

            // Generar el consecutivo de factura de forma interna
            $ultimaFactura = Venta::orderBy('id_venta', 'desc')->first();
            $siguienteNumero = 1;

            if ($ultimaFactura && preg_match('/FAC-(\d+)/', $ultimaFactura->no_factura, $matches)) {
                $siguienteNumero = intval($matches[1]) + 1;
            }

            $noFactura = 'FAC-' . str_pad($siguienteNumero, 6, '0', STR_PAD_LEFT);
            $estado = Estado::where("nombre_estado", 'FACTURADA')->first();

            // Crear la cabecera de la Venta (mantiene tus nomenclaturas originales o mixtas)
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

                // Restar el stock decimal o entero de manera uniforme
                $producto->decrement('stock_actual', $item['cantidad']);
            }

            // === 3. PERSISTENCIA DE ABONOS Y AFECTACIÓN FINANCIERA CENTRALIZADA ===
            $tasaFijaUSD = 36.60;

            // Variables acumuladoras temporales para procesar la factura de forma integral
            $totalEfectivoNioFactura = 0;
            $totalEfectivoUsdFactura = 0;
            $totalTarjetaFactura     = 0;

            foreach ($abonosDesglose as $abono) {
                // Registrar cada abono físico en la nueva tabla para auditoría y arqueo posterior
                VentaPago::create([
                    'id_venta'        => $venta->id_venta,
                    'tipo_pago'       => $abono['tipo'],
                    'monto_original'  => $abono['monto_original'],
                    'tasa_cambio'     => ($abono['tipo'] === 'EFECTIVO_USD') ? $tasaFijaUSD : 1.0000,
                    'equivalente_nio' => $abono['equivalente_nio']
                ]);

                // En lugar de guardar registros fragmentados de caja dentro del bucle, sumamos transitoriamente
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

            // B) Si la venta incluyó efectivo (ya sean Córdobas, Dólares o Mixtos), generamos UN SOLO movimiento consolidado
            if ($totalEfectivoNioFactura > 0) {
                $caja->total_ventas_efectivo  += $totalEfectivoNioFactura;
                $caja->total_teorico_esperado += $totalEfectivoNioFactura;

                // Construimos un concepto descriptivo e inteligente de auditoría
                $conceptoIngreso = "VENTA EFECTIVO NIO - FACTURA N° {$noFactura}";

                if ($totalEfectivoUsdFactura > 0) {
                    // Si el equivalente total ingresado supera al monto neto de dólares, fue un pago mixto real
                    $conceptoIngreso = ($totalEfectivoNioFactura > ($totalEfectivoUsdFactura * $tasaFijaUSD))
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
                // CORRECCIÓN CLAVE: El vuelto también disminuye el neto de ventas en efectivo real de la sesión de caja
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
            $cajaAsociada = CajaSesion::where('id_apertura', $venta->id_apertura)
                ->whereHas('estado', function($q) { $q->where('nombre_estado', 'ACTIVA'); })
                ->first();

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
                    $cajaAsociada->total_ventas_efectivo  += $vueltoOriginal; // <-- CORREGIDO AQUÍ TAMBIÉN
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
                'subtotal'    => (float) $venta->total_venta,
                'total_pagar' => (float) $venta->total_venta,
            ]
        ];

        $html = view('facturas.ticket_print', compact('ticketData'))->render();
        return response()->json(['html' => $html]);
    }
}
