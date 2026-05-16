<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ListaPrecio extends Model
{
    protected $table = 'listas_precios';
    protected $primaryKey = 'id_lista';

    protected $fillable = [
        'nombre_lista',
        'id_estado',
        'id_usuario_crea'
    ];

    public function usuario(): BelongsTo
    {
        // Si la columna en tu tabla es 'id_usuario_crea' y apunta a 'id' en usuarios
        return $this->belongsTo(User::class, 'id_usuario_crea', 'id_usuario');
    }

    public function estado(): BelongsTo
    {
        return $this->belongsTo(Estado::class, 'id_estado', 'id_estado');
    }
}
