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
        Schema::create('venta_pagos', function (Blueprint $table) {
            $table->id('id_venta_pago');

            // Relación con tu tabla principal de ventas (ajusta 'id_venta' o 'venta_id' según tu estándar)
            $table->foreignId('id_venta')->constrained('ventas', 'id_venta');

            // Tipo de pago detallado para el arqueo: 'EFECTIVO_COR', 'EFECTIVO_USD', 'TARJETA'
            $table->string('tipo_pago', 30);

            // El monto tal cual lo entregó el cliente (ej: si entregó $20 USD, aquí se guarda 20.00)
            $table->decimal('monto_original', 12, 2);

            // Guardamos la tasa de cambio usada en ese preciso momento (ej: 36.60)
            $table->decimal('tasa_cambio', 8, 4)->default(1.0000);

            // El equivalente neto en Córdobas (monto_original * tasa_cambio) para reportes rápidos
            $table->decimal('equivalente_nio', 12, 2);

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('venta_pagos');
    }
};
