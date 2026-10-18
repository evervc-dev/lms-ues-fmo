<?php

use App\Modules\Evaluaciones\Jobs\AvisarRevisionesDisponibles;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Avisa cuando la corrección de un cuestionario queda visible (RF16, ADR-040).
Schedule::job(new AvisarRevisionesDisponibles)->everyMinute()->withoutOverlapping();
