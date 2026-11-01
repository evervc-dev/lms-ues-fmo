<?php

namespace App\Providers;

use App\Modules\Asistencia\Events\ClaseCancelada;
use App\Modules\Asistencia\Listeners\ReevaluarAlertasPorCancelacion;
use App\Modules\Asistencia\Services\CalendarDesactivado;
use App\Modules\Asistencia\Services\CalendarGateway;
use Illuminate\Support\Facades\Event;

/**
 * Módulo Asistencia (ADR-017): componentes Livewire, rutas, la reevaluación de alertas tras una cancelación (RF22) y
 * Google Calendar (RF21), desactivado hasta que exista el cliente OAuth.
 */
class AsistenciaServiceProvider extends ModuloServiceProvider
{
    protected function modulo(): string
    {
        return 'Asistencia';
    }

    public function register(): void
    {
        parent::register();

        $this->app->bind(CalendarGateway::class, CalendarDesactivado::class);
    }

    public function boot(): void
    {
        parent::boot();

        Event::listen(ClaseCancelada::class, ReevaluarAlertasPorCancelacion::class);
    }
}
