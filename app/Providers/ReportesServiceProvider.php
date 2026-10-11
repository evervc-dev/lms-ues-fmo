<?php

namespace App\Providers;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

/**
 * Módulo Dashboards y reportes (ADR-017): panel de inicio por rol (RF24).
 */
class ReportesServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Route::middleware('web')->group(app_path('Modules/Reportes/routes.php'));
    }
}
