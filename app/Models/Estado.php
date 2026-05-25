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
     * RELACIÓN AGREGADA: Un estado puede estar en muchas sesiones de caja
     * Ejemplo: El estado "ACTIVA" (id_estado = 1) lo tendrán múltiples arqueos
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
        // CORRECCIÓN: Apuntamos explícitamente a User::class
        return $this->hasMany(User::class, 'id_estado', 'id_estado');
    }

    public function listasPrecios(): HasMany
    {
        return $this->hasMany(ListaPrecio::class, 'id_estado', 'id_estado');
    }
}
