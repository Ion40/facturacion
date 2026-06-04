<?php

namespace App\Providers;

use App\Models\Modules;
use App\Models\User;
use App\Services\AccessControlService;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        /*$this->app->singleton(AccessControlService::class, function ($app) {
            return new AccessControlService();
        });*/
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        View::composer('layouts.sidebar', function ($view) {
            // Obtenemos solo padres con sus hijos cargados (Eager Loading)
            $menu = Modules::whereNull('parent_id')
                ->with('children')
                ->orderBy('order_menu')
                ->get();

            $view->with('menu', $menu);
        });

        // Definimos un Gate dinámico que acepta el formato "Modulo-Accion"
        Gate::before(function (User $user, string $ability) {
            // Si el string contiene un guion o punto (ej: 'Productos.editar')
            if (str_contains($ability, '.')) {
                [$modulo, $permiso] = explode('.', $ability);
                return $user->tienePermiso($modulo, $permiso);
            }
        });
    }
}
