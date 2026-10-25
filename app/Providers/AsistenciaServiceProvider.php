<?php

namespace App\Providers;

use App\Modules\Asistencia\Events\ClaseCancelada;
use App\Modules\Asistencia\Listeners\ReevaluarAlertasPorCancelacion;
use Illuminate\Support\Facades\Event;

/**
 * Módulo Asistencia (ADR-017): componentes Livewire, rutas y la reevaluación de alertas tras una cancelación (RF22).
 */
class AsistenciaServiceProvider extends ModuloServiceProvider
{
    protected function modulo(): string
    {
        return 'Asistencia';
    }

    public function boot(): void
    {
        parent::boot();

        Event::listen(ClaseCancelada::class, ReevaluarAlertasPorCancelacion::class);
    }
}
