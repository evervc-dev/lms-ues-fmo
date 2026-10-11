<?php

namespace App\Providers;

/**
 * Módulo Calificaciones y progreso (ADR-017): componentes Livewire y rutas.
 */
class CalificacionesServiceProvider extends ModuloServiceProvider
{
    protected function modulo(): string
    {
        return 'Calificaciones';
    }
}
