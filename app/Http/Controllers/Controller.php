<?php

namespace App\Http\Controllers;

use App\Services\AccessControlService;
use App\Traits\ApiResponseHelper;
use Illuminate\Http\Request;

abstract class Controller extends \Illuminate\Routing\Controller
{
    use ApiResponseHelper;

    /**
     * El constructor base automatiza la verificación de accesos
     * para cualquier controlador hijo del sistema.
     */
    /*public function __construct()
    {
        // Usamos un middleware de ciclo interno para tener acceso a auth()->user() y las rutas
        $this->middleware(function (Request $request, $next) {

            $user = auth()->user();

            // 1. Si no hay usuario autenticado (ej: pantalla de login), lo dejamos pasar
            if (!$user) {
                return $next($request);
            }

            // 2. Obtenemos el nombre asignado a la ruta actual (ej: 'usuarios.crear')
            $nombrePermiso = $request->route()?->getName();

            // 3. Si la ruta no tiene nombre, se asume pública dentro del sistema y pasa
            if (!$nombrePermiso) {
                return $next($request);
            }

            // 4. Resolvemos el servicio desde el contenedor e inyectamos la validación.
            // Si el usuario no tiene el permiso, abortará con un 403 de forma automática.
            app(AccessControlService::class)->canExecute($user, $nombrePermiso, true);

            return $next($request);
        });
    }*/
}
