<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DetalleVenta extends Model
{
    use HasFactory;

    // Nombre exacto de la tabla en tu migración
    protected $table = 'ventas_detalle';

    // Llave primaria personalizada
    protected $primaryKey = 'id_detalle';

    // Campos habilitados para asignación masiva
    protected $fillable = [
        'id_venta',
        'id_producto',
        'cantidad',
        'precio_aplicado',
    ];

    // Forzar el casteo de tipos para operaciones matemáticas y financieras exactas
    protected $casts = [
        'cantidad' => 'decimal:2',
        'precio_aplicado' => 'decimal:2',
    ];

    /**
     * El detalle pertenece a una cabecera de venta específica
     */
    public function venta(): BelongsTo
    {
        return $this->belongsTo(Venta::class, 'id_venta', 'id_venta');
    }

    /**
     * El detalle hace referencia a un producto del catálogo
     */
    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class, 'id_producto', 'id_producto');
    }

    /**
     * ATRIBUTO DINÁMICO (Accessor): Calcula el subtotal de la línea al vuelo.
     * Te permite usar $detalle->subtotal directamente en Blade o reportes.
     */
    public function getSubtotalAttribute(): float
    {
        return (float) ($this->cantidad * $this->precio_aplicado);
    }
}
