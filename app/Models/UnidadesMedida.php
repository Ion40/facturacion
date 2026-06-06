<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class UnidadesMedida extends Model
{
    use HasFactory;

    // Nombre de la tabla en SQL Server (respetando snake_case habitual de Laravel)
    protected $table = 'unidades_medida';

    // Llave primaria personalizada
    protected $primaryKey = 'id_unidad';

    // Campos habilitados para asignación masiva
    protected $fillable = [
        'descripcion',
        'id_estado',
    ];

    /**
     * Una unidad de medida puede pertenecer a muchos productos.
     * Ejemplo: La unidad 'Libras' aplica para Pollo, Cerdo, Queso, etc.
     */
    public function productos(): HasMany
    {
        // 1. Modelo relacionado, 2. Llave foránea en la tabla productos, 3. Llave primaria en esta tabla
        return $this->hasMany(Producto::class, 'id_unidad', 'id_unidad');
    }

    public function estado(): BelongsTo
    {
        // 1. Modelo relacionado, 2. Llave foránea en esta tabla, 3. Llave primaria en el modelo Estado
        return $this->belongsTo(Estado::class, 'id_estado', 'id_estado');
    }
}
