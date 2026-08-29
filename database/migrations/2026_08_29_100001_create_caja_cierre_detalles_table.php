<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('caja_cierre_detalles', function (Blueprint $table) {
            $table->id('id_cierre_detalle');
            $table->foreignId('id_cierre')
                ->constrained('caja_cierres', 'id_cierre')
                ->cascadeOnDelete();
            $table->string('moneda', 3);
            $table->string('tipo', 20);
            $table->decimal('denominacion', 12, 2);
            $table->unsignedInteger('cantidad');
            $table->decimal('subtotal', 18, 4);
            $table->decimal('equivalente_nio', 18, 4);
            $table->timestamps();

            $table->index(['id_cierre', 'moneda']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('caja_cierre_detalles');
    }
};
