<?php

namespace App\Http\Controllers;

use App\Models\PermissionsUser;
use Illuminate\Http\Request;
use App\Models\Modules;
use App\Models\Permissions; // Tu modelo de permisos
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class PermissionController extends Controller
{
    public function index()
    {
        return view('permissions.index');
    }

    /**
     * Devuelve los módulos, submódulos y el catálogo de permisos (AJAX GET).
     */
    public function obtenerMatrizPermisos(Request $request)
    {
        try {
            // 1. Obtener la estructura de menús (Padres con sus Hijos)
            $modulos = Modules::whereNull('parent_id')
                ->with(['children' => function($query) {
                    $query->orderBy('order_menu', 'asc');
                }])
                ->orderBy('order_menu', 'asc')
                ->get();

            // 2. Obtener el catálogo global de acciones/permisos
            $permisosDisponibles = Permissions::select('id', 'name')->get();

            // 3. (Opcional) Si envían un usuario, podrías buscar sus permisos actuales aquí
            $usuarioId = $request->input('user_id');
            $permisosAsignados = [];

            if ($usuarioId) {
                $user = User::find($usuarioId);
                if ($user) {
                    // Consultamos directamente la tabla intermedia para obtener los pares asignados
                    $permisosAsignados = DB::table('permissions_user')
                        ->where('user_id', $usuarioId)
                        ->select('module_id', 'permission_id')
                        ->get()
                        ->map(function($item) {
                            // Creamos una llave única por cada registro: "moduloID_permisoID"
                            return $item->module_id . '_' . $item->permission_id;
                        })
                        ->toArray();
                    // Esto devolverá algo como: ["2_1", "2_2", "5_1"]
                }
            }

            return response()->json([
                'status' => 'success',
                'modulos' => $modulos,
                'permisos' => $permisosDisponibles,
                'asignados' => $permisosAsignados
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Error al cargar matriz: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Guarda y sincroniza la matriz de permisos para un usuario específico (AJAX POST).
     */
    public function savePermissions(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'user_id' => 'required|exists:usuarios,id_usuario', // Cambia 'usuarios' e 'id_usuario' según tu BD real
            'permisos' => 'nullable|array',
            'permisos.*.module_id' => 'required|exists:modules,id',
            'permisos.*.permission_id' => 'required|exists:permissions,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'validation_error',
                'message' => $validator->errors()->first()
            ], 422);
        }

        try {
            DB::beginTransaction();

            $userId = $request->input('user_id');
            $permisosEnviados = $request->input('permisos', []);

            // 1. Limpieza preventiva: eliminamos los permisos actuales del usuario.
            PermissionsUser::where('user_id', $userId)->delete();

            // 2. Si el administrador marcó switches, preparamos el lote a insertar
            if (!empty($permisosEnviados)) {
                $insertData = [];
                $now = now();

                foreach ($permisosEnviados as $permiso) {
                    $insertData[] = [
                        'user_id' => $userId,
                        'module_id' => $permiso['module_id'],
                        'permission_id' => $permiso['permission_id'],
                        'created_at' => $now,
                        'updated_at' => $now
                    ];
                }

                // 3. Inserción masiva ultra rápida
                PermissionsUser::insert($insertData);
            }

            DB::commit();

            return response()->json([
                'status' => 'success',
                'message' => 'Los privilegios del colaborador se actualizaron correctamente.'
            ], 200);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'status' => 'error',
                'message' => 'No se pudieron guardar las modificaciones: ' . $e->getMessage()
            ], 500);
        }
    }
}
