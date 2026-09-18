<?php

namespace Tests\Feature;

use App\Http\Controllers\UsersController;
use App\Models\Estado;
use App\Models\Rol;
use App\Models\User;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Tests\TestCase;

class UsersRoleStatusTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('estados', function (Blueprint $table): void {
            $table->id('id_estado');
            $table->string('nombre_estado');
            $table->string('categoria');
            $table->timestamps();
        });

        Schema::create('roles', function (Blueprint $table): void {
            $table->id('id_rol');
            $table->string('nombre_rol', 50);
            $table->string('descripcion', 150)->nullable();
            $table->unsignedBigInteger('id_estado');
            $table->timestamps();
        });

        Schema::create('usuarios', function (Blueprint $table): void {
            $table->id('id_usuario');
            $table->string('nombre');
            $table->string('login_user')->unique();
            $table->string('password');
            $table->boolean('require_password_change')->default(false);
            $table->unsignedBigInteger('id_estado');
            $table->unsignedBigInteger('id_rol')->nullable();
            $table->timestamps();
        });
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('usuarios');
        Schema::dropIfExists('roles');
        Schema::dropIfExists('estados');

        parent::tearDown();
    }

    public function test_role_with_assigned_users_cannot_be_deactivated_and_users_keep_their_status(): void
    {
        [$estadoActivo, $estadoInactivo] = $this->crearEstados();
        $rol = Rol::create([
            'nombre_rol' => 'VENDEDOR',
            'descripcion' => 'Rol de ventas',
            'id_estado' => $estadoActivo->id_estado,
        ]);

        $usuario = User::create([
            'nombre' => 'Usuario de prueba',
            'login_user' => 'usuario_prueba',
            'password' => 'secret123',
            'require_password_change' => false,
            'id_estado' => $estadoActivo->id_estado,
            'id_rol' => $rol->id_rol,
        ]);

        $response = (new UsersController())->bajaRole($rol->id_rol);

        $this->assertSame(409, $response->getStatusCode());
        $this->assertSame($estadoActivo->id_estado, $rol->fresh()->id_estado);
        $this->assertSame($estadoActivo->id_estado, $usuario->fresh()->id_estado);
        $this->assertSame('error', $response->getData(true)['status']);
        $this->assertStringContainsString('1 usuario asignado', $response->getData(true)['message']);
        $this->assertNotSame($estadoInactivo->id_estado, $usuario->fresh()->id_estado);
    }

    public function test_role_without_assigned_users_can_be_deactivated(): void
    {
        [$estadoActivo, $estadoInactivo] = $this->crearEstados();
        $rol = Rol::create([
            'nombre_rol' => 'SUPERVISOR',
            'descripcion' => null,
            'id_estado' => $estadoActivo->id_estado,
        ]);

        $response = (new UsersController())->bajaRole($rol->id_rol);

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame($estadoInactivo->id_estado, $rol->fresh()->id_estado);
        $this->assertSame('success', $response->getData(true)['status']);
    }

    /** @return array{0: Estado, 1: Estado} */
    private function crearEstados(): array
    {
        $estadoActivo = Estado::create([
            'nombre_estado' => 'ACTIVO',
            'categoria' => 'general',
        ]);
        $estadoInactivo = Estado::create([
            'nombre_estado' => 'INACTIVO',
            'categoria' => 'general',
        ]);

        return [$estadoActivo, $estadoInactivo];
    }
}
