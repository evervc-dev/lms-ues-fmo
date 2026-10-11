<?php

namespace App\Modules\Identidad\Livewire;

use App\Modules\Identidad\Services\RolService;
use App\Support\Navegacion\PaginaLivewire;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Roles y permisos (RF03): matriz de permisos por rol según la Matriz RBAC.
 */
#[Layout('layouts::app')]
class RolesPermisos extends Component
{
    use PaginaLivewire;

    public function alternar(string $rol, string $permiso, RolService $roles): void
    {
        try {
            $ahora = $roles->alternar(auth()->user(), $rol, $permiso);
            $this->dispatch('aviso', tipo: 'exito', mensaje: $ahora
                ? __('Se concedió :permiso a :rol.', ['permiso' => $permiso, 'rol' => __('roles.'.$rol)])
                : __('Se quitó :permiso a :rol.', ['permiso' => $permiso, 'rol' => __('roles.'.$rol)]));
        } catch (ValidationException $e) {
            $this->dispatch('aviso', tipo: 'error', mensaje: collect($e->errors())->flatten()->first());
        }
    }

    public function render(RolService $roles): View
    {
        return $this->pagina('modules.identidad.roles-permisos', $roles->matriz(auth()->user()));
    }
}
