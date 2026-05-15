<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('precios_por_lista', function (Blueprint $table) {
            $table->foreignId('id_producto')->constrained('productos', 'id_producto');
            $table->foreignId('id_lista')->constrained('listas_precios', 'id_lista');
            $table->decimal('margen_ganancia', 5, 2);
            $table->primary(['id_producto', 'id_lista']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('precios_por_lista');
    }
};
