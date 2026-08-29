<?php

namespace App\Http\Controllers;

use App\Models\CajaSesion;
use App\Models\CajaMovimiento;
use App\Models\Estado;
use App\Models\Venta;
use App\Models\Compra; // <-- IMPORTANTE: Agregar el modelo Compra
use App\Services\CajaService;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ArqueoController extends Controller
{
    protected $cajaService;

    // Únicamente inicializa el campo de tasa en la vista; los cálculos usan la tasa recibida.
    private const TASA_CAMBIO_USD_POR_DEFECTO = 36.60;

    public function __construct(CajaService $cajaService)
    {
        $this->cajaService = $cajaService;
    }

    /**
     * Muestra la pantalla principal
     */
    public function index()
    {
        return view('arqueo.index', [
            'tasaCambioUsdPredeterminada' => self::TASA_CAMBIO_USD_POR_DEFECTO,
        ]);
    }

    /**
     * Alimenta la función verificarEstadoCajaAlInicio() de JS y rellena las tarjetas informativas
     */
    public function obtenerEstadoCaja()
    {
        $cajaActual = $this->cajaService->obtenerCajaActivaHoy();

        if (!$cajaActual) {
            $estadoActiva = Estado::where("nombre_estado", "ACTIVA")->first();
            $cajaActual = CajaSesion::where('id_estado', $estadoActiva->id_estado)
                ->whereNull('fecha_cierre')
                ->first();
        }

        if ($cajaActual) {
            // 1. Obtener las compras del turno según su método de pago
            $comprasTurno = Compra::where('id_apertura', $cajaActual->id_apertura)->get();

            $comprasEfectivo = $comprasTurno->where('metodo_pago', 'EFECTIVO')->sum('total_compra');
            $comprasTarjeta  = $comprasTurno->where('metodo_pago', 'TARJETA')->sum('total_compra');
            $comprasBolsillo = $comprasTurno->where('metodo_pago', 'BOLSILLO')->sum('total_compra');

            // 2. Calcular las salidas que de verdad afectaron la gaveta física
            $salidasTotalesEfectivo = ($cajaActual->total_salidas_manuales ?? 0) + $comprasEfectivo;

            return response()->json([
                'activo'               => true,
                'id_caja_sesion'       => $cajaActual->id_apertura,
                'monto_apertura'       => $cajaActual->monto_apertura,
                'ventas_efectivo'      => $cajaActual->total_ventas_efectivo,
                'entradas_manuales'    => $cajaActual->total_entradas_manuales ?? 0,
                'salidas_manuales'     => $salidasTotalesEfectivo, // Dinero físico que salió
                'total_teorico'        => $cajaActual->total_teorico_esperado, // Cuadre estricto de billetes

                // === NUEVOS FLUJOS INFORMATIVOS PARA TU VISTA ===
                'ventas_tarjeta'       => $cajaActual->informativo_tarjetas ?? 0, // total_pagos_tarjeta en JS
                'compras_tarjeta'      => $comprasTarjeta,  // total_compras_tarjeta en JS
                'compras_bolsillo'     => $comprasBolsillo, // total_compras_bolsillo en JS
                'ventas_transferencia' => $cajaActual->informativo_transferencias ?? 0, // total_pagos_transferencia en JS
            ]);
        }

        return response()->json(['activo' => false]);
    }

    /**
     * PASO 1: Apertura de Caja
     */
    public function aperturar(Request $request)
    {
        $request->validate([
            'monto_apertura' => 'required|numeric|min:0',
        ]);

        if ($this->cajaService->tieneCajaAbiertaHoy() || $this->cajaService->tieneCajaOlvidadaAbierta()) {
            return response()->json([
                'res' => false,
                'message' => 'Ya existe una sesión de caja activa en el sistema.'
            ], 422);
        }

        $estado = Estado::where("nombre_estado", "ACTIVA")->first();

        CajaSesion::create([
            'id_usuario'             => Auth::id(),
            'fecha_apertura'         => Carbon::now(),
            'monto_apertura'         => $request->monto_apertura,
            'total_teorico_esperado' => $request->monto_apertura,
            'informativo_tarjetas'   => 0,
            'id_estado'              => $estado->id_estado,
        ]);

        return response()->json([
            'res' => true,
            'message' => '¡Excelente! Caja abierta con éxito.'
        ]);
    }

    /**
     * PASO 3: Registrar Movimiento Manual
     */
    public function guardarMovimiento(Request $request)
    {
        $request->validate([
            'tipo'     => 'required|in:INGRESO,EGRESO',
            'monto'    => 'required|numeric|min:0.01',
            'concepto' => 'required|string|max:250',
        ]);

        $caja = $this->cajaService->obtenerCajaActivaHoy();

        if (!$caja) {
            $estadoActiva = Estado::where("nombre_estado", "ACTIVA")->first();
            $caja = CajaSesion::where('id_estado', $estadoActiva->id_estado)
                ->whereNull('fecha_cierre')
                ->first();
        }

        if (!$caja) {
            return response()->json([
                'res'     => false,
                'message' => 'No se puede registrar el movimiento porque no hay ninguna sesión de caja abierta.'
            ], 422);
        }

        try {
            DB::transaction(function () use ($request, $caja) {
                CajaMovimiento::create([
                    'id_apertura' => $caja->id_apertura,
                    'tipo'        => $request->tipo,
                    'monto'       => $request->monto,
                    'concepto'    => strtoupper(trim($request->concepto)),
                ]);

                if ($request->tipo === 'INGRESO') {
                    $caja->total_entradas_manuales += $request->monto;
                    $caja->total_teorico_esperado  += $request->monto;
                } else {
                    $caja->total_salidas_manuales  += $request->monto;
                    $caja->total_teorico_esperado  -= $request->monto;
                }

                $caja->save();
            });

            return response()->json([
                'res'     => true,
                'message' => 'Movimiento manual registrado correctamente y balance de caja actualizado.'
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'res'     => false,
                'message' => 'Ocurrió un error interno al procesar el movimiento: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * PASO 4: Arqueo y Cierre (Soporta desglose bimonetario arrays)
     */
    public function cerrar(Request $request)
    {
        $request->validate([
            'id_caja_sesion'       => 'required|exists:caja_sesiones,id_apertura',
            'total_fisico'         => 'required|numeric|min:0',
            'tasa_cambio_usd'      => 'required|numeric|gt:0',
            'observaciones'        => 'nullable|string',
            'desglose'             => 'required|array',
            'desglose.*.denominacion' => 'required|numeric',
            'desglose.*.tipo'         => 'required|string',
            'desglose.*.moneda'       => 'required|string|in:NIO,USD',
            'desglose.*.cantidad'     => 'required|integer|min:1',
        ]);

        $estadoActiva = Estado::where("nombre_estado", "ACTIVA")->first();
        $caja = CajaSesion::findOrFail($request->id_caja_sesion);

        if ($caja->id_estado != $estadoActiva->id_estado) {
            return response()->json(['res' => false, 'message' => 'Esta caja ya se encuentra cerrada.'], 422);
        }

        // =========================================================================
        // VALIDACIÓN: Verificar si existen facturas en este turno antes de cerrar
        // =========================================================================
        $estadoFacturada = Estado::where('nombre_estado', 'FACTURADA')->first();
        $idEstadoFacturada = $estadoFacturada ? $estadoFacturada->id_estado : 0;

        $existeFacturas = Venta::where('id_apertura', $caja->id_apertura)
            ->where('id_estado', $idEstadoFacturada)
            ->exists(); // 'exists()' es mucho más rápido y óptimo que usar 'count()'

        if (!$existeFacturas) {
            return response()->json([
                'res'     => false,
                'message' => 'No es posible realizar el cierre de caja porque no se ha registrado ninguna factura en este turno.'
            ], 422);
        }
        // =========================================================================

        try {
            $tasaCambioUsd = (float) $request->input('tasa_cambio_usd');
            $totalFisicoCalculado = collect($request->input('desglose'))->sum(function (array $item) use ($tasaCambioUsd) {
                $subtotal = (float) $item['denominacion'] * (int) $item['cantidad'];

                return $item['moneda'] === 'USD'
                    ? $subtotal * $tasaCambioUsd
                    : $subtotal;
            });
            $totalFisicoCalculado = round($totalFisicoCalculado, 2);
            $diferencia = $totalFisicoCalculado - $caja->total_teorico_esperado;
            $estadoCerrada = Estado::where("nombre_estado", "CERRADA")->first();

            DB::transaction(function () use ($request, $caja, $diferencia, $estadoCerrada, $totalFisicoCalculado) {
                $caja->update([
                    'fecha_cierre'           => Carbon::now(),
                    'total_efectivo_contado' => $totalFisicoCalculado,
                    'diferencia_final'       => $diferencia,
                    'observaciones_cierre'   => $request->observaciones ? strtoupper($request->observaciones) : null,
                    'id_estado'              => $estadoCerrada->id_estado,
                ]);
            });

            return response()->json([
                'res' => true,
                'message' => 'La caja ha sido arqueada y cerrada exitosamente.'
            ]);

        } catch (Exception $e) {
            return response()->json([
                'res' => false,
                'message' => 'Error al guardar el arqueo: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Generar Ticket de Previsualización (Auditoría Integral Bancaria y de Bolsillo)
     */
    public function generarTicketCierre(Request $request)
    {
        $request->validate([
            'tasa_cambio_usd' => 'required|numeric|gt:0',
        ]);

        $tasaCambioUsd = (float) $request->input('tasa_cambio_usd');

        try {
            $caja = $this->cajaService->obtenerCajaActivaHoy();

            if (!$caja) {
                return response()->json(['status' => 'error', 'message' => 'No hay ninguna sesión de caja activa para cerrar.'], 400);
            }

            $estados = Estado::whereIn('nombre_estado', ['FACTURADA', 'ANULADA'])->pluck('id_estado', 'nombre_estado');
            $idFacturada = $estados->get('FACTURADA', 0);
            $idAnulada   = $estados->get('ANULADA', 0);

            $ventasCaja = Venta::where('id_apertura', $caja->id_apertura)->get();

            $cantFacturadas = $ventasCaja->where('id_estado', $idFacturada)->count();
            $cantAnuladas   = $ventasCaja->where('id_estado', $idAnulada)->count();
            $totalAnulado   = $ventasCaja->where('id_estado', $idAnulada)->sum('total_venta');

            $cajaActual = CajaSesion::where('id_estado', $caja->id_estado)
                ->whereNull('fecha_cierre')
                ->first();

            $movimientos = CajaMovimiento::where('id_apertura', $caja->id_apertura)->get();

            $ingresosManuales = $movimientos->where('tipo', 'INGRESO')->where('concepto', 'NOT LIKE', 'VENTA%')->sum('monto');

            // 1. Egresos manuales puros (salidas de caja de mantenimiento, viáticos sueltos, etc.)
            $egresosManualesPuros = $cajaActual->total_salidas_manuales ?? 0;

            // 2. Traer y agrupar de manera estricta todas las compras del turno actual
            $comprasTurno = Compra::where('id_apertura', $caja->id_apertura)->get();

            $comprasEfectivo = $comprasTurno->where('metodo_pago', 'EFECTIVO')->sum('total_compra');
            $comprasTarjeta  = $comprasTurno->where('metodo_pago', 'TARJETA')->sum('total_compra');
            $comprasBolsillo = $comprasTurno->where('metodo_pago', 'BOLSILLO')->sum('total_compra');

            // 3. CONCILIACIÓN DE EFECTIVO REAL: Sumamos egresos manuales de caja + compras liquidadas en efectivo
            $totalSalidasGavetaEfectivo = $egresosManualesPuros + $comprasEfectivo;

            $cierreData = [
                'empresa' => [
                    'nombre'    => 'LA CAPITAL DEL CORTE',
                    'direccion' => 'Ciudad Sandino zona 11, De la iglesia cristo viene 1c al Norte.',
                    'telefono'  => '86801557'
                ],
                'caja' => [
                    'id_apertura'       => $caja->id_apertura,
                    'cajero'            => Auth::user()->nombre ?? 'Cajero Core',
                    'fecha_apertura'    => Carbon::parse($caja->fecha_apertura)->format('d/m/Y h:i A'),
                    'fecha_cierre'      => now()->format('d/m/Y h:i A'),
                    'monto_apertura'    => (float) $caja->monto_apertura,
                    'ventas_efectivo'   => (float) $caja->total_ventas_efectivo,
                    'ingresos_manuales' => (float) $ingresosManuales,

                    // === AQUÍ SE INYECTA EL CÁLCULO SUMADO COMPRAS + EGRESOS MANUALES ===
                    'egresos_manuales'  => (float) $totalSalidasGavetaEfectivo,

                    'efectivo_esperado' => (float) $caja->total_teorico_esperado,
                    'ventas_tarjeta'    => (float) $caja->informativo_tarjetas,
                    'total_neto_dia'    => (float) ($caja->total_ventas_efectivo + $caja->informativo_tarjetas),
                    'tasa_cambio_aplicada' => $tasaCambioUsd,

                    // Propiedades para renderizar en los flujos informativos
                    'compras_tarjeta'   => (float) $comprasTarjeta,
                    'compras_bolsillo'  => (float) $comprasBolsillo,
                ],
                'auditoria' => [
                    'cant_facturadas' => $cantFacturadas,
                    'cant_anuladas'   => $cantAnuladas,
                    'total_anulado'   => (float) $totalAnulado,
                ]
            ];

            $html = view('facturas.cierre_print', compact('cierreData'))->render();

            return response()->json(['status' => 'success', 'html' => $html]);

        } catch (Exception $e) {
            return response()->json(['status' => 'error', 'message' => 'Error al generar el cierre: ' . $e->getMessage()], 500);
        }
    }
}
