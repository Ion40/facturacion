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
        // 1. Asegúrate de que la tabla 'estados' ya exista antes de correr esto
        Schema::create('usuarios', function (Blueprint $table) {
            $table->id('id_usuario');
            $table->string('nombre');
            $table->string('login_user')->unique();
            $table->string('password');
            $table->boolean('require_password_change')
                ->default(false)
                ->comment('Indica si el usuario debe cambiar su clave al iniciar sesión');

            // Especificamos tabla 'estados' y columna 'id_estado'
            $table->foreignId('id_estado')->constrained('estados', 'id_estado')
                ->cascadeOnDelete();

            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->id();
            // CORRECCIÓN: Especificamos la tabla 'usuarios' y su PK 'id_usuario'
            $table->foreignId('id_usuario')
                ->constrained('usuarios', 'id_usuario')
                ->onDelete('cascade');

            $table->string('email')->index();
            $table->string('token');
            $table->timestamp('expires_at');
            $table->boolean('is_used')->default(false);
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            // CORRECCIÓN: También aquí para evitar confusiones futuras
            $table->foreignId('id_usuario')
                ->nullable()
                ->constrained('usuarios', 'id_usuario')
                ->onDelete('set null'); // Es mejor set null en sesiones para no perder historial

            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // El orden de borrado debe ser inverso al de creación por las FK
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('usuarios');
    }
};
