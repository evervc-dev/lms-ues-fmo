<?php

namespace App\Providers;

use App\Modules\Calificaciones\Events\NotasPublicadas;
use App\Modules\Calificaciones\Events\RevisionResuelta;
use App\Modules\Calificaciones\Events\RevisionSolicitada;
use App\Modules\Comunicacion\Listeners\EnviarAvisos;
use App\Modules\Evaluaciones\Events\ProrrogaConcedida;
use App\Modules\Evaluaciones\Events\RevisionCuestionarioPublicada;
use Illuminate\Support\Facades\Event;

/**
 * Módulo Comunicación y notificaciones (ADR-017): componentes Livewire, rutas y los avisos que escucha
 * de los demás módulos (RF23).
 */
class ComunicacionServiceProvider extends ModuloServiceProvider
{
    protected function modulo(): string
    {
        return 'Comunicacion';
    }

    public function boot(): void
    {
        parent::boot();

        Event::listen(NotasPublicadas::class, [EnviarAvisos::class, 'notasPublicadas']);
        Event::listen(RevisionCuestionarioPublicada::class, [EnviarAvisos::class, 'revisionCuestionarioPublicada']);
        Event::listen(RevisionSolicitada::class, [EnviarAvisos::class, 'revisionSolicitada']);
        Event::listen(RevisionResuelta::class, [EnviarAvisos::class, 'revisionResuelta']);
        Event::listen(ProrrogaConcedida::class, [EnviarAvisos::class, 'prorrogaConcedida']);
    }
}
