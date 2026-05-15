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
        Schema::create('solicitudes_autorizacion', function (Blueprint $table) {
            $table->id();

            // Tipo de solicitud: 'cambio_precio' o 'facturacion_credito'
            $table->string('tipo_solicitud');

            /**
             * ID de referencia al registro afectado.
             */
            $table->unsignedBigInteger('id_referencia')->nullable();

            // Estado de la solicitud
            $table->enum('estado', ['pendiente', 'aprobado', 'rechazado'])->default('pendiente');

            /**
             * RELACIÓN SOLICITANTE
             * CORRECCIÓN: Apuntamos a 'usuarios' e 'id_usuario'
             */
            $table->foreignId('user_id_solicita')
                ->constrained('usuarios', 'id_usuario') // <--- Cambio vital
                ->onDelete('no action');

            /**
             * RELACIÓN AUTORIZADOR
             * CORRECCIÓN: Apuntamos a 'usuarios' e 'id_usuario'
             */
            $table->foreignId('user_id_autoriza')
                ->nullable()
                ->constrained('usuarios', 'id_usuario') // <--- Cambio vital
                ->onDelete('no action');

            // Datos de la solicitud en formato JSON
            $table->json('detalles_data');

            // Comentarios o motivos
            $table->text('motivo_solicitud')->nullable();
            $table->text('comentario_autorizador')->nullable();

            // Fechas de acción
            $table->timestamp('fecha_respuesta')->nullable();
            $table->timestamps();

            // Índices para mejorar la velocidad
            $table->index(['tipo_solicitud', 'estado']);
            $table->index('id_referencia');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('solicitudes_autorizacion');
    }
};
