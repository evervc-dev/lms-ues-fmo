<?php

namespace App\Modules\Evaluaciones\Livewire;

use App\Modules\Evaluaciones\Services\CuestionarioService;
use App\Support\Navegacion\PaginaLivewire;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Rúbricas (RF15): criterios con niveles Excelente, Bueno y Regular; los máximos suman 10.
 */
#[Layout('layouts::app')]
class Rubricas extends Component
{
    use PaginaLivewire;

    public string $titulo = '';

    /** @var array<int, array{nombre: string, maximo: float|string}> */
    public array $criterios = [['nombre' => '', 'maximo' => 4], ['nombre' => '', 'maximo' => 3], ['nombre' => '', 'maximo' => 3]];

    public function agregarCriterio(): void
    {
        $this->criterios[] = ['nombre' => '', 'maximo' => 0];
    }

    public function crear(CuestionarioService $cuestionarios): void
    {
        $this->validate(['titulo' => 'required|string|max:150', 'criterios.*.nombre' => 'required|string|max:150', 'criterios.*.maximo' => 'required|numeric|min:0.5|max:10'],
            [], ['titulo' => 'título', 'criterios.*.nombre' => 'criterio', 'criterios.*.maximo' => 'puntos']);
        $cuestionarios->crearRubrica(auth()->user(), $this->titulo, array_map(fn ($c) => ['nombre' => $c['nombre'], 'maximo' => (float) $c['maximo']], $this->criterios));
        $this->reset();
        $this->dispatch('cerrar-modal', 'nueva-rubrica');
        $this->dispatch('aviso', tipo: 'exito', mensaje: __('Rúbrica creada.'));
    }

    public function render(CuestionarioService $cuestionarios): View
    {
        return $this->pagina('modules.evaluaciones.rubricas', ['rubricas' => $cuestionarios->rubricas(auth()->user())]);
    }
}
