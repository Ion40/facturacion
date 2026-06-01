<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, Notifiable;

    protected $table = 'usuarios';

    protected $primaryKey = 'id_usuario';

    protected $fillable = [
        'nombre',
        'login_user',
        'password',
        'require_password_change',
        'id_estado',
        'id_rol' // <-- CAMPO AGREGADO PARA ASIGNACIÓN MASIVA
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'password' => 'hashed',
        'require_password_change' => 'boolean',
    ];

    /**
     * RELACIÓN AGREGADA: Un usuario pertenece a un Rol específico.
     */
    public function rol(): BelongsTo
    {
        // 1. Modelo relacionado, 2. Llave foránea en esta tabla, 3. Llave primaria en la tabla roles
        return $this->belongsTo(Rol::class, 'id_rol', 'id_rol');
    }

    /**
     * MÉTODO AUXILIAR: Verifica de forma rápida el rol del usuario (Útil para Middlewares o Blade)
     * Ejemplo: auth()->user()->hasRol('ADMINISTRADOR')
     */
    public function hasRol(string $nombreRol): bool
    {
        return $this->rol && $this->rol->nombre_rol === strtoupper($nombreRol);
    }

    /**
     * RELACIÓN: Un usuario puede tener muchas sesiones de caja
     */
    public function cajaSesiones(): HasMany
    {
        return $this->hasMany(CajaSesion::class, 'id_usuario', 'id_usuario');
    }

    public function estado(): BelongsTo
    {
        return $this->belongsTo(Estado::class, 'id_estado', 'id_estado');
    }

    public function getAvatarColorAttribute() {
        $colors = ['primary', 'success', 'info', 'danger', 'secondary', 'warning'];
        $index = $this->id_usuario ? ($this->id_usuario % count($colors)) : 0;
        return $colors[$index];
    }

    public function getInitialsAttribute()
    {
        $names = explode(' ', $this->nombre);
        $initials = '';

        if (count($names) >= 2) {
            $initials = strtoupper(substr($names[0], 0, 1) . substr($names[1], 0, 1));
        } else {
            $initials = strtoupper(substr($this->nombre, 0, 2));
        }

        return $initials;
    }
}
