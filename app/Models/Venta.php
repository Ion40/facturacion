<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Venta extends Model
{
    use HasFactory;

    // Nombre de la tabla en SQL Server
    protected $table = 'ventas';

    // Llave primaria personalizada
    protected $primaryKey = 'id_venta';

    // Campos habilitados para asignación masiva
    protected $fillable = [
        'no_factura',
        'cliente',
        'id_lista_aplicada',
        'id_usuario',
        'id_estado',
        'id_apertura',
        'metodo_pago',
        'total_venta',
        'fecha_venta',
    ];

    // Forzar el casteo de tipos para cálculos matemáticos precisos y manejo de fechas
    protected $casts = [
        'total_venta' => 'decimal:2',
        'fecha_venta' => 'datetime',
    ];

    public function sesionCaja(): BelongsTo
    {
        return $this->belongsTo(CajaSesion::class, 'id_apertura', 'id_apertura');
    }

    /**
     * Una venta se generó aplicando una lista de precios específica
     */
    public function listaPrecio(): BelongsTo
    {
        return $this->belongsTo(ListaPrecio::class, 'id_lista_aplicada', 'id_lista');
    }

    /**
     * Una venta pertenece al usuario/facturador que la procesó
     */
    public function usuario(): BelongsTo
    {
        // Apunta a la tabla 'usuarios' y su llave primaria 'id_usuario' según tu migración
        return $this->belongsTo(User::class, 'id_usuario', 'id_usuario');
    }

    /**
     * Una venta tiene un estado operativo (Vigente, Anulada, Pendiente, etc.)
     */
    public function estado(): BelongsTo
    {
        return $this->belongsTo(Estado::class, 'id_estado', 'id_estado');
    }

    /**
     * Una venta posee muchos artículos en su desglose de facturación
     * (Asumiendo que crearás una tabla intermedia/detalle llamada 'detalle_ventas')
     */
    public function detalles(): HasMany
    {
        return $this->hasMany(DetalleVenta::class, 'id_venta', 'id_venta');
    }

    /**
     * Relación: Una venta puede tener uno o varios desgloses de pago (Mixto/Dólares/Tarjeta).
     */
    public function pagos()
    {
        return $this->hasMany(VentaPago::class, 'id_venta', 'id_venta');
    }
}
