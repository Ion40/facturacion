<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Notification extends Model
{
    protected $table = 'solicitudes_autorizacion';
    protected $fillable = [
        'id_vendedor',
        'id_cliente',
        'id_producto',
        'id_usuario_autorizado',
        'tipo_notificacion',
        'mensaje_notificacion',
        'precio_actual',
        'precio_solicitado',
        'estado_id',
        'leida',
    ];
}
