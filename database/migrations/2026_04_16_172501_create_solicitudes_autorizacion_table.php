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
             * Permite saber rápidamente a qué producto o cliente pertenece la solicitud.
             */
            $table->unsignedBigInteger('id_referencia')->nullable();

            // Estado de la solicitud
            $table->enum('estado', ['pendiente', 'aprobado', 'rechazado'])->default('pendiente');

            /**
             * RELACIÓN SOLICITANTE
             * SQL Server no admite 'RESTRICT'. Usamos 'onDelete('no action')'
             * para evitar el error de sintaxis y el error de ciclos/múltiples cascadas.
             */
            $table->foreignId('user_id_solicita')
                ->constrained('users')
                ->onDelete('no action');

            /**
             * RELACIÓN AUTORIZADOR
             * Se permite nulo. Usamos 'no action' por compatibilidad con SQL Server.
             */
            $table->foreignId('user_id_autoriza')
                ->nullable()
                ->constrained('users')
                ->onDelete('no action');

            // Datos de la solicitud en formato JSON
            $table->json('detalles_data');

            // Comentarios o motivos
            $table->text('motivo_solicitud')->nullable();
            $table->text('comentario_autorizador')->nullable();

            // Fechas de acción
            $table->timestamp('fecha_respuesta')->nullable();
            $table->timestamps();

            // Índices para mejorar la velocidad de las notificaciones/filtros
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
