<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;


class ViewUsuario extends Authenticatable
{
    protected $table = 'view_usuarios';

    public $timestamps = false;

    protected $primaryKey = 'idusuario'; // AJUSTA si tu vista usa otro campo
    public $incrementing = false; // normal en vistas

    protected $guarded = [];

    public function getAuthIdentifierName()
    {
        return 'username';
    }

    public function getAuthPassword()
    {
        return $this->password;
    }
}
