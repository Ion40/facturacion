<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Rol;
use App\Models\Estado;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class UsersController extends Controller
{
    /**
     * Muestra la vista del perfil del usuario autenticado.
     */
    public function userProfile()
    {
        return view('users.user-profile');
    }

    /**
     * Muestra la vista principal del catálogo/administración de usuarios.
     */
    public function index()
    {
        // Cargamos los roles y estados activos para alimentar los select del formulario modal
        $roles = Rol::whereHas('estado', function($q) {
            $q->where('nombre_estado', 'ACTIVO')
                ->where('categoria', 'general');
        })->get();

        $estados = Estado::whereIn('nombre_estado', ['ACTIVO', 'INACTIVO'])
            ->where('categoria', 'general')
            ->get();

        return view('users.index', compact('roles', 'estados'));
    }

    /**
     * Obtiene el listado de usuarios cargando sus relaciones (AJAX GET).
     */
    public function listar()
    {
        try {
            // Eager loading para evitar consultas N+1 en el DataTable
            $usuarios = User::with(['rol', 'estado'])
                ->orderBy('nombre', 'asc')
                ->get();

            return $this->success( $usuarios);

        } catch (\Exception $e) {
            return $this->error('Error al cargar el listado de usuarios: ' . $e->getMessage());
        }
    }

    /**
     * Obtiene el listado de roles con su estado y cantidad de usuarios asignados (AJAX GET).
     */
    public function listarRoles()
    {
        try {
            $roles = Rol::with(['estado:id_estado,nombre_estado'])
                ->select('id_rol', 'nombre_rol', 'descripcion', 'id_estado')
                ->withCount('usuarios')
                ->orderBy('nombre_rol', 'asc')
                ->get();

            return $this->success($roles);
        } catch (\Exception $e) {
            return $this->error('Error al cargar el listado de roles: ' . $e->getMessage());
        }
    }

    /**
     * Registra un nuevo usuario en el sistema (POST).
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'nombre'     => 'required|string|max:255',
            'login_user' => 'required|string|max:50|unique:usuarios,login_user',
            'password'   => 'required|string|min:6',
            'id_rol'     => 'required|exists:roles,id_rol'
        ], [
            'login_user.unique'   => 'El nombre de usuario (login) ya se encuentra registrado.',
            'password.min'        => 'La contraseña debe tener al menos 6 caracteres.',
            'id_rol.required'     => 'Debe asignar un rol al usuario.'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'validation_error',
                'code' => 422,
                'message' => $validator->errors()->first()
            ], 422);
        }

        try {
            DB::beginTransaction();

            // Buscamos el ID del estado 'ACTIVO' por defecto
            $estadoActivo = Estado::where('nombre_estado', 'ACTIVO')
                ->where('categoria', 'general')
                ->first();
            $idEstado = $estadoActivo ? $estadoActivo->id_estado : $request->id_estado;

            $usuario = User::create([
                'nombre'                  => mb_strtoupper($request->nombre, 'UTF-8'),
                'login_user'              => trim($request->login_user),
                'password'                => $request->password, // El mutador/cast 'hashed' lo encripta automáticamente
                'id_rol'                  => $request->id_rol,
                'id_estado'               => $idEstado,
                'require_password_change' => $request->has('require_password_change') ? true : false
            ]);

            DB::commit();

            return response()->json([
                'status'  => 'success',
                'code'    => 200,
                'message' => 'Usuario creado exitosamente.',
                'data'    => $usuario
            ], 200);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'status'  => 'error',
                'code'    => 500,
                'message' => 'No se pudo registrar al usuario: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Registra un nuevo rol activo para poder asignarlo a los usuarios (POST).
     */
    public function storeRole(Request $request)
    {
        $request->merge([
            'nombre_rol' => mb_strtoupper(trim((string) $request->input('nombre_rol')), 'UTF-8'),
            'descripcion' => $request->filled('descripcion')
                ? mb_strtoupper(trim((string) $request->input('descripcion')), 'UTF-8')
                : null,
        ]);

        $validator = Validator::make($request->all(), [
            'nombre_rol' => 'required|string|max:50|unique:roles,nombre_rol',
            'descripcion' => 'nullable|string|max:150',
        ], [
            'nombre_rol.required' => 'El nombre del rol es obligatorio.',
            'nombre_rol.unique' => 'Este rol ya se encuentra registrado.',
            'nombre_rol.max' => 'El nombre del rol no puede superar los 50 caracteres.',
            'descripcion.max' => 'La descripción no puede superar los 150 caracteres.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'validation_error',
                'code' => 422,
                'message' => $validator->errors()->first()
            ], 422);
        }

        try {
            $estadoActivo = Estado::where('nombre_estado', 'ACTIVO')
                ->where('categoria', 'general')
                ->first();

            if (!$estadoActivo) {
                throw new \Exception("El estado 'ACTIVO' no está parametrizado en la base de datos.");
            }

            $rol = Rol::create([
                'nombre_rol' => $request->nombre_rol,
                'descripcion' => $request->descripcion,
                'id_estado' => $estadoActivo->id_estado,
            ]);

            return response()->json([
                'status' => 'success',
                'code' => 200,
                'message' => 'Rol creado exitosamente.',
                'data' => $rol,
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'code' => 500,
                'message' => 'No se pudo crear el rol: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Actualiza el nombre y la descripción de un rol existente (PUT).
     */
    public function updateRole(Request $request)
    {
        $id = $request->input('id_rol');
        $rol = Rol::find($id);

        if (!$rol) {
            return response()->json([
                'status' => 'error',
                'code' => 404,
                'message' => 'El rol que intenta editar no existe.'
            ], 404);
        }

        $request->merge([
            'nombre_rol' => mb_strtoupper(trim((string) $request->input('nombre_rol')), 'UTF-8'),
            'descripcion' => $request->filled('descripcion')
                ? mb_strtoupper(trim((string) $request->input('descripcion')), 'UTF-8')
                : null,
        ]);

        $validator = Validator::make($request->all(), [
            'nombre_rol' => 'required|string|max:50|unique:roles,nombre_rol,' . $id . ',id_rol',
            'descripcion' => 'nullable|string|max:150',
        ], [
            'nombre_rol.required' => 'El nombre del rol es obligatorio.',
            'nombre_rol.unique' => 'Este nombre ya pertenece a otro rol.',
            'nombre_rol.max' => 'El nombre del rol no puede superar los 50 caracteres.',
            'descripcion.max' => 'La descripción no puede superar los 150 caracteres.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'validation_error',
                'code' => 422,
                'message' => $validator->errors()->first()
            ], 422);
        }

        try {
            $rol->update([
                'nombre_rol' => $request->nombre_rol,
                'descripcion' => $request->descripcion,
            ]);

            return response()->json([
                'status' => 'success',
                'code' => 200,
                'message' => 'Rol actualizado correctamente.',
                'data' => $rol->fresh(),
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'code' => 500,
                'message' => 'No se pudo actualizar el rol: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Devuelve la información de un usuario específico para edición (GET).
     */
    public function show($id)
    {
        try {
            // Buscamos incluyendo la relación del rol y estado
            $usuario = User::with(['rol', 'estado'])->find($id);

            if (!$usuario) {
                return response()->json([
                    'status'  => 'error',
                    'code'    => 404,
                    'message' => 'El usuario seleccionado no existe.'
                ], 404);
            }

            return response()->json([
                'status' => 'success',
                'code'   => 200,
                'data'   => $usuario
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'status'  => 'error',
                'code'    => 500,
                'message' => 'Error en el servidor: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Actualiza los datos del usuario (PUT).
     */
    public function update(Request $request)
    {
        $id = $request->input('id_usuario');

        if (!$id || !is_numeric($id)) {
            return response()->json([
                'status' => 'validation_error',
                'code' => 422,
                'message' => 'Debe indicar un usuario válido para actualizar.'
            ], 422);
        }

        $usuario = User::find($id);

        if (!$usuario) {
            return response()->json([
                'status'  => 'error',
                'code'    => 404,
                'message' => 'El usuario que intenta editar no existe.'
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'nombre'     => 'required|string|max:255',
            'login_user' => 'required|string|max:50|unique:usuarios,login_user,' . $id . ',id_usuario',
            'id_rol'     => 'required|exists:roles,id_rol',
            'password'   => 'nullable|string|min:6' // Opcional al editar
        ], [
            'login_user.unique' => 'El nombre de usuario ya pertenece a otra cuenta.',
            'password.min'      => 'La nueva contraseña debe tener al menos 6 caracteres.'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => 'validation_error',
                'code'    => 422,
                'message' => $validator->errors()->first()
            ], 422);
        }

        try {
            DB::beginTransaction();

            $dataUpdate = [
                'nombre'                  => mb_strtoupper($request->nombre, 'UTF-8'),
                'login_user'              => trim($request->login_user),
                'id_rol'                  => $request->id_rol,
                'require_password_change' => $request->require_password_change
            ];

            // Si el administrador asignó una nueva contraseña desde el panel, la actualizamos
            if ($request->filled('password')) {
                $dataUpdate['password'] = $request->password;
            }

            // Si se envía el estado de forma explícita desde el formulario
            if ($request->filled('id_estado')) {
                $dataUpdate['id_estado'] = $request->id_estado;
            }

            $usuario->update($dataUpdate);

            DB::commit();

            return response()->json([
                'status'  => 'success',
                'code'    => 200,
                'message' => 'Usuario actualizado correctamente.'
            ], 200);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'status'  => 'error',
                'code'    => 500,
                'message' => 'No se pudo actualizar el usuario: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Da de baja lógica a un usuario cambiándolo al estado 'INACTIVO'.
     */
    public function baja($id)
    {
        try {
            $usuario = User::find($id);

            if (!$usuario) {
                return response()->json(['status' => 'error', 'message' => 'Usuario no encontrado.'], 404);
            }

            $estadoInactivo = Estado::where('nombre_estado', 'INACTIVO')
                ->where('categoria', 'general')
                ->first();
            if (!$estadoInactivo) {
                throw new \Exception("El estado 'INACTIVO' no está parametrizado en la base de datos.");
            }

            $usuario->id_estado = $estadoInactivo->id_estado;
            $usuario->save();

            return response()->json([
                'status'  => 'success',
                'code'    => 200,
                'message' => 'El usuario ha sido deshabilitado correctamente.'
            ], 200);

        } catch (\Exception $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Da de alta lógica a un usuario regresándolo al estado 'ACTIVO'.
     */
    public function alta($id)
    {
        try {
            $usuario = User::find($id);

            if (!$usuario) {
                return response()->json(['status' => 'error', 'message' => 'Usuario no encontrado.'], 404);
            }

            $estadoActivo = Estado::where('nombre_estado', 'ACTIVO')
                ->where('categoria', 'general')
                ->first();
            if (!$estadoActivo) {
                throw new \Exception("El estado 'ACTIVO' no está parametrizado en la base de datos.");
            }

            $usuario->id_estado = $estadoActivo->id_estado;
            $usuario->save();

            return response()->json([
                'status'  => 'success',
                'code'    => 200,
                'message' => 'El usuario ha sido activado y habilitado en el sistema.'
            ], 200);

        } catch (\Exception $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Da de baja lógica a un rol cambiándolo al estado 'INACTIVO'.
     */
    public function bajaRole($id)
    {
        try {
            $rol = Rol::find($id);

            if (!$rol) {
                return response()->json(['status' => 'error', 'message' => 'Rol no encontrado.'], 404);
            }

            // Un rol en uso no puede darse de baja. La relación se valida en el
            // servidor para que la regla también aplique a solicitudes directas
            // o cuando la información de la tabla esté desactualizada.
            $cantidadUsuariosAsignados = $rol->usuarios()->count();
            if ($cantidadUsuariosAsignados > 0) {
                $textoUsuarios = $cantidadUsuariosAsignados === 1 ? 'usuario asignado' : 'usuarios asignados';

                return response()->json([
                    'status' => 'error',
                    'code' => 409,
                    'message' => "No se puede dar de baja el rol \"{$rol->nombre_rol}\" porque tiene {$cantidadUsuariosAsignados} {$textoUsuarios}. Reasigne los usuarios a otro rol e inténtelo de nuevo."
                ], 409);
            }

            $estadoInactivo = Estado::where('nombre_estado', 'INACTIVO')
                ->where('categoria', 'general')
                ->first();

            if (!$estadoInactivo) {
                throw new \Exception("El estado 'INACTIVO' no está parametrizado en la base de datos.");
            }

            $rol->id_estado = $estadoInactivo->id_estado;
            $rol->save();

            return response()->json([
                'status' => 'success',
                'code' => 200,
                'message' => 'El rol ha sido dado de baja correctamente.'
            ], 200);
        } catch (\Exception $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Da de alta lógica a un rol cambiándolo al estado 'ACTIVO'.
     */
    public function altaRole($id)
    {
        try {
            $rol = Rol::find($id);

            if (!$rol) {
                return response()->json(['status' => 'error', 'message' => 'Rol no encontrado.'], 404);
            }

            $estadoActivo = Estado::where('nombre_estado', 'ACTIVO')
                ->where('categoria', 'general')
                ->first();

            if (!$estadoActivo) {
                throw new \Exception("El estado 'ACTIVO' no está parametrizado en la base de datos.");
            }

            $rol->id_estado = $estadoActivo->id_estado;
            $rol->save();

            return response()->json([
                'status' => 'success',
                'code' => 200,
                'message' => 'El rol ha sido activado correctamente.'
            ], 200);
        } catch (\Exception $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Obtiene los usuarios formateados para Select2 con buscador dinámico (AJAX GET).
     */
    public function obtenerUsuariosSelect2(Request $request)
    {
        try {
            $search = $request->input('q'); // Captura lo que el usuario escribe

            $usuarios = User::whereHas('estado', function($q) {
                $q->where('nombre_estado', 'ACTIVO')
                    ->where('categoria', 'general'); // Solo usuarios activos generales
            })
                ->when($search, function($query, $search) {
                    // Filtra por nombre o por login_user
                    $query->where(function($q) use ($search) {
                        $q->where('nombre', 'LIKE', "%{$search}%")
                            ->orWhere('login_user', 'LIKE', "%{$search}%");
                    });
                })
                ->select('id_usuario as id', 'nombre as text') // Formato obligatorio de Select2
                ->orderBy('nombre', 'asc')
                ->limit(10) // Limita resultados para mejorar el rendimiento
                ->get();

            return $this->success($usuarios);

        } catch (\Exception $e) {
            return $this->error($e->getMessage());
        }
    }
}
