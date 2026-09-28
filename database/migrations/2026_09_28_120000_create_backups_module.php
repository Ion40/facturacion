<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const PARENT_MODULE = 'Seguridad';
    private const CHILD_MODULE = 'Backups';
    private const PERMISSIONS = ['ver', 'editar', 'crear', 'imprimir', 'anular'];

    public function up(): void
    {
        DB::transaction(function (): void {
            $now = now();

            $parentId = DB::table('modules')
                ->where('name', self::PARENT_MODULE)
                ->whereNull('parent_id')
                ->value('id');

            if (!$parentId) {
                $parentId = DB::table('modules')->insertGetId([
                    'name' => self::PARENT_MODULE,
                    'description' => 'Funciones de seguridad y mantenimiento del sistema.',
                    'icon_class' => 'ri-shield-check-line',
                    'show_menu' => true,
                    'order_menu' => 6,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            $childId = DB::table('modules')
                ->where('name', self::CHILD_MODULE)
                ->where('parent_id', $parentId)
                ->value('id');

            if (!$childId) {
                $childId = DB::table('modules')->insertGetId([
                    'name' => self::CHILD_MODULE,
                    'description' => 'Generación, descarga y restauración controlada de respaldos de la base de datos.',
                    'parent_id' => $parentId,
                    'icon_class' => 'ri-database-2-line',
                    'url_path' => 'backups.index',
                    'show_menu' => true,
                    'order_menu' => 1,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            foreach (self::PERMISSIONS as $permissionName) {
                DB::table('permissions')->updateOrInsert(
                    ['name' => $permissionName],
                    ['updated_at' => $now, 'created_at' => $now]
                );
            }

            $adminId = DB::table('usuarios')
                ->where('login_user', 'admin')
                ->value('id_usuario');
            $permissionIds = DB::table('permissions')
                ->whereIn('name', self::PERMISSIONS)
                ->pluck('id');

            if ($adminId && $childId) {
                foreach ($permissionIds as $permissionId) {
                    DB::table('permissions_user')->updateOrInsert(
                        [
                            'user_id' => $adminId,
                            'module_id' => $childId,
                            'permission_id' => $permissionId,
                        ],
                        ['updated_at' => $now, 'created_at' => $now]
                    );
                }
            }
        });
    }

    public function down(): void
    {
        DB::transaction(function (): void {
            $child = DB::table('modules')
                ->where('name', self::CHILD_MODULE)
                ->whereIn('parent_id', function ($query) {
                    $query->select('id')
                        ->from('modules')
                        ->where('name', self::PARENT_MODULE)
                        ->whereNull('parent_id');
                })
                ->first(['id', 'parent_id']);

            if (!$child) {
                return;
            }

            DB::table('permissions_user')->where('module_id', $child->id)->delete();
            DB::table('modules')->where('id', $child->id)->delete();

            $parentHasChildren = DB::table('modules')
                ->where('parent_id', $child->parent_id)
                ->exists();

            if (!$parentHasChildren) {
                DB::table('modules')->where('id', $child->parent_id)->delete();
            }
        });
    }
};
