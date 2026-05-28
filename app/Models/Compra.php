<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Compra extends Model
{
    use HasFactory;

    protected $table = 'compras';
    protected $primaryKey = 'id_compra';

    protected $fillable = [
        'id_usuario',
        'id_estado',
        'id_apertura',
        'metodo_pago',
        'codigo_factura',
        'proveedor_nombre',
        'total_compra'
    ];

    public function sesionCaja(): BelongsTo
    {
        return $this->belongsTo(CajaSesion::class, 'id_apertura', 'id_apertura');
    }

    // Relación con el usuario que registró la compra
    public function usuario()
    {
        return $this->belongsTo(User::class, 'id_usuario', 'id_usuario'); // Cambiar 'User' si tu modelo es 'Usuario'
    }

    // Relación con el estado de la compra
    public function estado()
    {
        return $this->belongsTo(Estado::class, 'id_estado', 'id_estado');
    }

    // Relación con los detalles de la compra
    public function detalles()
    {
        return $this->hasMany(CompraDetalle::class, 'id_compra', 'id_compra');
    }
}
