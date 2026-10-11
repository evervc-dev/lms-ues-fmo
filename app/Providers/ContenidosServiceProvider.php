<?php

namespace App\Providers;

/**
 * Módulo Contenidos (ADR-017): componentes Livewire y rutas.
 */
class ContenidosServiceProvider extends ModuloServiceProvider
{
    protected function modulo(): string
    {
        return 'Contenidos';
    }
}
