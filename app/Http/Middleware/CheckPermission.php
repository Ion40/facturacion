<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckPermission
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next, string $moduleName, string $permissionName): Response
    {
        $user = $request->user();

        if (!$user) {
            return redirect()->route('login');
        }

        // Usa el método optimizado en memoria que acabamos de crear
        if (!$user->tienePermiso($moduleName, $permissionName)) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'No tienes privilegios suficientes para realizar esta acción.'
                ], 403);
            }

            abort(403, 'Acceso denegado a este módulo del sistema.');
        }

        return $next($request);
    }
}
