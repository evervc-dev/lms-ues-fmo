<?php

namespace App\Providers;

use App\Modules\Identidad\Livewire\EntrarComo;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

/**
 * Módulo Identidad y acceso (ADR-017): rutas y componentes Livewire.
 */
class IdentidadServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Livewire::component('identidad.entrar-como', EntrarComo::class);

        Route::middleware('web')->group(app_path('Modules/Identidad/routes.php'));
    }
}
