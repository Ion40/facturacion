<?php

namespace App\Services;

use App\Models\Producto;
use App\Models\Categoria;

class CodigoProductoService
{
    /**
     * Genera un código correlativo basado en las siglas de la categoría.
     * Ejemplo resultado: LAC-0001, LAC-0002
     */
    public static function generar(int $id_categoria): string
    {
        // 1. Obtener las siglas de la categoría
        $categoria = Categoria::find($id_categoria);

        if (!$categoria || empty($categoria->siglas)) {
            throw new \Exception("La categoría seleccionada no tiene siglas definidas para generar el código.");
        }

        $siglas = strtoupper(trim($categoria->siglas)); // Aseguramos mayúsculas (ej: "LAC")

        // 2. Buscar el último producto creado que pertenezca a esa misma categoría
        $ultimoProducto = Producto::where('id_categoria', $id_categoria)
            ->where('codigo', 'LIKE', "{$siglas}-%")
            ->orderBy('id_producto', 'desc')
            ->first();

        $nuevoCorrelativo = 1;

        if ($ultimoProducto) {
            // Si el último código fue "LAC-0024", extraemos el número "0024"
            $partes = explode('-', $ultimoProducto->codigo);
            if (isset($partes[1]) && is_numeric($partes[1])) {
                $nuevoCorrelativo = (int)$partes[1] + 1; // Sumamos 1 -> 25
            }
        }

        // 3. Rellenar con ceros a la izquierda (ej: 25 -> "0025")
        $numeroFormateado = str_pad($nuevoCorrelativo, 4, '0', STR_PAD_LEFT);

        // Retorna la combinación final: LAC-0025
        return "{$siglas}-{$numeroFormateado}";
    }
}
