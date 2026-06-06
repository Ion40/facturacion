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
        Schema::table('unidades_medida', function (Blueprint $table) {
            $table->foreignId('id_estado')->nullable()->constrained('estados', 'id_estado')
                ->cascadeOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('unidades_medida', function (Blueprint $table) {
            // 1. Eliminar la llave foránea (Laravel une por convención: tabla_columna_foreign)
            $table->dropForeign(['id_estado']);

            // 2. Eliminar la columna
            $table->dropColumn('id_estado');
        });
    }
};
