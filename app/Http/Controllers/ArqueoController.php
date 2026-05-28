<?php

namespace App\Http\Controllers;

use App\Models\CajaSesion;
use App\Models\CajaMovimiento;
use App\Models\Estado;
use App\Services\CajaService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ArqueoController extends Controller
{
    protected $cajaService;

    public function __construct(CajaService $cajaService)
    {
        $this->cajaService = $cajaService;
    }

    /**
     * Muestra la pantalla principal
     */
    public function index()
    {
        // Se renderiza la vista limpia. El JS se encargará de pedir los datos al arrancar.
        return view('arqueo.index');
    }

    /**
     * Alimenta la función verificarEstadoCajaAlInicio() de JS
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
            // === CÁLCULO DE SALIDAS TOTALES (Manuales + Compras en efectivo) ===
            // Si manejas las compras en un campo dedicado (ej: total_compras_efectivo), súmalo aquí.
            // Si tus compras restan directo de total_salidas_manuales, déjalo solo con esa variable.
            $comprasEfectivo = $cajaActual->total_compras_efectivo ?? 0; // <--- Ajusta según tu columna real
            $salidasTotales = ($cajaActual->total_salidas_manuales ?? 0) + $comprasEfectivo;

            return response()->json([
                'activo'               => true,
                'id_caja_sesion'       => $cajaActual->id_apertura,
                'monto_apertura'       => $cajaActual->monto_apertura,
                'ventas_efectivo'      => $cajaActual->total_ventas_efectivo,
                'informativo_tarjetas' => $cajaActual->informativo_tarjetas ?? 0,
                'entradas_manuales'    => $cajaActual->total_entradas_manuales ?? 0,
                'salidas_manuales'     => $salidasTotales, // <=== Enviamos la suma total de egresos físicos
                'total_teorico'        => $cajaActual->total_teorico_esperado,
            ]);
        }

        return response()->json(['activo' => false]);
    }
    /**
     * PASO 1: Apertura de Caja (Retorna JSON para tu JavaScript)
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
            'informativo_tarjetas'   => 0, // <=== INICIALIZACIÓN EN CERO
            'id_estado'              => $estado->id_estado,
        ]);

        return response()->json([
            'res' => true,
            'message' => '¡Excelente! Caja abierta con éxito.'
        ]);
    }

    /**
     * PASO 3: Registrar Movimiento Manual (Ingresos/Egresos extraordinarios)
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function guardarMovimiento(Request $request)
    {
        // 1. Validar estrictamente los datos que vienen del formulario
        $request->validate([
            'tipo'     => 'required|in:INGRESO,EGRESO',
            'monto'    => 'required|numeric|min:0.01',
            'concepto' => 'required|string|max:250',
        ]);

        // 2. Localizar la caja activa usando tu servicio o fallback de seguridad
        $caja = $this->cajaService->obtenerCajaActivaHoy();

        if (!$caja) {
            $estadoActiva = Estado::where("nombre_estado", "ACTIVA")->first();
            $caja = CajaSesion::where('id_estado', $estadoActiva->id_estado)
                ->whereNull('fecha_cierre')
                ->first();
        }

        // Si de ninguna forma hay caja abierta, rechazar la operación
        if (!$caja) {
            return response()->json([
                'res'     => false,
                'message' => 'No se puede registrar el movimiento porque no hay ninguna sesión de caja abierta.'
            ], 422);
        }

        try {
            // 3. Ejecutar de forma transaccional para garantizar consistencia absoluta
            DB::transaction(function () use ($request, $caja) {

                // A) Crear la línea de auditoría en la tabla de movimientos
                CajaMovimiento::create([
                    'id_apertura' => $caja->id_apertura,
                    'tipo'        => $request->tipo,
                    'monto'       => $request->monto,
                    'concepto'    => strtoupper(trim($request->concepto)),
                ]);

                // B) Afectar los acumuladores correspondientes y el total físico esperado
                if ($request->tipo === 'INGRESO') {
                    $caja->total_entradas_manuales += $request->monto;
                    $caja->total_teorico_esperado  += $request->monto;
                } else {
                    $caja->total_salidas_manuales  += $request->monto;
                    $caja->total_teorico_esperado  -= $request->monto;
                }

                // C) Guardar los cambios en la cabecera de la sesión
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
     * PASO 4: Arqueo y Cierre (Homologado con las variables de tu JS)
     */
    public function cerrar(Request $request)
    {
        $request->validate([
            'id_caja_sesion' => 'required|exists:caja_sesiones,id_apertura',
            'total_fisico'   => 'required|numeric|min:0',
            'observaciones'  => 'nullable|string',
        ]);

        $estadoActiva = Estado::where("nombre_estado", "ACTIVA")->first();
        $caja = CajaSesion::findOrFail($request->id_caja_sesion);

        if ($caja->id_estado != $estadoActiva->id_estado) {
            return response()->json(['res' => false, 'message' => 'Esta caja ya se encuentra cerrada.'], 422);
        }

        // El cálculo de diferencia es perfecto porque 'total_teorico_esperado'
        // ya fue aislado estrictamente a billetes y monedas en Ventas y Compras.
        $diferencia = $request->total_fisico - $caja->total_teorico_esperado;
        $estadoCerrada = Estado::where("nombre_estado", "CERRADA")->first();

        $caja->update([
            'fecha_cierre'           => Carbon::now(),
            'total_efectivo_contado' => $request->total_fisico,
            'diferencia_final'       => $diferencia,
            'observaciones_cierre'   => $request->observaciones ? strtoupper($request->observaciones) : null,
            'id_estado'              => $estadoCerrada->id_estado,
        ]);

        return response()->json([
            'res' => true,
            'message' => 'La caja ha sido arqueada y cerrada exitosamente.'
        ]);
    }
}
