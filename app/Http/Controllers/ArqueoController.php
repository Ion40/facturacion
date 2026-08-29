<?php

namespace App\Http\Controllers;

use App\Models\CajaSesion;
use App\Models\CajaCierre;
use App\Models\CajaMovimiento;
use App\Models\Estado;
use App\Models\Venta;
use App\Models\Compra; // <-- IMPORTANTE: Agregar el modelo Compra
use App\Models\User;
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
        // Primero se toma la apertura de hoy. Si no existe, se toma la caja
        // atrasada más antigua, con un criterio explícito y determinista.
        $tipoCaja = 'ACTUAL';
        $cajaActual = $this->cajaService->obtenerCajaActivaActual();

        if (!$cajaActual) {
            $tipoCaja = 'ATRASADA';
            $cajaActual = $this->cajaService->obtenerCajasPendientesCierre()->first();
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
                'id_apertura'         => $cajaActual->id_apertura,
                'tipo_caja'            => $tipoCaja,
                'fecha_apertura'       => $cajaActual->fecha_apertura?->format('d/m/Y H:i'),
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
                'puede_gestionar'      => $this->cajaService->usuarioPuedeGestionarCaja($cajaActual),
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

        // Los movimientos manuales son operativos y solo corresponden a la
        // caja actual; una caja atrasada queda disponible para arqueo/cierre,
        // pero no recibe nuevas operaciones.
        $caja = $this->cajaService->obtenerCajaActivaActual();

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
            'id_caja_sesion'       => 'required|integer|exists:caja_sesiones,id_apertura',
            'total_fisico'         => 'required|numeric|min:0',
            'tasa_cambio_usd'      => 'required|numeric|gt:0',
            'observaciones'        => 'nullable|string',
            'desglose'             => 'required|array',
            'desglose.*.denominacion' => 'required|numeric|gt:0',
            'desglose.*.tipo'         => 'required|string|in:BILLETE,MONEDA',
            'desglose.*.moneda'       => 'required|string|in:NIO,USD',
            'desglose.*.cantidad'     => 'required|integer|min:1',
        ]);

        $desglose = $request->input('desglose', []);
        $tasaCambioUsd = (float) $request->input('tasa_cambio_usd');
        if ($errorDesglose = $this->validarDenominacionesArqueo($desglose)) {
            return response()->json(['res' => false, 'message' => $errorDesglose], 422);
        }

        $detallesSnapshot = $this->calcularDetallesArqueo($desglose, $tasaCambioUsd);
        $totalFisicoCalculado = round(collect($detallesSnapshot)->sum('equivalente_nio'), 2);

        // El total enviado por el navegador se valida, pero el cierre usa el
        // valor recalculado en backend como fuente de verdad.
        if (abs($totalFisicoCalculado - (float) $request->input('total_fisico')) > 0.01) {
            return response()->json([
                'res' => false,
                'message' => 'El total físico no coincide con el desglose de denominaciones enviado.'
            ], 422);
        }

        try {
            $resultado = DB::transaction(function () use ($request, $detallesSnapshot, $totalFisicoCalculado) {
                $caja = CajaSesion::query()
                    ->lockForUpdate()
                    ->find((int) $request->input('id_caja_sesion'));

                if (!$caja) {
                    throw new Exception('La apertura indicada no existe.');
                }

                if (!$this->cajaService->usuarioPuedeGestionarCaja($caja)) {
                    throw new \Illuminate\Auth\Access\AuthorizationException('No tienes autorización para cerrar esta caja.');
                }

                $idEstadoActiva = $this->cajaService->obtenerIdEstado('ACTIVA');
                if ((int) $caja->id_estado !== (int) $idEstadoActiva || $caja->fecha_cierre !== null) {
                    throw new \RuntimeException('Esta caja ya se encuentra cerrada.');
                }

                if ($caja->cierre()->exists()) {
                    throw new \RuntimeException('Esta caja ya tiene un cierre histórico registrado.');
                }

                $idEstadoCerrada = $this->cajaService->obtenerIdEstado('CERRADA');
                if (!$idEstadoCerrada) {
                    throw new Exception("El estado 'CERRADA' no está parametrizado.");
                }

                $diferencia = round($totalFisicoCalculado - (float) $caja->total_teorico_esperado, 2);
                $fechaCierre = now();
                $resumen = $this->obtenerResumenFinanciero($caja);

                $caja->update([
                    'fecha_cierre'           => $fechaCierre,
                    'total_efectivo_contado' => $totalFisicoCalculado,
                    'diferencia_final'       => $diferencia,
                    'observaciones_cierre'   => $request->input('observaciones') ? strtoupper(trim($request->input('observaciones'))) : null,
                    'id_estado'              => $idEstadoCerrada,
                ]);

                $cierre = CajaCierre::create([
                    'id_apertura'          => $caja->id_apertura,
                    'id_usuario_cierre'    => Auth::id(),
                    'fecha_cierre'         => $fechaCierre,
                    'tasa_cambio_usd'      => (float) $request->input('tasa_cambio_usd'),
                    'efectivo_esperado'    => (float) $caja->total_teorico_esperado,
                    'efectivo_contado'     => $totalFisicoCalculado,
                    'diferencia'           => $diferencia,
                    'ventas_efectivo'      => $resumen['ventas_efectivo'],
                    'ingresos_manuales'    => $resumen['ingresos_manuales'],
                    'egresos_efectivo'     => $resumen['egresos_efectivo'],
                    'ventas_tarjeta'       => $resumen['ventas_tarjeta'],
                    'ventas_transferencia' => $resumen['ventas_transferencia'],
                    'compras_tarjeta'      => $resumen['compras_tarjeta'],
                    'compras_bolsillo'     => $resumen['compras_bolsillo'],
                    'total_neto_dia'       => $resumen['total_neto_dia'],
                    'observaciones'        => $caja->observaciones_cierre,
                ]);

                foreach ($detallesSnapshot as $detalle) {
                    $cierre->detalles()->create($detalle);
                }

                return $cierre;
            });

            return response()->json([
                'res' => true,
                'id_cierre' => $resultado->id_cierre,
                'message' => 'La caja ha sido arqueada y cerrada exitosamente.'
            ]);
        } catch (\Illuminate\Auth\Access\AuthorizationException $e) {
            return response()->json(['res' => false, 'message' => $e->getMessage()], 403);
        } catch (\RuntimeException $e) {
            return response()->json(['res' => false, 'message' => $e->getMessage()], 422);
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
            'id_caja_sesion'   => 'required|integer|exists:caja_sesiones,id_apertura',
            'tasa_cambio_usd' => 'required|numeric|gt:0',
            'total_fisico'    => 'nullable|numeric|min:0',
            'desglose'        => 'nullable',
            'observaciones'   => 'nullable|string',
        ]);

        $tasaCambioUsd = (float) $request->input('tasa_cambio_usd');
        $desglose = $request->input('desglose', '[]');
        $desglose = is_string($desglose) ? json_decode($desglose, true) : $desglose;

        if (!is_array($desglose)) {
            return response()->json(['status' => 'error', 'message' => 'El desglose de efectivo no es válido.'], 422);
        }

        if ($errorDesglose = $this->validarDenominacionesArqueo($desglose)) {
            return response()->json(['status' => 'error', 'message' => $errorDesglose], 422);
        }

        try {
            $caja = $this->cajaService->obtenerCajaPorApertura((int) $request->input('id_caja_sesion'));

            if (!$caja || $caja->fecha_cierre !== null || (int) $caja->id_estado !== (int) $this->cajaService->obtenerIdEstado('ACTIVA')) {
                return response()->json(['status' => 'error', 'message' => 'La caja indicada no está abierta.'], 422);
            }

            if (!$this->cajaService->usuarioPuedeGestionarCaja($caja)) {
                return response()->json(['status' => 'error', 'message' => 'No tienes autorización para consultar esta caja.'], 403);
            }

            $estados = Estado::whereIn('nombre_estado', ['FACTURADA', 'ANULADA'])->pluck('id_estado', 'nombre_estado');
            $idFacturada = $estados->get('FACTURADA', 0);
            $idAnulada   = $estados->get('ANULADA', 0);

            $ventasCaja = Venta::where('id_apertura', $caja->id_apertura)->get();

            $cantFacturadas = $ventasCaja->where('id_estado', $idFacturada)->count();
            $cantAnuladas   = $ventasCaja->where('id_estado', $idAnulada)->count();
            $totalAnulado   = $ventasCaja->where('id_estado', $idAnulada)->sum('total_venta');

            $resumen = $this->obtenerResumenFinanciero($caja);
            $detallesSnapshot = $this->calcularDetallesArqueo($desglose, $tasaCambioUsd);
            $totalFisicoCalculado = round(collect($detallesSnapshot)->sum('equivalente_nio'), 2);
            $diferencia = round($totalFisicoCalculado - (float) $caja->total_teorico_esperado, 2);

            if ($request->filled('total_fisico') && abs($totalFisicoCalculado - (float) $request->input('total_fisico')) > 0.01) {
                return response()->json(['status' => 'error', 'message' => 'El total físico no coincide con el desglose enviado.'], 422);
            }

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
                    'ventas_efectivo'   => $resumen['ventas_efectivo'],
                    'ingresos_manuales' => $resumen['ingresos_manuales'],
                    'egresos_manuales'  => $resumen['egresos_efectivo'],
                    'efectivo_esperado' => (float) $caja->total_teorico_esperado,
                    'efectivo_contado'  => $totalFisicoCalculado,
                    'diferencia'        => $diferencia,
                    'ventas_tarjeta'    => $resumen['ventas_tarjeta'],
                    'ventas_transferencia' => $resumen['ventas_transferencia'],
                    'total_neto_dia'    => $resumen['total_neto_dia'],
                    'tasa_cambio_aplicada' => $tasaCambioUsd,
                    'compras_tarjeta'   => $resumen['compras_tarjeta'],
                    'compras_bolsillo'  => $resumen['compras_bolsillo'],
                    'observaciones'     => $request->input('observaciones') ? strtoupper(trim($request->input('observaciones'))) : null,
                ],
                'auditoria' => [
                    'cant_facturadas' => $cantFacturadas,
                    'cant_anuladas'   => $cantAnuladas,
                    'total_anulado'   => (float) $totalAnulado,
                ],
                'desglose' => $detallesSnapshot,
            ];

            $html = view('facturas.cierre_print', compact('cierreData'))->render();

            return response()->json(['status' => 'success', 'html' => $html]);

        } catch (Exception $e) {
            return response()->json(['status' => 'error', 'message' => 'Error al generar el cierre: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Lista de snapshots históricos de cierre.
     */
    public function historial(Request $request)
    {
        $filtros = $request->only([
            'fecha_apertura_desde',
            'fecha_apertura_hasta',
            'fecha_cierre_desde',
            'fecha_cierre_hasta',
            'id_usuario',
            'estado',
        ]);

        $cajas = $this->cajaService
            ->consultaHistorialCajas($filtros)
            ->paginate(10)
            ->withQueryString();

        $usuarios = User::query()
            ->whereHas('cajaSesiones')
            ->orderBy('nombre')
            ->get(['id_usuario', 'nombre']);

        return view('arqueo.historial', compact('cajas', 'usuarios'));
    }

    /**
     * Detalle auditable de un cierre. El fallback permite consultar sesiones
     * cerradas antes de existir el snapshot, aunque no tengan denominaciones.
     */
    public function detalle($id)
    {
        $cierre = CajaCierre::with(['apertura.usuario', 'usuarioCierre', 'detalles'])
            ->where('id_apertura', $id)
            ->first();

        if ($cierre) {
            return view('arqueo.detalle', [
                'cierre' => $cierre,
                'caja' => $cierre->apertura,
                'detalles' => $cierre->detalles,
            ]);
        }

        $caja = CajaSesion::with('usuario')->findOrFail($id);
        abort_unless($caja->fecha_cierre !== null, 404);

        return view('arqueo.detalle', [
            'cierre' => null,
            'caja' => $caja,
            'detalles' => collect(),
        ]);
    }

    /**
     * Impresión del snapshot histórico correspondiente.
     */
    public function imprimir($id)
    {
        $cierre = CajaCierre::with(['apertura.usuario', 'usuarioCierre', 'detalles'])
            ->where('id_apertura', $id)
            ->first();

        if ($cierre) {
            $cierreData = $this->construirDatosImpresionHistorica($cierre);
        } else {
            $caja = CajaSesion::with('usuario')->findOrFail($id);
            abort_unless($caja->fecha_cierre !== null, 404);
            $cierreData = $this->construirDatosImpresionLegacy($caja);
        }

        return view('facturas.cierre_print', compact('cierreData'));
    }

    /**
     * Verifica que el payload conserve las denominaciones y tipos del arqueo
     * existente. No se aceptan denominaciones inventadas desde JavaScript.
     */
    private function validarDenominacionesArqueo(array $desglose): ?string
    {
        $denominaciones = [
            'NIO' => [
                '1000.00' => 'BILLETE', '500.00' => 'BILLETE', '200.00' => 'BILLETE',
                '100.00' => 'BILLETE', '50.00' => 'BILLETE', '20.00' => 'BILLETE',
                '10.00' => 'BILLETE', '5.00' => 'MONEDA', '1.00' => 'MONEDA',
                '0.50' => 'MONEDA',
            ],
            'USD' => [
                '100.00' => 'BILLETE', '50.00' => 'BILLETE', '20.00' => 'BILLETE',
                '10.00' => 'BILLETE', '5.00' => 'BILLETE', '1.00' => 'BILLETE',
            ],
        ];

        foreach ($desglose as $indice => $item) {
            if (!is_array($item) || !isset($item['moneda'], $item['denominacion'], $item['tipo'], $item['cantidad'])) {
                return "El desglose de la posición {$indice} está incompleto.";
            }

            $moneda = strtoupper((string) $item['moneda']);
            $claveDenominacion = number_format((float) $item['denominacion'], 2, '.', '');
            $cantidad = filter_var($item['cantidad'], FILTER_VALIDATE_INT);

            if (!isset($denominaciones[$moneda][$claveDenominacion])) {
                return "La denominación indicada en la posición {$indice} no está permitida.";
            }

            if ($denominaciones[$moneda][$claveDenominacion] !== strtoupper((string) $item['tipo'])) {
                return "El tipo de la denominación en la posición {$indice} no es válido.";
            }

            if ($cantidad === false || $cantidad < 1) {
                return "La cantidad de la posición {$indice} debe ser un entero positivo.";
            }
        }

        return null;
    }

    /**
     * Produce el detalle persistible sin cambiar la fórmula actual:
     * denominación x cantidad y, para USD, equivalente x tasa.
     */
    private function calcularDetallesArqueo(array $desglose, float $tasaCambioUsd): array
    {
        return collect($desglose)->map(function (array $item) use ($tasaCambioUsd): array {
            $moneda = strtoupper((string) $item['moneda']);
            // Se conserva el orden y la precisión del cálculo actual: primero
            // se suman los equivalentes y únicamente el total final se redondea.
            $subtotal = (float) $item['denominacion'] * (int) $item['cantidad'];
            $equivalenteNio = $moneda === 'USD'
                ? $subtotal * $tasaCambioUsd
                : $subtotal;

            return [
                'moneda' => $moneda,
                'tipo' => strtoupper((string) $item['tipo']),
                'denominacion' => (float) $item['denominacion'],
                'cantidad' => (int) $item['cantidad'],
                'subtotal' => $subtotal,
                'equivalente_nio' => $equivalenteNio,
            ];
        })->values()->all();
    }

    /**
     * Resume los mismos flujos que ya usa la pantalla de arqueo, sin tocar
     * cómo Ventas o Compras los generan.
     */
    private function obtenerResumenFinanciero(CajaSesion $caja): array
    {
        $comprasTurno = Compra::where('id_apertura', $caja->id_apertura)->get();
        $comprasEfectivo = (float) $comprasTurno->where('metodo_pago', 'EFECTIVO')->sum('total_compra');
        $comprasTarjeta = (float) $comprasTurno->where('metodo_pago', 'TARJETA')->sum('total_compra');
        $comprasBolsillo = (float) $comprasTurno->where('metodo_pago', 'BOLSILLO')->sum('total_compra');
        $ventasEfectivo = (float) ($caja->total_ventas_efectivo ?? 0);
        $ventasTarjeta = (float) ($caja->informativo_tarjetas ?? 0);

        return [
            'ventas_efectivo' => $ventasEfectivo,
            'ingresos_manuales' => (float) ($caja->total_entradas_manuales ?? 0),
            'egresos_efectivo' => (float) ($caja->total_salidas_manuales ?? 0) + $comprasEfectivo,
            'ventas_tarjeta' => $ventasTarjeta,
            'ventas_transferencia' => (float) ($caja->informativo_transferencias ?? 0),
            'compras_tarjeta' => $comprasTarjeta,
            'compras_bolsillo' => $comprasBolsillo,
            'total_neto_dia' => $ventasEfectivo + $ventasTarjeta,
        ];
    }

    private function construirDatosImpresionHistorica(CajaCierre $cierre): array
    {
        $caja = $cierre->apertura;
        $resumen = [
            'ventas_efectivo' => (float) $cierre->ventas_efectivo,
            'ingresos_manuales' => (float) $cierre->ingresos_manuales,
            'egresos_efectivo' => (float) $cierre->egresos_efectivo,
            'ventas_tarjeta' => (float) $cierre->ventas_tarjeta,
            'ventas_transferencia' => (float) $cierre->ventas_transferencia,
            'compras_tarjeta' => (float) $cierre->compras_tarjeta,
            'compras_bolsillo' => (float) $cierre->compras_bolsillo,
            'total_neto_dia' => (float) $cierre->total_neto_dia,
        ];

        return [
            'empresa' => [
                'nombre' => 'LA CAPITAL DEL CORTE',
                'direccion' => 'Ciudad Sandino zona 11, De la iglesia cristo viene 1c al Norte.',
                'telefono' => '86801557',
            ],
            'caja' => [
                'id_apertura' => $cierre->id_apertura,
                'cajero' => $cierre->usuarioCierre?->nombre ?? $caja->usuario?->nombre ?? 'S/N',
                'fecha_apertura' => $caja->fecha_apertura?->format('d/m/Y h:i A'),
                'fecha_cierre' => $cierre->fecha_cierre?->format('d/m/Y h:i A'),
                'monto_apertura' => (float) $caja->monto_apertura,
                'tasa_cambio_aplicada' => (float) $cierre->tasa_cambio_usd,
                'efectivo_esperado' => (float) $cierre->efectivo_esperado,
                'efectivo_contado' => (float) $cierre->efectivo_contado,
                'diferencia' => (float) $cierre->diferencia,
                'observaciones' => $cierre->observaciones,
                ...$resumen,
            ],
            'desglose' => $cierre->detalles->toArray(),
        ];
    }

    private function construirDatosImpresionLegacy(CajaSesion $caja): array
    {
        return [
            'empresa' => [
                'nombre' => 'LA CAPITAL DEL CORTE',
                'direccion' => 'Ciudad Sandino zona 11, De la iglesia cristo viene 1c al Norte.',
                'telefono' => '86801557',
            ],
            'caja' => [
                'id_apertura' => $caja->id_apertura,
                'cajero' => $caja->usuario?->nombre ?? 'S/N',
                'fecha_apertura' => $caja->fecha_apertura?->format('d/m/Y h:i A'),
                'fecha_cierre' => $caja->fecha_cierre?->format('d/m/Y h:i A'),
                'monto_apertura' => (float) $caja->monto_apertura,
                'efectivo_esperado' => (float) $caja->total_teorico_esperado,
                'efectivo_contado' => (float) $caja->total_efectivo_contado,
                'diferencia' => (float) $caja->diferencia_final,
                'observaciones' => $caja->observaciones_cierre,
            ],
            'desglose' => [],
        ];
    }
}
