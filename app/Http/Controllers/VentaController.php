<?php

namespace App\Http\Controllers;

use App\Models\Estado;
use App\Models\ListaPrecio;
use App\Models\Producto;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class VentaController extends Controller
{
    public function index() {
        return view('venta.index');
    }

    public function obtenerListaPrecios(Request $request): JsonResponse
    {
        $buscar = $request->get('term');

        $listas = ListaPrecio::select('id_lista as id', 'nombre_lista as text')
            ->when($buscar, function ($query, $buscar) {
                return $query->where('nombre_lista', 'LIKE', '%' . $buscar . '%');
            })
            ->where('id_estado', 1) // Opcional: Solo traer listas activas si manejas estados
            ->limit(10) // Limitar resultados por rendimiento
            ->get();

        // Select2 espera estrictamente un objeto con la propiedad "results"
        return response()->json([
            'results' => $listas
        ]);
    }

    public function obtenerProductosPorLista(Request $request): JsonResponse
    {
        // Validar que se reciba el ID de la lista
        $idLista = $request->get('id_lista');
        if (!$idLista) {
            return response()->json([], 400);
        }

        $buscar = $request->get('buscar');

        $activo = Estado::where('nombre_estado', 'ACTIVO')->first();

        // Construimos la consulta sobre el modelo de Producto
        $productos = Producto::select(
            'productos.id_producto',
            'productos.codigo',
            'productos.descripcion',
            'productos.stock_actual',
            'productos.costo_actual',
            'pxl.margen_ganancia',
            // Fórmula: costo * (1 + (margen / 100)) calculada desde la DB
            DB::raw('ROUND(productos.costo_actual * (1 + (pxl.margen_ganancia / 100)), 2) as precio_venta')
        )
            // Hacemos el JOIN con tu tabla intermedia real 'precios_por_lista'
            ->join('precios_por_lista as pxl', function($join) use ($idLista) {
                $join->on('productos.id_producto', '=', 'pxl.id_producto')
                    ->where('pxl.id_lista', '=', $idLista);
            })
            // Solo productos activos (asumiendo que 1 es el ID del estado activo)
            ->where('productos.id_estado', $activo->id_estado)
            // Filtro dinámico por código o descripción [F2]
            ->when($buscar, function ($query, $buscar) {
                return $query->where(function($q) use ($buscar) {
                    $q->where('productos.descripcion', 'LIKE', "%{$buscar}%")
                        ->orWhere('productos.codigo', 'LIKE', "%{$buscar}%");
                });
            })
            ->limit(24) // Romper en bloques para máxima fluidez en la interfaz POS
            ->get();

        return response()->json($productos);
    }
}
