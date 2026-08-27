<?php

namespace App\Http\Controllers;

use App\Models\Estado;
use App\Models\UnidadesMedida;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class UnidadesMedidaController extends Controller
{
    /**
     * Muestra la vista principal del catálogo de unidades de medida.
     */
    public function index()
    {
        return view('unidades_medida.index');
    }

    /**
     * Obtiene el listado completo de unidades de medida.
     * Ideal para llenar tablas (DataTables) o selectores (Dropdowns).
     */
    public function listar(Request $request): JsonResponse
    {
        try {
            // Cargamos la relación del estado de forma optimizada
            $query = UnidadesMedida::with(['estado:id_estado,nombre_estado']);

            // Filtro de búsqueda por descripción en caso de requerirse
            if ($request->filled('buscar')) {
                $buscar = $request->get('buscar');
                $query->where('descripcion', 'LIKE', "%{$buscar}%");
            }

            // Si filtras por la columna de relación id_estado
            if ($request->filled('id_estado')) {
                $query->where('id_estado', $request->get('id_estado'));
            }

            // Seleccionamos las columnas necesarias incluyendo la llave foránea
            $unidades = $query->select('id_unidad', 'descripcion', 'id_estado')
                ->orderBy('descripcion', 'asc')
                ->get();

            return $this->success($unidades);

        } catch (Exception $e) {
            return $this->error('Error al obtener las unidades de medida: ' . $e->getMessage());
        }
    }
    /**
     * Registra una nueva unidad de medida (CREAR).
     */
    public function guardarUM(Request $request): JsonResponse
    {
        // Validamos que la descripción sea obligatoria y única en la tabla unidades_medida
        $request->validate([
            'descripcion' => 'required|string|max:100|unique:unidades_medida,descripcion',
        ], [
            'descripcion.required' => 'La descripción es obligatoria.',
            'descripcion.unique'   => 'Esta unidad de medida ya se encuentra registrada.'
        ]);

        DB::beginTransaction();
        try {
            $estadoInactivo = Estado::where('nombre_estado', 'ACTIVO')
                ->where('categoria', 'general')
                ->first();

            $unidad = UnidadesMedida::create([
                'descripcion' => strtoupper(trim($request->input('descripcion'))), // Se estandariza a mayúsculas
                'id_estado' => $estadoInactivo->id_estado // Asumiendo manejo de estado por defecto si aplica a tu BD
            ]);

            DB::commit();

            return $this->success("Unidad de medida creada correctamente.");

        } catch (Exception $e) {
            DB::rollBack();
            return $this->error('Error al crear la unidad de medida: ' . $e->getMessage());
        }
    }

    /**
     * Actualiza una unidad de medida existente (EDITAR).
     */
    public function actualizarUM(Request $request): JsonResponse
    {
        $id = $request->input('id_unidad');
        // Validación ignorando el ID actual para permitir guardar sin cambiar el nombre
        $request->validate([
            'descripcion' => "required|string|max:100|unique:unidades_medida,descripcion",
        ], [
            'descripcion.required' => 'La descripción es obligatoria.',
            'descripcion.unique'   => 'Esta unidad de medida ya está asignada a otro registro.'
        ]);

        DB::beginTransaction();
        try {
            $unidad = UnidadesMedida::findOrFail($id);

            $unidad->update([
                'descripcion' => strtoupper(trim($request->input('descripcion'))),
            ]);

            DB::commit();

            return $this->success("Unidad de medida actualizada correctamente.");

        } catch (Exception $e) {
            DB::rollBack();
            return response()->json([
                'status'  => 'error',
                'message' => 'Error al actualizar la unidad de medida: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Da de baja lógica a una um (Desactiva el registro).
     */
    public function baja($id)
    {
        try {
            $um = UnidadesMedida::find($id);

            if (!$um) {
                return response()->json([ 'status' => 'error', 'message' => 'Unidad de medida no encontrada.' ], 404);
            }

            $estadoInactivo = Estado::where('nombre_estado', 'INACTIVO')
                ->where('categoria', 'general')
                ->first();
            if (!$estadoInactivo) {
                throw new \Exception("El estado 'INACTIVO' no está parametrizado en la base de datos.");
            }

            $um->id_estado = $estadoInactivo->id_estado;
            $um->save();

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
     * Da de alta lógica a una um (Activa el registro).
     */
    public function alta($id)
    {
        try {
            $um = UnidadesMedida::find($id);

            if (!$um) {
                return response()->json([ 'status' => 'error', 'message' => 'Unidad de medida no encontrada.' ], 404);
            }

            $estadoInactivo = Estado::where('nombre_estado', 'ACTIVO')
                ->where('categoria', 'general')
                ->first();
            if (!$estadoInactivo) {
                throw new \Exception("El estado 'INACTIVO' no está parametrizado en la base de datos.");
            }

            $um->id_estado = $estadoInactivo->id_estado;
            $um->save();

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
