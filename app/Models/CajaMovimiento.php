<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CajaMovimiento extends Model
{
    use HasFactory;

    // Nombre exacto de la tabla en tu migración
    protected $table = 'caja_movimientos';

    // Clave primaria personalizada
    protected $primaryKey = 'id_caja_movimiento';

    // Campos que permitimos llenar masivamente
    protected $fillable = [
        'id_apertura',
        'tipo',
        'monto',
        'concepto'
    ];

    /**
     * Relación: El movimiento manual pertenece a una Sesión de Caja específica
     */
    public function sesionCaja(): BelongsTo
    {
        return $this->belongsTo(CajaSesion::class, 'id_apertura', 'id_apertura');
    }
}
