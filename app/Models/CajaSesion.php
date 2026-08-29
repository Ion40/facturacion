<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CajaSesion extends Model
{
    use HasFactory;

    // Nombre exacto de la tabla en tu migración
    //public mixed $id_apertura;
    protected $table = 'caja_sesiones';

    // Clave primaria personalizada
    protected $primaryKey = 'id_apertura';

    // Campos que permitimos llenar masivamente
    protected $fillable = [
        'id_usuario',
        'fecha_apertura',
        'fecha_cierre',
        'monto_apertura',
        'total_ventas_efectivo',
        'total_entradas_manuales',
        'total_salidas_manuales',
        'total_teorico_esperado',
        'total_efectivo_contado',
        'diferencia_final',
        'informativo_tarjetas',
        'informativo_transferencias',
        'observaciones_cierre',
        'id_estado'
    ];

    // Mutadores para fechas si deseas que Eloquent las maneje como instancias de Carbon
    protected $casts = [
        'fecha_apertura' => 'datetime',
        'fecha_cierre' => 'datetime',
    ];

    /**
     * RELACIÓN AGREGADA: Una sesión de caja registra múltiples ventas comerciales
     */
    public function ventas(): HasMany
    {
        return $this->hasMany(Venta::class, 'id_apertura', 'id_apertura');
    }

    /**
     * RELACIÓN AGREGADA: Una sesión de caja registra múltiples compras a proveedores
     */
    public function compras(): HasMany
    {
        return $this->hasMany(Compra::class, 'id_apertura', 'id_apertura');
    }

    /**
     * Relación: Una sesión de caja pertenece a un Usuario/Cajero
     */
    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_usuario', 'id_usuario');
    }

    /**
     * Relación: Una sesión de caja pertenece a un Estado (Activa/Cerrada)
     */
    public function estado(): BelongsTo
    {
        return $this->belongsTo(Estado::class, 'id_estado', 'id_estado');
    }

    /**
     * Relación: Una sesión de caja tiene muchos Movimientos Manuales (Ingresos/Egresos)
     */
    public function movimientos(): HasMany
    {
        return $this->hasMany(CajaMovimiento::class, 'id_apertura', 'id_apertura');
    }

    /**
     * Snapshot inmutable generado al cerrar esta apertura.
     */
    public function cierre(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(CajaCierre::class, 'id_apertura', 'id_apertura');
    }
}
