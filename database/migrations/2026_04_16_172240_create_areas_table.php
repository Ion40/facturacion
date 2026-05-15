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
        Schema::create('areas', function (Blueprint $table) {
            $table->id();

            // Nombre del área (Ventas, Soporte, Finanzas, etc.)
            $table->string('nombre')->unique();

            // Nombre amigable para URL o identificador interno (ventas, soporte)
            $table->string('slug')->unique();

            // Descripción opcional del área
            $table->text('descripcion')->nullable();

            // Estado para activar/desactivar áreas sin eliminarlas
            $table->boolean('activo')->default(true);

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('areas');
    }
};
