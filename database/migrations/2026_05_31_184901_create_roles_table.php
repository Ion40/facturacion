<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('roles', function (Blueprint $table) {
            $table->id('id_rol'); // Llave primaria personalizada
            $table->string('nombre_rol', 50)->unique();
            $table->string('descripcion', 150)->nullable();

            // Modificado: Ahora es un entero para relacionar con la tabla estados
            $table->unsignedBigInteger('id_estado');

            $table->timestamps();

            // Llave foránea hacia tu tabla estados
            $table->foreign('id_estado')
                ->references('id_estado')
                ->on('estados');
        });

        // Buscamos dinámicamente el ID del estado 'ACTIVO'
        $estadoActivo = DB::table('estados')
            ->where('nombre_estado', 'ACTIVO') // O 'nombre', ajusta según tu columna real en 'estados'
            ->first();

        // Validamos que exista para evitar fallos si la tabla estados está vacía
        $idEstado = $estadoActivo ? $estadoActivo->id_estado : 1;

        // Insertamos los roles por defecto con el id_estado correspondiente
        DB::table('roles')->insert([
            [
                'nombre_rol'  => 'ADMINISTRADOR',
                'descripcion' => 'ACCESO TOTAL AL SISTEMA, CONFIGURACIONES Y REPORTES FISCALES.',
                'id_estado'   => $idEstado,
                'created_at'  => now(),
                'updated_at'  => now(),
            ],
            [
                'nombre_rol'  => 'VENDEDOR',
                'descripcion' => 'ACCESO AL MÓDULO DE FACTURACIÓN, PUNTO DE VENTA (POS) Y APERTURA DE CAJAS.',
                'id_estado'   => $idEstado,
                'created_at'  => now(),
                'updated_at'  => now(),
            ],
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('roles', function (Blueprint $table) {
            $table->dropForeign(['id_estado']);
        });

        Schema::dropIfExists('roles');
    }
};
