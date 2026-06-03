<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ventas', function (Blueprint $table) {
            $table->enum('metodo_pago', ['EFECTIVO', 'TARJETA','MIXTO'])->default('EFECTIVO')->after('id_apertura');
        });

        Schema::table('compras', function (Blueprint $table) {
            $table->enum('metodo_pago', ['EFECTIVO', 'TARJETA','MIXTO','BOLSILLO'])->default('EFECTIVO')->after('id_apertura');
        });
    }

    public function down(): void
    {
        Schema::table('ventas', function (Blueprint $table) {
            $table->dropColumn('metodo_pago');
        });

        Schema::table('compras', function (Blueprint $table) {
            $table->dropColumn('metodo_pago');
        });
    }
};
