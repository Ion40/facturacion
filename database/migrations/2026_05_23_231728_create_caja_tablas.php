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
        // 1. TABLA PRINCIPAL: APERTURAS Y ARQUEOS DE CAJA
        Schema::create('caja_sesiones', function (Blueprint $table) {
            $table->id('id_apertura');

            // Cambiado a noActionOnDelete() para compatibilidad estricta con SQL Server
            $table->foreignId('id_usuario')
                ->constrained('usuarios', 'id_usuario')
                ->noActionOnDelete();

            // Fechas del ciclo de vida
            $table->dateTime('fecha_apertura');
            $table->dateTime('fecha_cierre')->nullable();

            // Flujo Teórico (Ventas, Compras y Sencillo)
            $table->decimal('monto_apertura', 12, 2)->default(0.00);
            $table->decimal('total_ventas_efectivo', 12, 2)->default(0.00);
            $table->decimal('total_entradas_manuales', 12, 2)->default(0.00);
            $table->decimal('total_salidas_manuales', 12, 2)->default(0.00);
            $table->decimal('total_teorico_esperado', 12, 2)->default(0.00);

            // Flujo Físico
            $table->decimal('total_efectivo_contado', 12, 2)->default(0.00);
            $table->decimal('diferencia_final', 12, 2)->default(0.00);

            // Datos Informativos
            $table->decimal('informativo_tarjetas', 12, 2)->default(0.00);
            $table->decimal('informativo_transferencias', 12, 2)->default(0.00);

            // Estado y Notas
            $table->text('observaciones_cierre')->nullable();

            // Cambiado a noActionOnDelete() para solucionar el error de sintaxis y el bucle
            $table->foreignId('id_estado')
                ->constrained('estados', 'id_estado')
                ->noActionOnDelete();

            $table->timestamps();
        });

        // 2. TABLA AUXILIAR: MOVIMIENTOS MANUALES DE DINERO EN EL TURNO
        Schema::create('caja_movimientos', function (Blueprint $table) {
            $table->id('id_caja_movimiento');

            // Aquí sí dejamos cascadeOnDelete porque SQL Server permite cascadas sencillas
            // siempre y cuando no se crucen en múltiples caminos complicados.
            $table->foreignId('id_apertura')
                ->constrained('caja_sesiones', 'id_apertura')
                ->cascadeOnDelete();

            $table->enum('tipo', ['INGRESO', 'EGRESO']);
            $table->decimal('monto', 12, 2);
            $table->string('concepto', 250);

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('caja_movimientos');
        Schema::dropIfExists('caja_sesiones');
    }
};
