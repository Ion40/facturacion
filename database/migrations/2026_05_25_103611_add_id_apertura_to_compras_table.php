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
            $table->foreignId('id_apertura')
                ->nullable()
                ->after('id_proveedor') // Modifica esto según la estructura de tu tabla compras
                ->constrained('caja_sesiones', 'id_apertura')
                ->noActionOnDelete(); // Evita bucles de cascada en SQL Server
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('compras', function (Blueprint $table) {
            $table->dropForeign(['id_apertura']);
            $table->dropColumn('id_apertura');
        });
    }
};
