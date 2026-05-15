<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, Notifiable;

    protected $table = 'users';
    protected $fillable = [
        'nombre',
        'email',
        'password',
        'require_password_change',
        'id_estado',
        'area_id'
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
        'require_password_change' => 'boolean',
    ];

    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class, 'area_id');
    }

    public function estado(): BelongsTo
    {
        return $this->belongsTo(Estado::class, 'id_estado');
    }

    // funciones para usuarios y permisos
    public function tienePermiso($moduleId, $actionId)
    {

        $query = \DB::table('permission_user')
            ->where('user_id', $this->id)
            ->where('module_id', $moduleId)
            ->where('permission_id', $actionId);

        logger("Permiso concedido - Módulo: $moduleId, Acción: $actionId", [$query->count()]);

        return $query->exists();
    }

    public function getAvatarColorAttribute() {
        $colors = ['primary', 'success', 'info', 'danger', 'secondary', 'warning'];

        // Usamos el ID para determinar el índice.
        // Si el ID es nulo (usuario no guardado), devolvemos el primero por defecto.
        $index = $this->id ? ($this->id % count($colors)) : 0;

        return $colors[$index];
    }

    public function getInitialsAttribute()
    {
        $names = explode(' ', $this->nombre);
        $initials = '';

        if (count($names) >= 2) {
            // Toma la primera letra del primer nombre y del primer apellido
            $initials = strtoupper(substr($names[0], 0, 1) . substr($names[1], 0, 1));
        } else {
            // Si solo tiene un nombre, toma las dos primeras letras
            $initials = strtoupper(substr($this->nombre, 0, 2));
        }

        return $initials;
    }
}
