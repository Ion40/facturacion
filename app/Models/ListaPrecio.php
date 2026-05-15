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
    ];

    public function estado(): BelongsTo
    {
        return $this->belongsTo(Estado::class, 'id_estado', 'id_estado');
    }
}
