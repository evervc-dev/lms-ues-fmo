<?php

namespace App\Providers;

/**
 * Módulo Comunicación y notificaciones (ADR-017): componentes Livewire y rutas.
 */
class ComunicacionServiceProvider extends ModuloServiceProvider
{
    protected function modulo(): string
    {
        return 'Comunicacion';
    }
}
