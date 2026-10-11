<?php

namespace App\Modules\Identidad\Livewire;

use App\Modules\Identidad\Services\UsuarioService;
use App\Support\Navegacion\PaginaLivewire;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Detalle de usuario (RF04): roles, asignaciones vigentes, dispositivo y últimos accesos.
 */
#[Layout('layouts::app')]
class UsuarioDetalle extends Component
{
    use PaginaLivewire;

    public int $usuarioId;

    public function mount(int $usuario): void
    {
        $this->usuarioId = $usuario;
    }

    public function render(UsuarioService $usuarios): View
    {
        $ficha = $usuarios->ficha(auth()->user(), $this->usuarioId);

        return $this->pagina('modules.identidad.usuario-detalle', $ficha, titulo: $ficha['usuario']->fullName());
    }
}
