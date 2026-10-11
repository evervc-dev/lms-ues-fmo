<?php

namespace App\Modules\Contenidos\Livewire;

use App\Modules\Contenidos\Services\ContenidoService;
use App\Support\Navegacion\PaginaDeSeccion;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Analítica de la sección (RF13, maqueta 42): mapa de calor de recursos por estudiante.
 */
#[Layout('layouts::app')]
class Analitica extends Component
{
    use PaginaDeSeccion;

    public function render(ContenidoService $contenidos): View
    {
        return $this->paginaDeSeccion('modules.contenidos.analitica', $contenidos->analitica(auth()->user(), $this->seccionId()));
    }
}
