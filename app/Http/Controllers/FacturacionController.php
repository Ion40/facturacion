<?php

namespace App\Http\Controllers;

use App\Models\SolicitudAutorizacion;
use Illuminate\Http\Request;
use App\Events\SellerRequestEvent;
use Illuminate\Support\Facades\Auth;
use App\Models\Notification;
use Illuminate\Support\Facades\Log;
class FacturacionController extends Controller
{
    public function index()
    {
        return view('facturacion.index');
    }

    public function solicitarCambioPrecio(Request $request)
    {
        // Supongamos que recibimos estos datos del request o los definimos para el ejemplo
        $productoId = 143;
        $precioActual = 100;
        $precioNuevo = 150;

        $solicitud = SolicitudAutorizacion::create([
            'tipo_solicitud' => 'cambio_precio',
            'id_referencia'  => $productoId, // ID del producto afectado
            'estado'         => 'pendiente',
            'user_id_solicita' => Auth::id() ?? 1, // Usuario logueado o ID de respaldo
            'detalles_data'  => [
                'producto_id'   => $productoId,
                'precio_actual' => $precioActual,
                'precio_nuevo'  => $precioNuevo,
                'mensaje'       => "Se solicita un cambio de precio para el producto {$productoId}"
            ],
            'motivo_solicitud' => 'Ajuste de margen por promoción especial',
        ]);

        // Disparamos el evento para que Livewire refresque en tiempo real
        event(new SellerRequestEvent());

        Log::info("🔥 Solicitud #{$solicitud->id} creada y evento SellerRequestEvent enviado");

        return response()->json([
            'ok' => true,
            'solicitud_id' => $solicitud->id
        ]);
    }
}
