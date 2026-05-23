<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CompraDetalle extends Model
{
    use HasFactory;

    protected $table = 'compras_detalle';
    protected $primaryKey = 'id_detalle';

    protected $fillable = [
        'id_compra',
        'id_producto',
        'cantidad'
    ];

    // Relación inversa con la compra cabecera
    public function compra()
    {
        return $this->belongsTo(Compra::class, 'id_compra', 'id_compra');
    }

    // Relación con el producto adquirido
    public function producto()
    {
        return $this->belongsTo(Producto::class, 'id_producto', 'id_producto');
    }
}
