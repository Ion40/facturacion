<?php

namespace App\Http\Controllers;

use App\Models\Configuracion;
use Illuminate\Http\Request;
use App\Services\ImageUploader;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;
use App\Events\AppConfigUpdated;
use Exception;

class ConfiguracionController extends Controller
{
    public function index()
    {
        return view('configuracion.index');
    }

    public function store(Request $request, ImageUploader $imageUploader)
    {
        try {
            $data = $request->all();
            $path = null;
            $message = '';

            $validator = Validator::make($data, [
                'url_web' => 'required',
                'nombre_cheques' => 'required',
                'telefono_oficina' => 'required',
                'telefono_celular' => 'required',
                'logo' => 'required',
                'direccion' => 'required',
                'ruc' => 'required',
                'cuentas_bancarias' => 'required',
            ], [
                'url_web.required' => 'La URL web es obligatoria',
                'nombre_cheques.required' => 'El nombre de los cheques es obligatorio',
                'telefono_oficina.required' => 'El telefono de la oficina es obligatorio',
                'telefono_celular.required' => 'El telefono celular es obligatorio',
                'logo.required' => 'El logo es obligatorio',
                'direccion.required' => 'La dirección es obligatoria',
                'ruc.required' => 'El RUC es obligatorio',
                'cuentas_bancarias.required' => 'Las cuentas bancarias son obligatorias',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'status' => 'error',
                    'data' => [],
                    'message' => $validator->errors()->first()
                ], 422)->setStatusCode(422);
            }

            DB::beginTransaction();

            if ($data['logo']) {
                $path = $imageUploader->saveBase64Image($data['logo']);
            }

            $config = Configuracion::updateOrCreate(
                ['id' => 1],
                [
                    'url_web' => $data['url_web'],
                    'nombre_cheques' => $data['nombre_cheques'],
                    'telefono_oficina' => $data['telefono_oficina'],
                    'telefono_celular' => $data['telefono_celular'],
                    'logo' => $path,
                    'direccion' => $data['direccion'],
                    'ruc' => $data['ruc'],
                    'cuentas_bancarias' => $data['cuentas_bancarias'],
                ]
            );

            DB::commit();

            event(new AppConfigUpdated());

            return response()->json([
                'status' => 'success',
                'data' => $config,
                'message' => 'Configuración guardada correctamente'
            ], 200)->setStatusCode(200);

        } catch (Exception $e) {
            DB::rollBack();
            return response()->json([
                'status' => 'error',
                'data' => [],
                'message' => $e->getMessage()
            ], 500)->setStatusCode(500);
        }
    }
}
