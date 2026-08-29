<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('caja_cierres', function (Blueprint $table) {
            $table->id('id_cierre');
            $table->foreignId('id_apertura')
                ->unique()
                ->constrained('caja_sesiones', 'id_apertura')
                ->noActionOnDelete();
            $table->foreignId('id_usuario_cierre')
                ->constrained('usuarios', 'id_usuario')
                ->noActionOnDelete();

            $table->dateTime('fecha_cierre');
            $table->decimal('tasa_cambio_usd', 12, 4);
            $table->decimal('efectivo_esperado', 18, 2)->default(0);
            $table->decimal('efectivo_contado', 18, 2)->default(0);
            $table->decimal('diferencia', 18, 2)->default(0);
            $table->decimal('ventas_efectivo', 18, 2)->default(0);
            $table->decimal('ingresos_manuales', 18, 2)->default(0);
            $table->decimal('egresos_efectivo', 18, 2)->default(0);
            $table->decimal('ventas_tarjeta', 18, 2)->default(0);
            $table->decimal('ventas_transferencia', 18, 2)->default(0);
            $table->decimal('compras_tarjeta', 18, 2)->default(0);
            $table->decimal('compras_bolsillo', 18, 2)->default(0);
            $table->decimal('total_neto_dia', 18, 2)->default(0);
            $table->text('observaciones')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('caja_cierres');
    }
};
