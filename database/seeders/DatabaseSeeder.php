<?php

namespace Database\Seeders;

use App\Models\Estado;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // 1. Crear Estados base
        // Usamos los nombres de columna de tu migración: nombre_estado y categoria
        $estadoActivo = Estado::updateOrCreate(
            ['nombre_estado' => 'ACTIVO'],
            ['categoria' => 'general']
        );

        Estado::updateOrCreate(
            ['nombre_estado' => 'INACTIVO'],
            ['categoria' => 'general']
        );

        Estado::updateOrCreate(
            ['nombre_estado' => 'FACTURADA'],
            ['categoria' => 'ventas']
        );

        Estado::updateOrCreate(
            ['nombre_estado' => 'ANULADA'],
            ['categoria' => 'ventas']
        );

        Estado::updateOrCreate(
            ['nombre_estado' => 'ACTIVA'],
            ['categoria' => 'arqueo']
        );

        Estado::updateOrCreate(
            ['nombre_estado' => 'CERRADA'],
            ['categoria' => 'arqueo']
        );

        // 2. Crear Usuario Administrador por defecto
        // Buscamos por 'login_user' para evitar duplicados en la tabla 'usuarios'
        User::updateOrCreate(
            ['login_user' => 'admin'],
            [
                'nombre' => 'Administrador del Sistema',
                'password' => Hash::make('admin123'),
                'id_estado' => $estadoActivo->id_estado, // Usamos la PK id_estado
                'require_password_change' => true,
                'remember_token' => Str::random(10),
            ]
        );

        $this->call([
            PermissionsTableSeeder::class,
        ]);

        $this->call([
            ModulesTableSeeder::class,
        ]);

        $this->command->info('✅ Estados y Usuario Admin creados con éxito.');
        $this->command->warn('🔑 Credenciales: login_user: admin / pass: admin123');

        // Opcional: Descomenta la siguiente línea si quieres generar usuarios aleatorios
        // User::factory(10)->create(['id_estado' => $estadoActivo->id_estado]);
    }
}
