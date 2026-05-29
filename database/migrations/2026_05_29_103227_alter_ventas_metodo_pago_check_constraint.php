<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Ejecutamos en una transacción nativa para asegurar que se aplique correctamente
        DB::transaction(function () {
            // 1. Eliminar la restricción CHECK antigua restrictiva
            // Usamos un bloque TRY/CATCH nativo de SQL Server por si la restricción ya fue eliminada manualmente
            DB::statement("
                IF OBJECT_ID('dbo.CK__ventas__metodo_p__14270015', 'C') IS NOT NULL
                BEGIN
                    ALTER TABLE dbo.ventas DROP CONSTRAINT CK__ventas__metodo_p__14270015;
                END
            ");

            // 2. Crear la nueva restricción incorporando la opción MIXTO
            DB::statement("
                ALTER TABLE dbo.ventas ADD CONSTRAINT CK_ventas_metodo_pago
                CHECK (metodo_pago IN ('EFECTIVO', 'TARJETA', 'MIXTO'));
            ");
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::transaction(function () {
            // Revertimos el proceso: eliminamos la nueva y regresamos a la original
            DB::statement("
                IF OBJECT_ID('dbo.CK_ventas_metodo_pago', 'C') IS NOT NULL
                BEGIN
                    ALTER TABLE dbo.ventas DROP CONSTRAINT CK_ventas_metodo_pago;
                END
            ");

            DB::statement("
                ALTER TABLE dbo.ventas ADD CONSTRAINT CK__ventas__metodo_p__14270015
                CHECK (metodo_pago IN ('EFECTIVO', 'TARJETA'));
            ");
        });
    }
};
