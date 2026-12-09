<?php

namespace App\Providers;

use App\Models\AppSetting;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Throwable;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Logo y nombre de la OTEC para todas las vistas (el nombre es el título del sitio).
        // Sin base de datos (instalación limpia, MySQL detenido o comandos como
        // `migrate`) se usan los valores por defecto en vez de fallar.
        $logo = null;
        $otecName = null;

        try {
            if (Schema::hasTable('app_settings')) {
                $logo = AppSetting::get('app_logo');
                $otecName = AppSetting::get('otec_name');
            }
        } catch (Throwable) {
            // Sin conexión a la base de datos: valores por defecto.
        }

        View::share('appLogo', $logo);
        View::share('appTitle', filled($otecName) ? $otecName : 'Plataforma OTEC');
    }
}
