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
        Schema::table('compras', function (Blueprint $table) {
            $table->string('codigo_factura')->nullable()->after('id_estado'); // Su referencia / movimiento
            $table->string('proveedor_nombre')->nullable()->after('codigo_factura'); // Texto libre temporal ya que no hay catálogo
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('compras', function (Blueprint $table) {
            $table->dropColumn('codigo_factura');
            $table->dropColumn('proveedor_nombre');
        });
    }
};
