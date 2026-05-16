<?php

namespace App\Http\Controllers;

use App\Models\ListaPrecio;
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

    public function create(Request $request)
    {
        try {

            $id_lista = $request->input('id_lista');
            $nombre_lista = $request->input('nombre_lista');
            $id_estado = $request->input('id_estado');

            $nombre_buscar = trim(mb_strtolower($nombre_lista, 'UTF-8'));

            //validar si ya existe una lista de precio igual
            $existe_lista = ListaPrecio::whereRaw('LOWER(nombre_lista) = ?', [$nombre_buscar])
                ->first();

            if ($existe_lista) {
                throw new \Exception("Ya existe una lista de precio con el mismo nombre.");
            }

            $result = DB::transaction(function () use ($id_lista, $nombre_lista, $id_estado) {
                $data = [
                    'nombre_lista' => $nombre_lista,
                    'id_estado' => $id_estado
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
}
