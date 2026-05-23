<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Validamos que el motor actual sea SQL Server antes de ejecutar
        if (DB::getDriverName() === 'sqlsrv') {
            try {
                DB::statement("ALTER DATABASE SCOPED CONFIGURATION SET IDENTITY_CACHE = OFF;");
            } catch (\Exception $e) {
                // Si el usuario de la DB no tiene permisos ALTER, guardamos el log pero no detenemos la migración
                Log::warning("No se pudo desactivar el IDENTITY_CACHE automáticamente. Detalles: " . $e->getMessage());
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::getDriverName() === 'sqlsrv') {
            try {
                DB::statement("ALTER DATABASE SCOPED CONFIGURATION SET IDENTITY_CACHE = ON;");
            } catch (\Exception $e) {
                Log::warning("No se pudo revertir el IDENTITY_CACHE. Detalles: " . $e->getMessage());
            }
        }
    }
};
