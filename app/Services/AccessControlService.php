<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Log;

class AccessControlService
{
    /**
     * Valida si un usuario tiene permiso para VISUALIZAR o ver un componente/módulo.
     * Retorna estrictamente un booleano (Ideal para menús, botones y directivas de vista).
     */
    public function canView(User $user, string $permiso): bool
    {
        // Si el usuario no tiene rol asignado, denegar inmediatamente
        if (!$user->id_rol || !$user->rol) {
            return false;
        }

        // Superusuario: Acceso absoluto a todo
        /*if ($user->rol->nombre_rol === 'ADMINISTRADOR') {
            return true;
        }*/

        // Cargamos las relaciones en memoria si no están cargadas (Eager Loading preventivo)
        $user->loadMissing('rol.permisos');

        // Retorna si el permiso existe en la colección mapeada del rol
        return $user->rol->permisos->contains('nombre_permiso', strtolower(trim($permiso)));
    }

    /**
     * Valida si un usuario puede EJECUTAR una acción en el controlador.
     * Si no tiene permiso, aborta con un código 403 (No autorizado) o retorna falso según el flujo.
     *
     * @param User $user
     * @param string $permiso
     * @param bool $abortar Si es verdadero, detiene la ejecución del backend con un error 403.
     */
    public function canExecute(User $user, string $permiso, bool $abortar = true): bool
    {
        $tieneAcceso = $this->canView($user, $permiso);

        if (!$tieneAcceso && $abortar) {
            // Registramos la auditoría de denegación en los logs del sistema
            Log::warning("Acceso no autorizado intentado por el usuario ID: {$user->id_usuario} al permiso: {$permiso}");

            // Aborta inmediatamente la petición HTTP (Funciona para web y peticiones AJAX)
            abort(403, 'No tienes privilegios suficientes para ejecutar esta acción.');
        }

        return $tieneAcceso;
    }
}
