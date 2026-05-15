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
        Schema::create('devoluciones', function (Blueprint $table) {
            $table->id('id_devolucion');
            $table->foreignId('id_venta')->constrained('ventas', 'id_venta');
            $table->foreignId('id_producto')->constrained('productos', 'id_producto');
            $table->decimal('cantidad_devuelta', 18, 2);
            $table->foreignId('id_usuario')->constrained('usuarios', 'id_usuario');
            $table->dateTime('fecha_devolucion');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('devoluciones');
    }
};
