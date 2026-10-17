<?php

namespace App\Modules\Identidad\Livewire;

use App\Modules\Identidad\Services\AsignacionService;
use App\Modules\Identidad\Services\JerarquiaService;
use App\Modules\Identidad\Services\UsuarioService;
use App\Support\Navegacion\PaginaLivewire;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Attributes\Validate;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Usuarios (RF04, maqueta 29, ADR-037). Administrador: todo; Soporte: crea estudiantes (y docentes con permiso);
 * Jefe: ve su personal; Coordinador: importa estudiantes de su carrera.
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

    public ?int $carreraCoordina = null;

    public ?int $departamentoJefatura = null;

    public ?int $departamentoDocente = null;

    public ?int $carreraEstudiante = null;

    public ?int $planEstudiante = null;

    public ?int $cicloEstudiante = null;

    public string $carne = '';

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

    /**
     * Si el plan elegido no es de la nueva carrera, se limpia para que elija otro.
     */
    public function updatedCarreraEstudiante(): void
    {
        $plan = $this->opciones['planes']->firstWhere('id', $this->planEstudiante);
        if ($plan === null || (int) $plan->career_id !== $this->carreraEstudiante) {
            $this->planEstudiante = null;
        }
    }

    public function crear(UsuarioService $usuarios): void
    {
        $this->validate();
        $this->validarAsignacion();
        $usuario = $usuarios->crear(auth()->user(), [
            'correo' => $this->correo, 'nombres' => $this->nombres, 'apellidos' => $this->apellidos, 'rol' => $this->rolNuevo,
            'asignacion' => $this->asignacion(),
        ]);

        $this->reset('correo', 'nombres', 'apellidos', 'rolNuevo', 'carreraCoordina', 'departamentoJefatura', 'departamentoDocente',
            'carreraEstudiante', 'planEstudiante', 'cicloEstudiante', 'carne');
        $this->dispatch('cerrar-modal', 'nuevo-usuario');
        $this->dispatch('aviso', tipo: 'exito', mensaje: __('Se creó la cuenta de :correo.', ['correo' => $usuario->institutional_email]));
    }

    /**
     * Solo el formato de los campos de asignación. Que el rol exija su asignación es regla de negocio
     * (UsuarioService / AsignacionService).
     */
    private function validarAsignacion(): void
    {
        $this->validate([
            'carreraCoordina' => 'nullable|integer', 'departamentoJefatura' => 'nullable|integer', 'departamentoDocente' => 'nullable|integer',
            'carreraEstudiante' => 'nullable|integer', 'planEstudiante' => 'nullable|integer',
            'cicloEstudiante' => 'nullable|integer|between:1,'.AsignacionService::CICLO_MAXIMO, 'carne' => 'nullable|string|max:20',
        ], [], [
            'carreraCoordina' => __('carrera que coordina'), 'departamentoJefatura' => __('departamento que dirige'),
            'departamentoDocente' => __('departamento del docente'), 'carreraEstudiante' => __('carrera'),
            'planEstudiante' => __('plan de estudios'), 'cicloEstudiante' => __('ciclo'), 'carne' => __('carné'),
        ]);
    }

    /**
     * Datos de asignación del rol elegido, en el formato de AsignacionService::aplicar(), sin los campos vacíos.
     *
     * @return array<string, mixed>
     */
    private function asignacion(): array
    {
        $datos = match ($this->rolNuevo) {
            'coordinador' => ['carrera' => $this->carreraCoordina],
            'jefe_departamento' => ['departamento' => $this->departamentoJefatura],
            'docente' => ['departamento' => $this->departamentoDocente],
            'estudiante' => ['carrera' => $this->carreraEstudiante, 'plan' => $this->planEstudiante, 'ciclo' => $this->cicloEstudiante, 'carne' => $this->carne],
            default => [],
        };

        return array_filter($datos, fn ($valor) => $valor !== null && $valor !== '');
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

    /**
     * Catálogos de los selectores de asignación.
     *
     * @return array{departamentos: Collection<int, object>, carreras: Collection<int, object>, planes: Collection<int, object>}
     */
    #[Computed]
    public function opciones(): array
    {
        return app(AsignacionService::class)->opciones(auth()->user());
    }

    public function render(UsuarioService $usuarios, JerarquiaService $jerarquia): View
    {
        $actor = auth()->user();

        return $this->pagina('modules.identidad.usuarios', [
            'resumen' => $usuarios->resumen($actor),
            'puedeCrear' => $jerarquia->puedeCrear($actor),
            'rolesCreables' => $jerarquia->rolesAsignables($actor),
            'importa' => $actor->checkPermissionTo('usuarios.importar'),
            'controlTotal' => $jerarquia->controlTotal($actor),
        ]);
    }
}
