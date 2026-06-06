<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Estado extends Model
{
    protected $table = 'estados';

    protected $primaryKey = 'id_estado';

    protected $fillable = [
        'nombre_estado',
        'categoria',
    ];

    /**
     * RELACIÓN AGREGADA: Un estado puede estar asignado a muchos roles.
     * Ejemplo: El estado "ACTIVO" lo tiene el rol ADMIN y VENDEDOR.
     */
    public function roles(): HasMany
    {
        // 1. Modelo relacionado, 2. Llave foránea en la tabla roles, 3. Llave primaria en esta tabla (estados)
        return $this->hasMany(Rol::class, 'id_estado', 'id_estado');
    }

    /**
     * RELACIÓN: Un estado puede estar en muchas sesiones de caja.
     */
    public function cajaSesiones(): HasMany
    {
        return $this->hasMany(CajaSesion::class, 'id_estado', 'id_estado');
    }

    /**
     * Un estado puede ser asignado a muchos usuarios.
     */
    public function usuarios(): HasMany
    {
        return $this->hasMany(User::class, 'id_estado', 'id_estado');
    }

    /**
     * Un estado puede estar asignado a muchas listas de precios.
     */
    public function listasPrecios(): HasMany
    {
        return $this->hasMany(ListaPrecio::class, 'id_estado', 'id_estado');
    }

    /**
     * NUEVA RELACIÓN: Un estado puede estar asignado a muchas categorías.
     * Ejemplo: El estado "ACTIVO" lo pueden tener las categorías "Lácteos", "Bebidas", etc.
     */
    public function categorias(): HasMany
    {
        // 1. Modelo relacionado, 2. Llave foránea en la tabla categorias, 3. Llave primaria en esta tabla
        return $this->hasMany(Categoria::class, 'id_estado', 'id_estado');
    }

    public function unidadmedida(): HasMany
    {
        // 1. Modelo relacionado, 2. Llave foránea en la tabla categorias, 3. Llave primaria en esta tabla
        return $this->hasMany(UnidadesMedida::class, 'id_estado', 'id_estado');
    }
}
