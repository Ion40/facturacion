<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('categorias', function (Blueprint $table) {
            // Llave primaria personalizada e incremental
            $table->id('id_categoria');

            // Nombre de la categoría (Equivalente a nvarchar)
            $table->string('nombre_categoria');

            // Descripción opcional (nullable por si el usuario no digita nada)
            $table->string('descripcion')->nullable();

            $table->timestamps();
        });

        // Insertar automáticamente las categorías iniciales solicitadas
        DB::table('categorias')->insert([
            [
                'nombre_categoria' => 'Lácteos',
                'descripcion' => 'Productos derivados de la leche (quesos, crema, mantequilla, etc.)',
                'created_at' => now(), 'updated_at' => now()
            ],
            [
                'nombre_categoria' => 'Cárnicos cerdo',
                'descripcion' => 'Cortes, embutidos y derivados de la carne de cerdo',
                'created_at' => now(), 'updated_at' => now()
            ],
            [
                'nombre_categoria' => 'Cárnicos res',
                'descripcion' => 'Cortes de carne de res y productos derivados',
                'created_at' => now(), 'updated_at' => now()
            ],
            [
                'nombre_categoria' => 'Cárnico pollo',
                'descripcion' => 'Piezas de pollo, pechugas y subproductos avícolas',
                'created_at' => now(), 'updated_at' => now()
            ],
            [
                'nombre_categoria' => 'Varios',
                'descripcion' => 'Otros productos generales que no corresponden a las categorías principales',
                'created_at' => now(), 'updated_at' => now()
            ],
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('categorias');
    }
};
