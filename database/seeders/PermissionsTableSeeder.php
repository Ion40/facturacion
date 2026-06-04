<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Permissions;

class PermissionsTableSeeder extends Seeder
{
    //php artisan db:seed --class=PermissionsTableSeeder
    public function run(): void
    {
        $permissions = ['ver', 'editar', 'crear', 'imprimir', 'anular'];

        foreach ($permissions as $permission) {
            Permissions::firstOrCreate(['name' => $permission]);
        }
    }
}
