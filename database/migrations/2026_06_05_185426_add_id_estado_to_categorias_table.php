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
        Schema::table('categorias', function (Blueprint $table) {
            // Creamos la columna id_estado (Debe coincidir en tipo con la primaria de la tabla estados, usualmente bigInteger)
            // Se define nullable por seguridad si ya tienes registros creados en tu tabla categorías.
            // Definimos la relación de llave foránea
            $table->foreignId('id_estado')->nullable()->constrained('estados', 'id_estado')
                ->cascadeOnDelete();   // Restringe la eliminación del estado si tiene categorías enlazadas
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('categorias', function (Blueprint $table) {
            // 1. Eliminar la llave foránea (Laravel une por convención: tabla_columna_foreign)
            $table->dropForeign(['id_estado']);

            // 2. Eliminar la columna
            $table->dropColumn('id_estado');
        });
    }
};
