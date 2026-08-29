<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Model;

class CajaCierreDetalle extends Model
{
    use HasFactory;

    protected $table = 'caja_cierre_detalles';
    protected $primaryKey = 'id_cierre_detalle';

    protected $fillable = [
        'id_cierre',
        'moneda',
        'tipo',
        'denominacion',
        'cantidad',
        'subtotal',
        'equivalente_nio',
    ];

    protected $casts = [
        'denominacion' => 'decimal:2',
        'cantidad' => 'integer',
        'subtotal' => 'decimal:4',
        'equivalente_nio' => 'decimal:4',
    ];

    public function cierre(): BelongsTo
    {
        return $this->belongsTo(CajaCierre::class, 'id_cierre', 'id_cierre');
    }
}
