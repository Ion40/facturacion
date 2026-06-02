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
        DB::transaction(function () {
            // 1. Buscamos CUALQUIER CHECK constraint asociado a la columna 'metodo_pago' y lo eliminamos
            DB::statement("
                DECLARE @ConstraintName NVARCHAR(200);

                SELECT @ConstraintName = name
                FROM sys.check_constraints
                WHERE parent_object_id = OBJECT_ID('dbo.ventas')
                  AND definition LIKE '%metodo_pago%';

                IF @ConstraintName IS NOT NULL
                BEGIN
                    EXEC('ALTER TABLE dbo.ventas DROP CONSTRAINT ' + @ConstraintName);
                END
            ");

            // 2. Creamos la nueva restricción con un nombre controlado por ti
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
            // Eliminamos tu restricción controlada
            DB::statement("
                IF OBJECT_ID('dbo.CK_ventas_metodo_pago', 'C') IS NOT NULL
                BEGIN
                    ALTER TABLE dbo.ventas DROP CONSTRAINT CK_ventas_metodo_pago;
                END
            ");

            // Devolvemos el comportamiento original (pero ahora con un nombre limpio)
            DB::statement("
                ALTER TABLE dbo.ventas ADD CONSTRAINT CK_ventas_metodo_pago_original
                CHECK (metodo_pago IN ('EFECTIVO', 'TARJETA'));
            ");
        });
    }
};
