<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Model;

class CajaCierre extends Model
{
    use HasFactory;

    protected $table = 'caja_cierres';
    protected $primaryKey = 'id_cierre';

    protected $fillable = [
        'id_apertura',
        'id_usuario_cierre',
        'fecha_cierre',
        'tasa_cambio_usd',
        'efectivo_esperado',
        'efectivo_contado',
        'diferencia',
        'ventas_efectivo',
        'ingresos_manuales',
        'egresos_efectivo',
        'ventas_tarjeta',
        'ventas_transferencia',
        'compras_tarjeta',
        'compras_bolsillo',
        'total_neto_dia',
        'observaciones',
    ];

    protected $casts = [
        'fecha_cierre' => 'datetime',
        'tasa_cambio_usd' => 'decimal:4',
        'efectivo_esperado' => 'decimal:2',
        'efectivo_contado' => 'decimal:2',
        'diferencia' => 'decimal:2',
    ];

    public function apertura(): BelongsTo
    {
        return $this->belongsTo(CajaSesion::class, 'id_apertura', 'id_apertura');
    }

    public function usuarioCierre(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_usuario_cierre', 'id_usuario');
    }

    public function detalles(): HasMany
    {
        return $this->hasMany(CajaCierreDetalle::class, 'id_cierre', 'id_cierre');
    }
}
