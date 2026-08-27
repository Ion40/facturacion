<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const ADMIN_LOGIN = 'admin';

    private const PARENT_MODULE = 'Usuarios';

    private const SECURITY_MODULES = ['Permisos', 'Usuarios'];

    private const PERMISSIONS = ['ver', 'crear', 'editar', 'imprimir', 'anular'];

    /**
     * Asigna al administrador los permisos de los módulos de seguridad.
     */
    public function up(): void
    {
        DB::transaction(function (): void {
            $usuarioAdministrador = DB::table('usuarios')
                ->where('login_user', self::ADMIN_LOGIN)
                ->first(['id_usuario']);

            if (!$usuarioAdministrador) {
                throw new RuntimeException(
                    "No existe el usuario administrador con login_user '" . self::ADMIN_LOGIN . "'."
                );
            }

            $moduloPadre = DB::table('modules')
                ->where('name', self::PARENT_MODULE)
                ->whereNull('parent_id')
                ->first(['id']);

            if (!$moduloPadre) {
                throw new RuntimeException(
                    "No existe el módulo padre '" . self::PARENT_MODULE . "'."
                );
            }

            $modulos = DB::table('modules')
                ->where('parent_id', $moduloPadre->id)
                ->whereIn('name', self::SECURITY_MODULES)
                ->pluck('id', 'name');

            $modulosFaltantes = array_diff(self::SECURITY_MODULES, $modulos->keys()->all());
            if (!empty($modulosFaltantes)) {
                throw new RuntimeException(
                    'No existen los módulos requeridos: ' . implode(', ', $modulosFaltantes) . '.'
                );
            }

            $permisos = DB::table('permissions')
                ->whereIn('name', self::PERMISSIONS)
                ->pluck('id', 'name');

            $permisosFaltantes = array_diff(self::PERMISSIONS, $permisos->keys()->all());
            if (!empty($permisosFaltantes)) {
                throw new RuntimeException(
                    'No existen los permisos requeridos: ' . implode(', ', $permisosFaltantes) . '.'
                );
            }

            $now = now();

            foreach (self::SECURITY_MODULES as $nombreModulo) {
                foreach (self::PERMISSIONS as $nombrePermiso) {
                    $asignacionExiste = DB::table('permissions_user')
                        ->where('user_id', $usuarioAdministrador->id_usuario)
                        ->where('module_id', $modulos[$nombreModulo])
                        ->where('permission_id', $permisos[$nombrePermiso])
                        ->exists();

                    if (!$asignacionExiste) {
                        DB::table('permissions_user')->insert([
                            'user_id' => $usuarioAdministrador->id_usuario,
                            'module_id' => $modulos[$nombreModulo],
                            'permission_id' => $permisos[$nombrePermiso],
                            'created_at' => $now,
                            'updated_at' => $now,
                        ]);
                    }
                }
            }
        });
    }

    /**
     * No elimina permisos en rollback porque no es posible distinguir las
     * asignaciones creadas por esta migración de permisos asignados manualmente.
     */
    public function down(): void
    {
        // Rollback intencionalmente seguro: se conservan las asignaciones existentes.
    }
};
