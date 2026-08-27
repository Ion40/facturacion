<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const ADMIN_LOGIN = 'admin';

    private const ROLE_ADMINISTRADOR = 'ADMINISTRADOR';

    private const ROLE_VENDEDOR = 'VENDEDOR';

    /**
     * Crea o normaliza los roles base y asigna ADMINISTRADOR al usuario admin.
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

            $estadoActivo = DB::table('estados')
                ->where('nombre_estado', 'ACTIVO')
                ->where('categoria', 'general')
                ->first(['id_estado']);

            if (!$estadoActivo) {
                throw new RuntimeException(
                    "No existe el estado requerido: ACTIVO / general."
                );
            }

            $rolesBase = [
                self::ROLE_ADMINISTRADOR => 'ACCESO TOTAL AL SISTEMA, CONFIGURACIONES Y REPORTES FISCALES.',
                self::ROLE_VENDEDOR => 'ACCESO AL MÓDULO DE FACTURACIÓN, PUNTO DE VENTA (POS) Y APERTURA DE CAJAS.',
            ];

            foreach ($rolesBase as $nombreRol => $descripcion) {
                $rol = DB::table('roles')
                    ->where('nombre_rol', $nombreRol)
                    ->first(['id_rol']);

                $datosRol = [
                    'descripcion' => $descripcion,
                    'id_estado' => $estadoActivo->id_estado,
                    'updated_at' => now(),
                ];

                if ($rol) {
                    // Solo se corrigen los campos propios de la configuración base.
                    DB::table('roles')
                        ->where('id_rol', $rol->id_rol)
                        ->update($datosRol);
                } else {
                    DB::table('roles')->insert([
                        'nombre_rol' => $nombreRol,
                        ...$datosRol,
                        'created_at' => now(),
                    ]);
                }
            }

            $idRolAdministrador = DB::table('roles')
                ->where('nombre_rol', self::ROLE_ADMINISTRADOR)
                ->value('id_rol');

            if ($idRolAdministrador === null) {
                throw new RuntimeException(
                    "No fue posible obtener el id_rol de '" . self::ROLE_ADMINISTRADOR . "'."
                );
            }

            DB::table('usuarios')
                ->where('id_usuario', $usuarioAdministrador->id_usuario)
                ->update(['id_rol' => $idRolAdministrador]);
        });
    }

    /**
     * Elimina únicamente roles base que no tengan referencias.
     * No modifica usuarios ni elimina roles que puedan estar en uso.
     */
    public function down(): void
    {
        DB::transaction(function (): void {
            $roles = DB::table('roles')
                ->whereIn('nombre_rol', [self::ROLE_ADMINISTRADOR, self::ROLE_VENDEDOR])
                ->get(['id_rol']);

            foreach ($roles as $rol) {
                $tieneUsuarios = DB::table('usuarios')
                    ->where('id_rol', $rol->id_rol)
                    ->exists();

                // El modelo usa permiso_rol, pero algunas instalaciones pueden
                // no tener aún esa tabla; por eso la comprobación es opcional.
                $tienePermisos = false;
                if (DB::getSchemaBuilder()->hasTable('permiso_rol')) {
                    $tienePermisos = DB::table('permiso_rol')
                        ->where('id_rol', $rol->id_rol)
                        ->exists();
                }

                if (!$tieneUsuarios && !$tienePermisos) {
                    DB::table('roles')
                        ->where('id_rol', $rol->id_rol)
                        ->delete();
                }
            }
        });
    }
};
