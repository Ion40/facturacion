<?php

namespace App\Providers;

use App\Services\AccessControlService;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(AccessControlService::class, function ($app) {
            return new AccessControlService();
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Opcional: Crear una directiva Blade personalizada para limpiar tus vistas
        // Uso en Blade: @permiso('usuarios.crear') ... @endpermiso
        Blade::if('permiso', function (string $permiso) {
            if (auth()->check()) {
                return app(AccessControlService::class)->canView(auth()->user(), $permiso);
            }
            return false;
        });
    }
}
