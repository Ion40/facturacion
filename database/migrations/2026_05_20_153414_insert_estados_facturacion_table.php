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
        DB::table('estados')->insert([
            [

                'nombre_estado' => 'FACTURADA', // Ajusta el nombre_estado de la columna si es necesario
                'categoria'     => 'ventas',    // Agrupado bajo el módulo de facturación
                'created_at'    => now(),
                'updated_at'    => now(),
            ],
            [

                'nombre_estado' => 'ANULADA',
                'categoria'     => 'ventas',
                'created_at'    => now(),
                'updated_at'    => now(),
            ]
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('estados', function (Blueprint $table) {
            //
        });
    }
};
