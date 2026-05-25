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

    // Inyectamos el servicio de caja
    public function __construct(CajaService $cajaService)
    {
        $this->cajaService = $cajaService;
    }

    /**
     * Muestra la pantalla principal de Control de Caja
     */
    public function index()
    {
        $estado = Estado::where("nombre_estado", "ACTIVA")->first();

        // 1. Verificamos si hay una caja olvidada de días anteriores
        $cajaOlvidada = CajaSesion::where('id_estado', $estado->id_estado) // 1 = ACTIVA
        ->whereNull('fecha_cierre')
            ->whereDate('fecha_apertura', '<', Carbon::today())
            ->first();

        // 2. Buscamos si ya hay una caja abierta el día de hoy
        $cajaActual = $this->cajaService->obtenerCajaActivaHoy();

        // Si hay una caja vieja olvidada, la prioridad es que la cierren
        $caja_a_cargar = $cajaOlvidada ?? $cajaActual;

        return view('arqueo.index', compact('caja_a_cargar'));
    }

    /**
     * PASO 1: Apertura de Caja (Paso Obligatorio)
     */
    public function aperturar(Request $request)
    {
        $request->validate([
            'monto_apertura' => 'required|numeric|min:0',
        ]);

        // Regla: No abrir si ya hay una caja activa hoy
        if ($this->cajaService->tieneCajaAbiertaHoy()) {
            return redirect()->back()->with('error', 'Ya existe una caja abierta para el día de hoy.');
        }

        // Regla: No abrir si hay una caja olvidada sin cerrar
        if ($this->cajaService->tieneCajaOlvidadaAbierta()) {
            return redirect()->back()->with('error', 'No puedes abrir una nueva caja porque hay una sesión anterior sin cerrar.');
        }

        $estado = Estado::where("nombre_estado", "ACTIVA")->first();

        // Crear la nueva sesión de caja
        CajaSesion::create([
            'id_usuario' => Auth::id(),
            'fecha_apertura' => Carbon::now(),
            'monto_apertura' => $request->monto_apertura,
            'total_teorico_esperado' => $request->monto_apertura, // Inicia igual al monto de apertura
            'id_estado' => $estado->id_estado, // 1 = ACTIVA (Asegúrate de que este ID coincida con tu tabla 'estados')
        ]);

        return redirect()->route('arqueo')->with('success', '¡Caja aperturada con éxito! Los módulos de facturación y compras ya están disponibles.');
    }

    /**
     * PASO 3: Movimientos Manuales (Ingresos o Egresos Extra de Efectivo)
     */
    public function guardarMovimiento(Request $request)
    {
        $request->validate([
            'tipo' => 'required|in:INGRESO,EGRESO',
            'monto' => 'required|numeric|min:0.01',
            'concepto' => 'required|string|max:250',
        ]);

        $estado = Estado::where("nombre_estado", "ACTIVA")->first();

        // Buscamos cuál es la caja activa a la que le afectará el movimiento
        $caja = $this->cajaService->obtenerCajaActivaHoy() ??
            CajaSesion::where('id_estado', $estado->id_estado)->whereNull('fecha_cierre')->first();

        if (!$caja) {
            return $this->success('No hay ninguna caja abierta para registrar movimientos.');
        }

        // Usamos una Transacción DB para asegurar que se guarde el movimiento y se actualice el teórico de la caja simultáneamente
        DB::transaction(function () use ($request, $caja) {

            // 1. Guardar el movimiento manual
            CajaMovimiento::create([
                'id_apertura' => $caja->id_apertura,
                'tipo' => $request->tipo,
                'monto' => $request->monto,
                'concepto' => strtoupper($request->concepto),
            ]);

            // 2. Recalcular y actualizar los totales en la sesión de caja
            if ($request->tipo === 'INGRESO') {
                $caja->total_entradas_manuales += $request->monto;
                $caja->total_teorico_esperado += $request->monto;
            } else {
                $caja->total_salidas_manuales += $request->monto;
                $caja->total_teorico_esperado -= $request->monto;
            }

            $caja->save();
        });

        return $this->success('Movimiento registrado correctamente y balance actualizado');
    }

    /**
     * PASO 4: Arqueo y Cierre de Caja (Fin del Turno)
     */
    public function cerrar(Request $request)
    {
        $request->validate([
            'id_apertura' => 'required|exists:caja_sesiones,id_apertura',
            'total_efectivo_contado' => 'required|numeric|min:0',
            'observaciones_cierre' => 'nullable|string',
        ]);
        $estado = Estado::where("nombre_estado", "ACTIVA")->first();

        $caja = CajaSesion::findOrFail($request->id_apertura);

        if ($caja->id_estado != $estado->id_estado) {
            return redirect()->back()->with('error', 'Esta caja ya se encuentra cerrada.');
        }

        // Calcular la diferencia final (Físico Contado menos el Teórico del Sistema)
        $diferencia = $request->total_efectivo_contado - $caja->total_teorico_esperado;

        $estadoCerrada = Estado::where("nombre_estado", "CERRADA")->first();

        // Cerrar la caja permanentemente
        $caja->update([
            'fecha_cierre' => Carbon::now(),
            'total_efectivo_contado' => $request->total_efectivo_contado,
            'diferencia_final' => $diferencia,
            'observaciones_cierre' => strtoupper($request->observaciones_cierre),
            'id_estado' => $estadoCerrada->id_estado, // 2 = CERRADA (Asegúrate de que este ID coincida con tu tabla 'estados')
        ]);

        return redirect()->route('arqueo')->with('success', 'La caja ha sido arqueada y cerrada exitosamente. Turno finalizado.');
    }
}
