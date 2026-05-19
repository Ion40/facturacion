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

    public function productos(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(
            Producto::class,       // Modelo de destino
            'precios_por_lista',     // Nombre exacto de tu tabla intermedia en SQL Server
            'id_lista',            // Llave foránea de la tabla origen (listas_precios) en el pivote
            'id_producto'          // Llave foránea de la tabla destino (productos) en el pivote
        )
            ->withPivot('margen_ganancia');          // Si tu tabla intermedia tiene created_at y updated_at
    }
}
