<?php

namespace App\Modules\Evaluaciones\Livewire;

use App\Modules\Evaluaciones\Services\ActividadService;
use App\Support\Navegacion\PaginaLivewire;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Pendientes de calificar (RF15, RF16, RF24, maqueta 18): tareas sin nota y ensayos de las secciones del docente.
 */
#[Layout('layouts::app')]
class Pendientes extends Component
{
    use PaginaLivewire;

    public function render(ActividadService $actividades): View
    {
        return $this->pagina('modules.evaluaciones.pendientes', ['pendientes' => $actividades->pendientes(auth()->user())]);
    }
}
