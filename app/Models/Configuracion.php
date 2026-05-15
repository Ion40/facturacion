<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Configuracion extends Model
{
    //
    protected $table = 'configuration';
    protected $fillable = [
        'logo',
        'direccion',
        'url_web',
        'ruc',
        'cuentas_bancarias',
        'nombre_cheques',
        'telefono_oficina',
        'telefono_celular',
    ];

    protected $casts = [
        'cuentas_bancarias' => 'array',
    ];
}
