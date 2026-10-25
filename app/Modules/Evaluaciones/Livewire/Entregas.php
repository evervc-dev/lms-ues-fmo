<?php

namespace App\Modules\Evaluaciones\Livewire;

use App\Modules\Calificaciones\Services\CalificacionService;
use App\Modules\Evaluaciones\Services\ActividadService;
use App\Support\Navegacion\PaginaDeSeccion;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Entregas de una tarea (RF15): calificar con rúbrica o nota directa, anónimo si aplica.
 */
#[Layout('layouts::app')]
class Entregas extends Component
{
    use PaginaDeSeccion;

    #[Locked]
    public string $tareaUlid = '';

    public ?int $entregaId = null;

    public ?float $nota = null;

    /** @var array<int|string, int|string> criterio => nivel */
    public array $niveles = [];

    public string $comentario = '';

    public function mount(string $tarea): void
    {
        $this->tareaUlid = $tarea;
    }

    public function abrir(int $entrega): void
    {
        $this->reset('nota', 'niveles', 'comentario');
        $this->entregaId = $entrega;
        $this->resetValidation();
        $this->dispatch('abrir-modal', 'calificar');
    }

    public function calificar(ActividadService $actividades): void
    {
        try {
            $final = $actividades->calificarEntrega(auth()->user(), $this->seccionId(), (int) $this->entregaId, $this->nota,
                array_map('intval', array_filter($this->niveles)), $this->comentario ?: null);
            $this->dispatch('cerrar-modal', 'calificar');
            $this->dispatch('aviso', tipo: 'exito', mensaje: __('Calificada con :n.', ['n' => number_format($final, 2)]));
        } catch (ValidationException $e) {
            $this->dispatch('aviso', tipo: 'error', mensaje: collect($e->errors())->flatten()->first());
        }
    }

    public function publicar(CalificacionService $calificaciones, ActividadService $actividades): void
    {
        try {
            $item = $actividades->entregas(auth()->user(), $this->seccionId(), $this->tareaUlid)['tarea']->item_id;
            $n = $calificaciones->publicar(auth()->user(), (int) $item);
            $this->dispatch('aviso', tipo: 'exito', mensaje: trans_choice('{0} Notas publicadas.|{1} Se publicó 1 nota.|[2,*] Se publicaron :count notas.', $n));
        } catch (ValidationException $e) {
            $this->dispatch('aviso', tipo: 'error', mensaje: collect($e->errors())->flatten()->first());
        }
    }

    public function render(ActividadService $actividades): View
    {
        return $this->paginaDeSeccion('modules.evaluaciones.entregas', $actividades->entregas(auth()->user(), $this->seccionId(), $this->tareaUlid));
    }
}
