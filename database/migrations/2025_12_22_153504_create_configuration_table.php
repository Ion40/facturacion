<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('configuration', function (Blueprint $table) {
            $table->id();
            //Logo del sistema en base64
            $table->longText('logo')->nullable();

            //Informacion general
            $table->longText('direccion')->nullable();
            $table->string('url_web')->nullable();
            $table->string('ruc', 100)->nullable();

            // Información bancaria (JSON para múltiples cuentas)
            $table->json('cuentas_bancarias')->nullable();

            // Nombre para emisión de cheques
            $table->string('nombre_cheques')->nullable();

            // Teléfonos
            $table->string('telefono_oficina', 30)->nullable();
            $table->string('telefono_celular', 30)->nullable();

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('configuration');
    }
};
