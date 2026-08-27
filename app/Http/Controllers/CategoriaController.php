<?php

namespace App\Http\Controllers;

use App\Models\Categoria;
use App\Models\Estado;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class CategoriaController extends Controller
{
    /**
     * Muestra la vista principal del catálogo de categorías.
     */
    public function index()
    {
        return view('categorias.index');
    }

    /**
     * Obtiene el listado de categorías para alimentar el DataTable via AJAX (GET).
     */
    public function listar()
    {
        try {
            // Cargamos la relación 'estado' de forma óptima empleando Eager Loading
            $categorias = Categoria::with(['estado:id_estado,nombre_estado'])
                ->select('id_categoria', 'nombre_categoria', 'descripcion', 'siglas', 'id_estado')
                ->orderBy('nombre_categoria', 'asc')
                ->get();

            return $this->success($categorias);

        } catch (\Exception $e) {
            return $this->error('Error al cargar las categorías: ' . $e->getMessage());
        }
    }

    /**
     * Registra una nueva categoría en la base de datos (POST).
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'nombre_categoria' => 'required|string|max:100|unique:categorias,nombre_categoria',
            'descripcion'      => 'nullable|string|max:255',
            'siglas'           => 'nullable|string|max:10'
        ], [
            'nombre_categoria.required' => 'El nombre de la categoría es obligatorio.',
            'nombre_categoria.unique'   => 'Esta categoría ya se encuentra registrada.'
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
            $estadoInactivo = Estado::where('nombre_estado', 'ACTIVO')
                ->where('categoria', 'general')
                ->first();

            // Forzamos el guardado en mayúsculas estandarizadas
            $categoria = Categoria::create([
                'nombre_categoria' => mb_strtoupper($request->nombre_categoria, 'UTF-8'),
                'descripcion'      => $request->descripcion ? mb_strtoupper($request->descripcion, 'UTF-8') : null,
                'siglas'           => $request->siglas ? mb_strtoupper($request->siglas, 'UTF-8') : null,
                "id_estado"        => $estadoInactivo->id_estado,
            ]);

            DB::commit();

            return response()->json([
                'status' => 'success',
                'code' => 200,
                'message' => 'Categoría guardada exitosamente.',
                'data' => $categoria
            ], 200);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'status' => 'error',
                'code' => 500,
                'message' => 'No se pudo crear la categoría: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Devuelve la información de una categoría específica (GET/POST para edición).
     */
    public function show($id)
    {
        try {
            $categoria = Categoria::find($id);

            if (!$categoria) {
                return response()->json([
                    'status' => 'error',
                    'code' => 404,
                    'message' => 'La categoría seleccionada no existe.'
                ], 404);
            }

            return response()->json([
                'status' => 'success',
                'code' => 200,
                'data' => $categoria
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'code' => 500,
                'message' => 'Error en el servidor: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Actualiza los datos de una categoría existente (PUT/PATCH).
     */
    public function update(Request $request)
    {
        $id = $request->input('id_categoria');
        $categoria = Categoria::find($id);

        if (!$categoria) {
            return response()->json([
                'status' => 'error',
                'code' => 404,
                'message' => 'La categoría que intenta editar ya no existe.'
            ], 404);
        }

        // Validación ignorando el ID actual para permitir guardar sin cambiar el nombre obligatoriamente
        $validator = Validator::make($request->all(), [
            'nombre_categoria' => 'required|string|max:100|unique:categorias,nombre_categoria,' . $id . ',id_categoria',
            'descripcion'      => 'nullable|string|max:255',
            'siglas'           => 'nullable|string|max:10'
        ], [
            'nombre_categoria.required' => 'El nombre de la categoría es obligatorio.',
            'nombre_categoria.unique'   => 'El nombre ingresado ya pertenece a otra categoría.'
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

            $categoria->update([
                'nombre_categoria' => mb_strtoupper($request->nombre_categoria, 'UTF-8'),
                'descripcion'      => $request->descripcion ? mb_strtoupper($request->descripcion, 'UTF-8') : null,
                'siglas'           => $request->siglas ? mb_strtoupper($request->siglas, 'UTF-8') : null,
            ]);

            DB::commit();

            return response()->json([
                'status' => 'success',
                'code' => 200,
                'message' => 'Categoría actualizada correctamente.'
            ], 200);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'status' => 'error',
                'code' => 500,
                'message' => 'No se pudo actualizar la categoría: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Da de baja lógica a una categoría (Desactiva el registro).
     */
    public function baja($id)
    {
        try {
            $categoria = Categoria::find($id);

            if (!$categoria) {
                return response()->json([ 'status' => 'error', 'message' => 'Categoría no encontrada.' ], 404);
            }

            $estadoInactivo = Estado::where('nombre_estado', 'INACTIVO')
                ->where('categoria', 'general')
                ->first();
            if (!$estadoInactivo) {
                throw new \Exception("El estado 'INACTIVO' no está parametrizado en la base de datos.");
            }

            $categoria->id_estado = $estadoInactivo->id_estado;
            $categoria->save();

            return response()->json([
                'status' => 'success',
                'code' => 200,
                'message' => 'La categoría ha sido dada de baja correctamente.'
            ], 200);

        } catch (\Exception $e) {
            return response()->json([ 'status' => 'error', 'message' => $e->getMessage() ], 500);
        }
    }

    /**
     * Da de alta lógica a una categoría (Activa el registro).
     */
    public function alta($id)
    {
        try {
            $categoria = Categoria::find($id);

            if (!$categoria) {
                return response()->json([ 'status' => 'error', 'message' => 'Categoría no encontrada.' ], 404);
            }

            $estadoInactivo = Estado::where('nombre_estado', 'ACTIVO')
                ->where('categoria', 'general')
                ->first();
            if (!$estadoInactivo) {
                throw new \Exception("El estado 'INACTIVO' no está parametrizado en la base de datos.");
            }

            $categoria->id_estado = $estadoInactivo->id_estado;
            $categoria->save();

            return response()->json([
                'status' => 'success',
                'code' => 200,
                'message' => 'La categoría ha sido activada correctamente.'
            ], 200);

        } catch (\Exception $e) {
            return response()->json([ 'status' => 'error', 'message' => $e->getMessage() ], 500);
        }
    }
}
