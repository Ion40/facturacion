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
        Schema::table('usuarios', function (Blueprint $table) {
            // Se crea como nullable por si ya tienes usuarios registrados, previniendo fallos en producción
            $table->unsignedBigInteger('id_rol')->nullable()->after('id_usuario');

            // Definición de la llave foránea
            $table->foreign('id_rol')
                ->references('id_rol')
                ->on('roles'); // Evita borrar un rol si tiene usuarios vinculados
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('usuarios', function (Blueprint $table) {
            $table->dropForeign(['id_rol']);
            $table->dropColumn('id_rol');
        });
    }
};
