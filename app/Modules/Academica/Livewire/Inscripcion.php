<?php

namespace App\Modules\Academica\Livewire;

use App\Modules\Academica\Services\MatriculaService;
use App\Modules\Academica\Services\PeriodoService;
use App\Support\Navegacion\PaginaLivewire;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Inscripción de materias (RF29, ADR-050): las asignaturas de la carrera del estudiante para el ciclo en curso.
 * Cada tarjeta lleva al detalle, donde se inscribe con la clave. Arriba, hasta cuándo puede inscribirse (ADR-051).
 */
#[Layout('layouts::app')]
class Inscripcion extends Component
{
    use PaginaLivewire;

    public function render(MatriculaService $matricula): View
    {
        return $this->pagina('modules.academica.inscripcion', [
            'materias' => $matricula->materiasInscribibles(auth()->user()),
            'ciclo' => PeriodoService::ciclo(),
            'plazo' => $matricula->plazoDe((int) auth()->id()),
        ]);
    }
}
