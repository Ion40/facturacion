<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Rol extends Model
{
    use HasFactory;

    // Nombre de la tabla en la base de datos
    protected $table = 'roles';

    // Llave primaria personalizada
    protected $primaryKey = 'id_rol';

    // Campos habilitados para asignación masiva
    protected $fillable = [
        'nombre_rol',
        'descripcion',
        'id_estado'
    ];

    /**
     * RELACIÓN: Un rol pertenece a un Estado (ACTIVO/INACTIVO).
     */
    public function estado(): BelongsTo
    {
        // 1. Modelo relacionado, 2. Llave foránea en esta tabla, 3. Llave primaria en la tabla estados
        return $this->belongsTo(Estado::class, 'id_estado', 'id_estado');
    }

    /**
     * RELACIÓN: Un rol puede estar asignado a muchos usuarios.
     * Ejemplo: El rol 'VENDEDOR' lo tienen Juan, Pedro y María.
     */
    public function usuarios(): HasMany
    {
        // 1. Modelo relacionado, 2. Llave foránea en la tabla usuarios, 3. Llave primaria en esta tabla
        return $this->hasMany(User::class, 'id_rol', 'id_rol');
    }

    public function permisos(): BelongsToMany
    {
        return $this->belongsToMany(Permiso::class, 'permiso_rol', 'id_rol', 'id_permiso');
    }
}
