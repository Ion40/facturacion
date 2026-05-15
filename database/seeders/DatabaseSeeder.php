<?php

namespace Database\Seeders;

use App\Models\Area;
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
        $estadoActivo = Estado::updateOrCreate(
            ['nombre' => 'Activo']
        );

        Estado::updateOrCreate(['nombre' => 'Inactivo']);
        Estado::updateOrCreate(['nombre' => 'Suspendido']);

        // 2. Crear Áreas base
        $areaSistemas = Area::updateOrCreate(
            ['slug' => 'sistemas'],
            [
                'nombre' => 'Sistemas',
                'descripcion' => 'Departamento de tecnología y administración',
                'activo' => true
            ]
        );

        Area::updateOrCreate(['nombre' => 'Ventas', 'slug' => 'ventas']);
        Area::updateOrCreate(['nombre' => 'Finanzas', 'slug' => 'finanzas']);

        // 3. Crear Usuario Administrador por defecto
        User::updateOrCreate(
            ['email' => 'identific@example.net'], // Buscamos por email para evitar duplicados
            [
                'nombre' => 'admin',
                'password' => Hash::make('admin123'), // Recomiendo cambiar esto tras el primer inicio
                'id_estado' => $estadoActivo->id,
                'area_id' => $areaSistemas->id,
                'require_password_change' => false,
                'email_verified_at' => now(),
                'remember_token' => Str::random(10),
            ]
        );

        $this->command->info('✅ Estados, Áreas y Usuario Admin creados con éxito.');
        $this->command->warn('🔑 Credenciales: identific@example.net / admin123');

        // User::factory(10)->create();

        /*User::factory()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);*/

        /*$this->call([
            EstadosSeeder::class,
        ]);*/
    }
}
