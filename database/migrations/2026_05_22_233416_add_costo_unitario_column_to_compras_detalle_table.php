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
        Schema::table('compras_detalle', function (Blueprint $table) {
            $table->decimal('costo_unitario', 12, 2)->after('cantidad'); // Vital para saber a cuánto compró ese día
            $table->decimal('subtotal', 12, 2)->after('costo_unitario');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('compras_detalle', function (Blueprint $table) {
            $table->dropColumn('costo_unitario');
            $table->dropColumn('subtotal');
        });
    }
};
