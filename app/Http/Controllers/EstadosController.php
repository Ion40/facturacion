<?php

namespace App\Http\Controllers;

use App\Models\Estado;
use Illuminate\Http\Request;
use PHPUnit\Exception;

class EstadosController extends Controller
{
    public function obtenerEstados(Request $request)
    {
        try {
            $categoria = $request->input('categoria');

            if ($categoria) {
                $estados = Estado::where('categoria', $categoria)->get();
            } else {
                $estados = Estado::all();
            }

            // Select2 requiere estrictamente los atributos 'id' y 'text'
            $estadosFormateados = $estados->map(function ($estado) {
                return [
                    'id'   => $estado->id_estado, // Tu llave primaria
                    'text' => $estado->nombre_estado,     // El campo que quieres mostrar (ej: 'Activo')
                ];
            });

            // Retornamos el éxito usando tu trait ApiResponseHelper
            return $this->success($estadosFormateados);

        } catch (Exception $e) {
            return $this->error("Error al obtener los estados: " . $e->getMessage());
        }
    }
}
