<?php

namespace App\Modules\Contenidos\Livewire;

use App\Modules\Contenidos\Services\ContenidoService;
use App\Support\Navegacion\PaginaDeSeccion;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Importar de un período anterior (RF14, maqueta 39).
 */
#[Layout('layouts::app')]
class Importar extends Component
{
    use PaginaDeSeccion;

    public ?int $origen = null;

    public function importar(ContenidoService $contenidos): void
    {
        $this->validate(['origen' => 'required|integer'], [], ['origen' => 'sección de origen']);
        $n = $contenidos->importar(auth()->user(), (int) $this->origen, $this->seccionId());
        session()->flash('aviso', ['tipo' => 'exito', 'mensaje' => trans_choice('{0} No había recursos para copiar.|{1} Se copió 1 recurso.|[2,*] Se copiaron :count recursos.', $n)]);
        $this->redirectRoute('secciones.contenidos', ['seccion' => $this->seccion], navigate: true);
    }

    public function render(ContenidoService $contenidos): View
    {
        return $this->paginaDeSeccion('modules.contenidos.importar', ['origenes' => $contenidos->origenesParaImportar(auth()->user(), $this->seccionId())]);
    }
}
