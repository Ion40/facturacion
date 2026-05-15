<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class EstadosSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $estados = [
            ['nombre_estado' => 'ACTIVO', 'categoria' => 'general'],
            ['nombre_estado' => 'INACTIVO', 'categoria' => 'general']
        ];

        foreach ($estados as $estado) {
            // Verificar si el estado ya existe para esa categoría específica
            $exists = DB::table('estados')
                ->where('nombre_estado', $estado['nombre_estado'])
                ->where('categoria', $estado['categoria'])
                ->exists();

            if (!$exists) {
                DB::table('estados')->insert([
                    'nombre_estado' => $estado['nombre_estado'],
                    'categoria' => $estado['categoria'],
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                $this->command->info("Estado '{$estado['nombre_estado']}' ({$estado['categoria']}) creado.");
            } else {
                $this->command->warn("El estado '{$estado['nombre_estado']}' ya existe.");
            }
        }
    }
}
