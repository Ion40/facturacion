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

        // Si no hay hoy, buscamos si hay una olvidada de días anteriores
        if (!$cajaActual) {
            $estadoActiva = Estado::where("nombre_estado", "ACTIVA")->first();
            $cajaActual = CajaSesion::where('id_estado', $estadoActiva->id_estado)
                ->whereNull('fecha_cierre')
                ->first();
        }

        if ($cajaActual) {
            return response()->json([
                'activo' => true,
                'id_caja_sesion' => $cajaActual->id_apertura,
                'monto_apertura' => $cajaActual->monto_apertura,
                'ventas_efectivo' => $cajaActual->total_ventas_efectivo,
                'total_teorico' => $cajaActual->total_teorico_esperado,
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
            'id_usuario' => Auth::id(),
            'fecha_apertura' => Carbon::now(),
            'monto_apertura' => $request->monto_apertura,
            'total_teorico_esperado' => $request->monto_apertura,
            'id_estado' => $estado->id_estado,
        ]);

        return response()->json([
            'res' => true,
            'message' => '¡Excelente! Caja abierta con éxito.'
        ]);
    }

    /**
     * PASO 3: Movimientos Manuales
     */
    public function guardarMovimiento(Request $request)
    {
        $request->validate([
            'tipo' => 'required|in:INGRESO,EGRESO',
            'monto' => 'required|numeric|min:0.01',
            'concepto' => 'required|string|max:250',
        ]);

        $estado = Estado::where("nombre_estado", "ACTIVA")->first();
        $caja = $this->cajaService->obtenerCajaActivaHoy() ??
            CajaSesion::where('id_estado', $estado->id_estado)->whereNull('fecha_cierre')->first();

        if (!$caja) {
            return response()->json(['res' => false, 'message' => 'No hay ninguna caja abierta.'], 422);
        }

        DB::transaction(function () use ($request, $caja) {
            CajaMovimiento::create([
                'id_apertura' => $caja->id_apertura,
                'tipo' => $request->tipo,
                'monto' => $request->monto,
                'concepto' => strtoupper($request->concepto),
            ]);

            if ($request->tipo === 'INGRESO') {
                $caja->total_entradas_manuales += $request->monto;
                $caja->total_teorico_esperado += $request->monto;
            } else {
                $caja->total_salidas_manuales += $request->monto;
                $caja->total_teorico_esperado -= $request->monto;
            }
            $caja->save();
        });

        return response()->json(['res' => true, 'message' => 'Movimiento registrado correctamente y balance actualizado']);
    }

    /**
     * PASO 4: Arqueo y Cierre (Homologado con las variables de tu JS)
     */
    public function cerrar(Request $request)
    {
        // CORRECCIÓN: Validamos las variables exactamente como las manda el JS
        $request->validate([
            'id_caja_sesion' => 'required|exists:caja_sesiones,id_apertura',
            'total_fisico' => 'required|numeric|min:0',
            'observaciones' => 'nullable|string',
        ]);

        $estadoActiva = Estado::where("nombre_estado", "ACTIVA")->first();
        $caja = CajaSesion::findOrFail($request->id_caja_sesion);

        if ($caja->id_estado != $estadoActiva->id_estado) {
            return response()->json(['res' => false, 'message' => 'Esta caja ya se encuentra cerrada.'], 422);
        }

        $diferencia = $request->total_fisico - $caja->total_teorico_esperado;
        $estadoCerrada = Estado::where("nombre_estado", "CERRADA")->first();

        $caja->update([
            'fecha_cierre' => Carbon::now(),
            'total_efectivo_contado' => $request->total_fisico,
            'diferencia_final' => $diferencia,
            'observaciones_cierre' => $request->observaciones ? strtoupper($request->observaciones) : null,
            'id_estado' => $estadoCerrada->id_estado,
        ]);

        return response()->json([
            'res' => true,
            'message' => 'La caja ha sido arqueada y cerrada exitosamente.'
        ]);
    }
}
