<?php

namespace App\Modules\Evaluaciones\Livewire;

use App\Modules\Evaluaciones\Services\ActividadService;
use App\Support\Alcance;
use App\Support\Navegacion\PaginaDeSeccion;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Vista de sección › Actividades (RF15, RF16): tareas y cuestionarios por cómputo.
 */
#[Layout('layouts::app')]
class Actividades extends Component
{
    use PaginaDeSeccion;

    public function render(ActividadService $actividades): View
    {
        $usuario = auth()->user();
        $seccion = $this->seccionId();

        return $this->paginaDeSeccion('modules.evaluaciones.actividades', [
            'computos' => $actividades->porComputo($usuario, $seccion),
            'gestiona' => app(Alcance::class)->puedeEnSeccion($usuario, 'tareas.gestionar', $seccion),
            'servicio' => $actividades,
        ]);
    }
}
