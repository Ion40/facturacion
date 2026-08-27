<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Asigna a los catálogos el estado general ACTIVO configurado en estados.
     */
    public function up(): void
    {
        $idEstadoActivoGeneral = DB::table('estados')
            ->where('nombre_estado', 'ACTIVO')
            ->where('categoria', 'general')
            ->value('id_estado');

        if ($idEstadoActivoGeneral === null) {
            throw new RuntimeException(
                "No existe un estado con nombre 'ACTIVO' y categoría 'general'."
            );
        }

        DB::transaction(function () use ($idEstadoActivoGeneral): void {
            DB::table('categorias')->update([
                'id_estado' => $idEstadoActivoGeneral,
            ]);

            DB::table('listas_precios')->update([
                'id_estado' => $idEstadoActivoGeneral,
            ]);

            DB::table('unidades_medida')->update([
                'id_estado' => $idEstadoActivoGeneral,
            ]);
        });
    }

    /**
     * Es una migración de normalización de datos. No se revierten valores
     * anteriores porque no existe una forma segura de conocerlos.
     */
    public function down(): void
    {
        // No-op intencional.
    }
};
