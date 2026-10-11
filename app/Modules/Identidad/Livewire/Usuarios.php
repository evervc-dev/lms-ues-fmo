<?php

namespace App\Modules\Identidad\Livewire;

use App\Modules\Identidad\Services\UsuarioService;
use App\Support\Navegacion\PaginaLivewire;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Attributes\Validate;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Usuarios (RF04, maqueta 29). Administrador: gestiona; Soporte: consulta.
 */
#[Layout('layouts::app')]
class Usuarios extends Component
{
    use PaginaLivewire;
    use WithPagination;

    #[Url(except: '')]
    public string $buscar = '';

    #[Url(except: '')]
    public string $rol = '';

    #[Url(except: '')]
    public string $estado = '';

    #[Validate('required|email|max:120', as: 'correo')]
    public string $correo = '';

    #[Validate('required|string|max:80', as: 'nombres')]
    public string $nombres = '';

    #[Validate('required|string|max:80', as: 'apellidos')]
    public string $apellidos = '';

    #[Validate('required|in:administrador,jefe_departamento,coordinador,docente,estudiante,soporte_tecnico', as: 'rol')]
    public string $rolNuevo = 'estudiante';

    public ?int $desactivarId = null;

    public string $motivo = '';

    public function updating(string $propiedad): void
    {
        if (in_array($propiedad, ['buscar', 'rol', 'estado'], true)) {
            $this->resetPage();
        }
    }

    #[Computed]
    public function usuarios(): LengthAwarePaginator
    {
        return app(UsuarioService::class)->listar(auth()->user(), ['buscar' => $this->buscar, 'rol' => $this->rol, 'estado' => $this->estado]);
    }

    public function crear(UsuarioService $usuarios): void
    {
        $this->validate();
        $usuario = $usuarios->crear(auth()->user(), ['correo' => $this->correo, 'nombres' => $this->nombres, 'apellidos' => $this->apellidos, 'rol' => $this->rolNuevo]);

        $this->reset('correo', 'nombres', 'apellidos', 'rolNuevo');
        $this->dispatch('cerrar-modal', 'nuevo-usuario');
        $this->dispatch('aviso', tipo: 'exito', mensaje: __('Se creó la cuenta de :correo.', ['correo' => $usuario->institutional_email]));
    }

    public function confirmarDesactivar(int $usuario): void
    {
        $this->desactivarId = $usuario;
        $this->motivo = '';
        $this->dispatch('abrir-modal', 'desactivar-usuario');
    }

    public function desactivar(UsuarioService $usuarios): void
    {
        $this->validate(['motivo' => 'required|string|min:5|max:300'], [], ['motivo' => 'motivo']);
        $usuarios->desactivar(auth()->user(), (int) $this->desactivarId, $this->motivo);

        $this->reset('desactivarId', 'motivo');
        $this->dispatch('cerrar-modal', 'desactivar-usuario');
        $this->dispatch('aviso', tipo: 'exito', mensaje: __('La cuenta quedó desactivada. Su historial se conserva.'));
    }

    public function reactivar(int $usuario, UsuarioService $usuarios): void
    {
        $usuarios->reactivar(auth()->user(), $usuario);
        $this->dispatch('aviso', tipo: 'exito', mensaje: __('La cuenta quedó activa de nuevo.'));
    }

    public function render(UsuarioService $usuarios): View
    {
        return $this->pagina('modules.identidad.usuarios', [
            'resumen' => $usuarios->resumen(auth()->user()),
            'gestiona' => auth()->user()->checkPermissionTo('usuarios.gestionar'),
        ]);
    }
}
