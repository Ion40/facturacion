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
        Schema::create('productos', function (Blueprint $table) {
            $table->id('id_producto');
            $table->string('codigo')->unique();
            $table->string('descripcion');
            $table->foreignId('id_unidad')->constrained('unidades_medida', 'id_unidad');
            $table->decimal('costo_actual', 18, 2)->default(0);
            $table->decimal('stock_actual', 18, 2)->default(0);
            $table->foreignId('id_estado')->constrained('estados', 'id_estado');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('productos');
    }
};
