<?php

use App\Modules\Evaluaciones\Jobs\AvisarRevisionesDisponibles;
use App\Modules\Evaluaciones\Jobs\CerrarIntentosVencidos;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Cierra los intentos de cuestionario vencidos sin envío (RF16, ADR-042).
Schedule::job(new CerrarIntentosVencidos)->everyMinute()->withoutOverlapping();

// Avisa cuando la corrección de un cuestionario queda visible (RF16, ADR-040).
Schedule::job(new AvisarRevisionesDisponibles)->everyMinute()->withoutOverlapping();
