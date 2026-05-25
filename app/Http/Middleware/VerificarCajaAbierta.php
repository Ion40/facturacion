<?php

namespace App\Http\Middleware;

use Closure;
use App\Services\CajaService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerificarCajaAbierta
{
    protected $cajaService;

    // Inyectamos nuestro servicio de caja único por día
    public function __construct(CajaService $cajaService)
    {
        $this->cajaService = $cajaService;
    }

    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        // CASO 1: Hay una caja abierta de días anteriores (Se les olvidó cerrar)
        if ($this->cajaService->tieneCajaOlvidadaAbierta()) {
            if ($request->expectsJson()) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Operación denegada. Hay una caja de un día anterior que no se ha cerrado.'
                ], 403);
            }

            return redirect()->route('arqueo')
                ->with('error', '¡Atención! Hay una caja abierta de una fecha anterior. Debes realizar el Arqueo y Cierre de esa caja antes de poder facturar o comprar.');
        }

        // CASO 2: No hay ninguna caja abierta el día de hoy
        if (!$this->cajaService->tieneCajaAbiertaHoy()) {

            // Si es una petición AJAX (por ejemplo, si están usando Axios/Fetch para guardar la factura)
            if ($request->expectsJson()) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Operación denegada. Debe aperturar la caja del día de hoy para poder proceder.'
                ], 403);
            }

            // Si es una navegación normal por el navegador
            return redirect()->route('arqueo')
                ->with('error', '¡Acceso Restringido! Es obligatorio abrir la caja con el monto inicial para activar la facturación y compras del día.');
        }

        // Si todo está en orden (hay caja abierta hoy), lo deja pasar al módulo
        return $next($request);
    }
}
