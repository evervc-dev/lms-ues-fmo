<?php

namespace App\Modules\Academica\Livewire;

use App\Modules\Academica\Services\OfertaService;
use App\Support\Navegacion\PaginaLivewire;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Estadísticas de oferta académica (RF10, maqueta 50).
 */
#[Layout('layouts::app')]
class Oferta extends Component
{
    use PaginaLivewire;

    public function render(OfertaService $oferta): View
    {
        return $this->pagina('modules.academica.oferta', $oferta->estadisticas(auth()->user()) + ['cupo' => OfertaService::CUPO_REFERENCIA]);
    }
}
