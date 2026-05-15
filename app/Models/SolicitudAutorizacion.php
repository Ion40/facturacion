<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;

class SolicitudAutorizacion extends Model
{
    protected $table = 'solicitudes_autorizacion';

    protected $fillable = [
        'tipo_solicitud',
        'id_referencia',
        'estado',
        'user_id_solicita',
        'user_id_autoriza',
        'detalles_data',
        'motivo_solicitud',
        'comentario_autorizador',
        'fecha_respuesta'
    ];

    protected $casts = [
        'detalles_data' => 'array',
        'fecha_respuesta' => 'datetime',
    ];

    /**
     * Relación con el usuario que solicita.
     */
    public function solicitante(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id_solicita');
    }

    /**
     * Relación con el usuario que autoriza.
     */
    public function autorizador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id_autoriza');
    }

    /**
     * Lógica para aprobar la solicitud.
     */
    public function aprobar($comentario = null)
    {
        return $this->update([
            'estado' => 'aprobado',
            'user_id_autoriza' => Auth::id(),
            'comentario_autorizador' => $comentario,
            'fecha_respuesta' => now(),
        ]);
    }

    /**
     * Lógica para rechazar la solicitud.
     */
    public function rechazar($comentario = null)
    {
        return $this->update([
            'estado' => 'rechazado',
            'user_id_autoriza' => Auth::id(),
            'comentario_autorizador' => $comentario,
            'fecha_respuesta' => now(),
        ]);
    }
}
