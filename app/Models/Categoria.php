<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Categoria extends Model
{
    use HasFactory;

    // Nombre de la tabla en SQL Server
    protected $table = 'categorias';

    // Llave primaria personalizada
    protected $primaryKey = 'id_categoria';

    // Campos habilitados para asignación masiva
    protected $fillable = [
        'nombre_categoria',
        'descripcion',
        'siglas',
        'id_estado',
    ];

    /**
     * Una categoría pertenece a un estado específico (ACTIVO/INACTIVO).
     */
    public function estado(): BelongsTo
    {
        // 1. Modelo relacionado, 2. Llave foránea en esta tabla, 3. Llave primaria en el modelo Estado
        return $this->belongsTo(Estado::class, 'id_estado', 'id_estado');
    }

    /**
     * Una categoría tiene muchos productos asociados.
     * Ejemplo: La categoría 'Lácteos' contiene Queso, Crema, etc.
     */
    public function productos(): HasMany
    {
        // 1. Modelo relacionado, 2. Llave foránea en la tabla productos, 3. Llave primaria en esta tabla
        return $this->hasMany(Producto::class, 'id_categoria', 'id_categoria');
    }
}
