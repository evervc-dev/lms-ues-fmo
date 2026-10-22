<?php

namespace App\Modules\Identidad\Livewire;

use App\Modules\Identidad\Livewire\Concerns\ConAsignacion;
use App\Modules\Identidad\Services\JerarquiaService;
use App\Modules\Identidad\Services\RolService;
use App\Modules\Identidad\Services\UsuarioService;
use App\Support\Navegacion\PaginaLivewire;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Roles y asignaciones de una cuenta (RF04, ADR-037). Va en página y no en un modal: cada rol marcado suma
 * sus campos de ámbito, así que el formulario crece con los datos (docs/13 Layout/Layout base.md).
 *
 * El actor solo cambia los roles que puede asignar; los demás se muestran sin edición y sus asignaciones no
 * se tocan. Quién puede cambiar qué lo decide JerarquiaService.
 */
#[Layout('layouts::app')]
class RolesUsuario extends Component
{
    use ConAsignacion;
    use PaginaLivewire;

    #[Locked]
    public int $usuarioId;

    /** @var array<int, string> */
    public array $roles = [];

    public function mount(int $usuario, UsuarioService $usuarios, JerarquiaService $jerarquia): void
    {
        $this->usuarioId = $usuario;
        $ficha = $usuarios->ficha(auth()->user(), $usuario);
        abort_unless($jerarquia->puedeCambiarRoles(auth()->user(), $ficha['usuario']), 403);

        $this->roles = $ficha['rolesActuales'];
        $this->precargarAsignacion($ficha['asignacion']);
    }

    public function guardar(UsuarioService $usuarios): void
    {
        $this->validate(
            ['roles' => 'required|array|min:1', 'roles.*' => ['string', Rule::in(RolService::ROLES)]] + $this->reglasAsignacion(),
            [],
            ['roles' => __('roles')] + $this->atributosAsignacion(),
        );

        $usuarios->cambiarRoles(auth()->user(), $this->usuarioId, $this->roles, $this->asignacionesDe($this->roles));

        session()->flash('aviso', ['tipo' => 'exito', 'mensaje' => __('Se actualizaron los roles y las asignaciones.')]);
        $this->redirectRoute('usuarios.show', ['usuario' => $this->usuarioId], navigate: true);
    }

    public function render(UsuarioService $usuarios, JerarquiaService $jerarquia): View
    {
        $ficha = $usuarios->ficha(auth()->user(), $this->usuarioId);

        return $this->pagina('modules.identidad.roles-usuario', [
            'usuario' => $ficha['usuario'],
            'rolesDisponibles' => RolService::ROLES,
            'rolesAsignables' => $jerarquia->rolesAsignables(auth()->user()),
        ], intermedias: [['etiqueta' => $ficha['usuario']->fullName(), 'url' => route('usuarios.show', ['usuario' => $this->usuarioId])]]);
    }
}
