<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VentaPago extends Model
{
    use HasFactory;

    // Definimos explícitamente la tabla
    protected $table = 'venta_pagos';

    // Habilitamos la asignación masiva para los datos del payload de tu JS
    protected $fillable = [
        'id_venta',
        'tipo_pago',
        'monto_original',
        'tasa_cambio',
        'equivalente_nio'
    ];

    /**
     * Relación inversa: Un pago detallado pertenece a una Venta principal.
     */
    public function venta(): BelongsTo
    {
        // Ajusta 'venta_id' si el campo en tu base de datos se llama distinto
        return $this->belongsTo(Venta::class, 'id_venta', 'id_venta');
    }
}
