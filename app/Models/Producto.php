<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Producto extends Model
{
    use HasFactory;

    // Nombre de la tabla en SQL Server
    protected $table = 'productos';

    // Llave primaria personalizada
    protected $primaryKey = 'id_producto';

    // Campos habilitados para asignación masiva
    protected $fillable = [
        'codigo',
        'codigo_barras',
        'descripcion',
        'id_unidad',
        'costo_actual',
        'stock_actual',
        'id_estado',
        'id_categoria',
    ];

    // Forzar el casteo de tipos para cálculos matemáticos precisos
    protected $casts = [
        'costo_actual' => 'decimal:2',
        'stock_actual' => 'decimal:2',
    ];

    /**
     * Un producto pertenece a una categoría (Lácteos, Cárnicos, etc.)
     */
    public function categoria(): BelongsTo
    {
        return $this->belongsTo(Categoria::class, 'id_categoria', 'id_categoria');
    }

    /**
     * Un producto tiene una unidad de medida (Kilos, Libras, Unidades)
     */
    public function unidad(): BelongsTo
    {
        return $this->belongsTo(UnidadesMedida::class, 'id_unidad', 'id_unidad');
    }

    /**
     * Un producto tiene un estado (Activo, Inactivo)
     */
    public function estado(): BelongsTo
    {
        return $this->belongsTo(Estado::class, 'id_estado', 'id_estado');
    }

    /**
     * Relación Muchos a Muchos: Un producto puede estar en varias listas de precios
     * y obtiene su margen de ganancia desde la tabla intermedia.
     */
    public function listasPrecios(): BelongsToMany
    {
        return $this->belongsToMany(
            ListaPrecio::class,
            'precios_por_lista',
            'id_producto',
            'id_lista'
        )
            ->withPivot('margen_ganancia');
    }

    public function movimientos(): HasMany
    {
        return $this->hasMany(MovimientoInventario::class, 'id_producto', 'id_producto');
    }
}
