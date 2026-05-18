<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MovimientoInventario extends Model
{
    use HasFactory;

    // Nombre de la tabla en SQL Server
    protected $table = 'movimientos_inventario';

    // Llave primaria personalizada
    protected $primaryKey = 'id_movimiento';

    // Desactivamos timestamps si tu tabla original no los tiene definidos (solo tiene la columna 'fecha')
    public $timestamps = false;

    protected $fillable = [
        'id_producto',
        'tipo_movimiento',
        'cantidad',
        //'fecha',
        'id_usuario',
        'referencia',
        'created_at'
    ];

    protected $casts = [
        'cantidad' => 'decimal:2',
        //'fecha' => 'datetime',
        'created_at' => 'datetime',
    ];

    /**
     * El movimiento pertenece a un producto específico.
     */
    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class, 'id_producto', 'id_producto');
    }

    /**
     * El movimiento fue registrado por un usuario específico.
     */
    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_usuario', 'id_usuario');
    }
}
