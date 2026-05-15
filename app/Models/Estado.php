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
     * Un estado puede ser asignado a muchos usuarios.
     * Ejemplo: El estado "Activo" lo tienen muchos usuarios.
     */
    public function usuarios(): HasMany
    {
        return $this->hasMany(User::class, 'id_estado');
    }

    public function listasPrecios(): HasMany
    {
        return $this->hasMany(ListaPrecio::class, 'id_estado');
    }
}
