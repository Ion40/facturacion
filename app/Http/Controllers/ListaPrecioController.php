<?php

namespace App\Http\Controllers;

use App\Models\Estado;
use App\Models\ListaPrecio;
use App\Models\Producto;
use Illuminate\Container\Attributes\Auth;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ListaPrecioController extends Controller
{
    public function index()
    {
        return view('listas_precio.index');
    }

    public function asignarProductos($idListaPrecio)
    {
        $data = ListaPrecio::with(['usuario', 'estado'])->find($idListaPrecio);
        return view('listas_precio.asignar_lista_precio', compact('data'));
    }

    public function create(Request $request)
    {
        try {
            $id_lista = $request->input('id_lista');
            $nombre_lista = $request->input('nombre_lista');
            $id_estado = $request->input('id_estado');

            $estadoInactivo = Estado::where('nombre_estado', 'ACTIVO')
                ->where('categoria', 'general')
                ->first();

            $nombre_buscar = trim(mb_strtolower($nombre_lista, 'UTF-8'));

            // Validar si ya existe una lista de precio igual (excluyendo la actual si es una edición)
            $existe_lista = ListaPrecio::whereRaw('LOWER(nombre_lista) = ?', [$nombre_buscar])
                ->when($id_lista, function ($query, $id_lista) {
                    return $query->where('id_lista', '!=', $id_lista);
                })
                ->first();

            if ($existe_lista) {
                throw new \Exception("Ya existe una lista de precio con el mismo nombre.");
            }

            $result = DB::transaction(function () use ($id_lista, $nombre_lista, $estadoInactivo) {
                $data = [
                    'nombre_lista' => $nombre_lista,
                    'id_estado'    => $estadoInactivo->id_estado
                ];

                if ($id_lista) {
                    $data['updated_at'] = now();
                    ListaPrecio::where('id_lista', $id_lista)->update($data);
                    $message = 'Lista actualizada correctamente.';
                } else {
                    $data['created_at'] = now();
                    $data['id_usuario_crea'] = \Illuminate\Support\Facades\Auth::id();
                    ListaPrecio::insert($data);
                    $message = 'Lista agregada correctamente.';
                }

                return ['message' => $message];
            });

            return $this->success($result);

        } catch (\Exception $e) {
            Log::error("Error procesando lista de precio: " . $e->getMessage());
            return $this->error("Error procesando lista de precio: " . $e->getMessage());
        }
    }

    public function obtenerListasPrecios(Request $request){
        //obtener listas de precios
        try {
            if ($request->has('id_lista') && !empty($request->input('id_lista'))) {
                $search = $request->input('id_lista');
                $data = ListaPrecio::where('id_lista', $search)
                    ->get();
            } else {
                $data = ListaPrecio::with(['usuario', 'estado'])->get();
            }

            if ($data->isNotEmpty()) {
                return $this->success($data);
            } else {
                return $this->success([]);
            }
        } catch (\Exception $e) {
            Log::error("Error procesando listas precios " . $e->getMessage());
            return $this->error("Error al obtener datos de listas de precios " . $e->getMessage());
        }
    }

    /**
     * NUEVO: Obtiene los productos asignados a la lista y los disponibles en el catálogo global
     */
    public function obtenerDetalleLista(Request $request)
    {
        $id_lista = $request->input('id_lista');

        if (empty($id_lista)) {
            return $this->error("Falta el parámetro requerido: id_lista.", 400);
        }

        try {
            // 1. Obtener los productos que ya pertenecen a esta lista con su margen (tabla pivote)
            $lista = ListaPrecio::with(['productos' => function($query) {
                $query->select('productos.id_producto', 'codigo', 'codigo_barras', 'descripcion', 'costo_actual');
            }])->find($id_lista);

            if (!$lista) {
                return $this->error('La lista de precios solicitada no existe.', 404);
            }

            // Formatear los productos asignados de forma limpia para la UI
            $asignados = $lista->productos->map(function($prod) {
                return [
                    'id_producto'     => $prod->id_producto,
                    'codigo'          => $prod->codigo,
                    'codigo_barras'   => $prod->codigo_barras,
                    'descripcion'     => $prod->descripcion,
                    'costo_actual'    => (float) $prod->costo_actual,
                    'margen_ganancia' => (float) $prod->pivot->margen_ganancia
                ];
            });

            // 2. Catálogo excluyente: Obtener productos activos que NO estén en esta lista todavía
            $idAsignados = $lista->productos->pluck('id_producto')->toArray();

            $activo = Estado::where('nombre_estado', 'ACTIVO')
                ->where('categoria', 'general')
                ->first();

            $disponibles = Producto::select('id_producto', 'codigo', 'codigo_barras', 'descripcion', 'costo_actual')
                ->whereNotIn('id_producto', $idAsignados)
                ->where('id_estado', $activo->id_estado)
                ->get();

            return $this->success([
                'asignados'   => $asignados,
                'disponibles' => $disponibles
            ]);

        } catch (\Exception $e) {
            Log::error("Error al obtener detalle de lista de precios: " . $e->getMessage());
            return $this->error("Error al obtener la composición de la lista: " . $e->getMessage());
        }
    }

    /**
     * NUEVO: Sincroniza de manera masiva los márgenes de ganancia en la tabla intermedia (PreciosPorLista)
     */
    public function guardarMargenes(Request $request)
    {
        $request->validate([
            'id_lista'                => 'required|integer|exists:listas_precios,id_lista',
            'articulos'               => 'required|array',
            'articulos.*.id_producto' => 'required|integer|exists:productos,id_producto',
            'articulos.*.margen'      => 'required|numeric|min:0|lt:100',
        ], [
            'articulos.*.margen.lt' => 'El margen debe ser menor al 100% para poder calcular el precio de venta.',
        ]);

        $id_lista = $request->input('id_lista');
        $articulos = $request->input('articulos', []); // Array de objetos [{id_producto: X, margen: Y}]

        if (empty($id_lista)) {
            return $this->error("Falta el parámetro requerido: id_lista.", 400);
        }

        try {
            $lista = ListaPrecio::find($id_lista);
            if (!$lista) {
                return $this->error('La lista de precios solicitada no existe.', 404);
            }

            $result = DB::transaction(function () use ($lista, $articulos) {
                // Estructurar la información para el método sync() de Eloquent
                $syncData = [];
                foreach ($articulos as $art) {
                    $syncData[$art['id_producto']] = [
                        'margen_ganancia' => (float) $art['margen']
                    ];
                }

                // sync() se encarga de:
                // 1. Eliminar de 'PreciosPorLista' los que ya no vengan en el array.
                // 2. Insertar los nuevos registros vinculados.
                // 3. Actualizar el campo 'margen_ganancia' si el producto ya existía.
                $lista->productos()->sync($syncData);

                return ['message' => 'Tarifas y márgenes de ganancia actualizados correctamente.'];
            });

            return $this->success($result);

        } catch (\Exception $e) {
            Log::error("Error al guardar márgenes de la lista de precios: " . $e->getMessage());
            return $this->error("Error al procesar la actualización de precios: " . $e->getMessage());
        }
    }

    /**
     * Da de baja lógica a una lista de precio (Desactiva el registro).
     */
    public function baja($id)
    {
        try {
            // Buscar la lista de precios por su llave primaria
            $listaPrecio = ListaPrecio::find($id);

            if (!$listaPrecio) {
                return response()->json([ 'status' => 'error', 'message' => 'Lista de precios no encontrada.' ], 404);
            }

            // Verificar si tiene productos vinculados en la tabla intermedia
            if ($listaPrecio->productos()->exists()) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'No se puede dar de baja la lista porque tiene productos asignados actualmente.'
                ], 400); // Código 400 Bad Request por fallo en regla de negocio
            }

            // Buscar el estado INACTIVO
            $estadoInactivo = Estado::where('nombre_estado', 'INACTIVO')
                ->where('categoria', 'general')
                ->first();
            if (!$estadoInactivo) {
                throw new \Exception("El estado 'INACTIVO' no está parametrizado en la base de datos.");
            }

            // Aplicar el cambio de estado
            $listaPrecio->id_estado = $estadoInactivo->id_estado;
            $listaPrecio->save();

            return response()->json([
                'status' => 'success',
                'code' => 200,
                'message' => 'La lista de precios ha sido dada de baja correctamente.'
            ], 200);

        } catch (\Exception $e) {
            return response()->json([ 'status' => 'error', 'message' => $e->getMessage() ], 500);
        }
    }

    /**
     * Da de alta lógica a una lista de precio (Activa el registro).
     */
    public function alta($id)
    {
        try {
            $lp = ListaPrecio::find($id);

            if (!$lp) {
                return response()->json([ 'status' => 'error', 'message' => 'Lista de precio no encontrada.' ], 404);
            }

            $estadoInactivo = Estado::where('nombre_estado', 'ACTIVO')
                ->where('categoria', 'general')
                ->first();
            if (!$estadoInactivo) {
                throw new \Exception("El estado 'INACTIVO' no está parametrizado en la base de datos.");
            }

            $lp->id_estado = $estadoInactivo->id_estado;
            $lp->save();

            return response()->json([
                'status' => 'success',
                'code' => 200,
                'message' => 'La lista de precio ha sido activada correctamente.'
            ], 200);

        } catch (\Exception $e) {
            return response()->json([ 'status' => 'error', 'message' => $e->getMessage() ], 500);
        }
    }
}
