<?php

namespace App\Models;

use App\Events\PermisosEvent;
use Illuminate\Database\Eloquent\Model;

class PermissionsUser extends Model
{
    protected $table = 'permissions_user';

    protected $fillable = [
        'module_id',
        'user_id',
        'permission_id'
    ];

    protected $dispatchesEvents = [
      'saved' => PermisosEvent::class,
      'deleted' => PermisosEvent::class
    ];
}
