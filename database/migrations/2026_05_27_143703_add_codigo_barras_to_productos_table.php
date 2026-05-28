<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB; // <=== Asegúrate de incluir esta fachada

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Creamos la columna nullable SIN la restricción unique directa de Laravel
        Schema::table('productos', function (Blueprint $table) {
            $table->string('codigo_barras', 50)->nullable()->after('codigo');
        });

        // 2. Creamos un índice único filtrado con SQL nativo para SQL Server
        // Esto le dice al motor: "Hazlo único, pero ignora los registros NULL"
        DB::statement('
            CREATE UNIQUE INDEX productos_codigo_barras_unique
            ON productos (codigo_barras)
            WHERE codigo_barras IS NOT NULL
        ');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('productos', function (Blueprint $table) {
            // Eliminamos primero el índice creado manualmente
            $table->dropIndex('productos_codigo_barras_unique');

            // Eliminamos la columna
            $table->dropColumn('codigo_barras');
        });
    }
};
