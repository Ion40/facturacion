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
            $query = UnidadesMedida::query();

            // Filtro de búsqueda por descripción en caso de requerirse
            if ($request->filled('buscar')) {
                $buscar = $request->get('buscar');
                $query->where('descripcion', 'LIKE', "%{$buscar}%");
            }

            // Si manejas estados en tu tabla (ej: activo/inactivo), podrías filtrar aquí
            if ($request->filled('estado')) {
                $query->where('estado', $request->get('estado'));
            }

            $unidades = $query->orderBy('descripcion', 'asc')->get();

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
            $activo = Estado::where('nombre_estado', 'ACTIVO')->first();

            $unidad = UnidadesMedida::create([
                'descripcion' => strtoupper(trim($request->input('descripcion'))), // Se estandariza a mayúsculas
                //'estado' => $activo->id_estado // Asumiendo manejo de estado por defecto si aplica a tu BD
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
}
