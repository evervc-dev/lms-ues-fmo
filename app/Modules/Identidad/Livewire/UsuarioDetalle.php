<?php

namespace App\Modules\Identidad\Livewire;

use App\Modules\Identidad\Services\AsignacionService;
use App\Modules\Identidad\Services\JerarquiaService;
use App\Modules\Identidad\Services\RolService;
use App\Modules\Identidad\Services\UsuarioService;
use App\Support\Navegacion\PaginaLivewire;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Detalle de usuario (RF04): roles, asignaciones vigentes, dispositivo y últimos accesos.
 * Qué edita cada rol lo decide JerarquiaService (ADR-037): el Administrador todo; Soporte, cuentas de estudiantes
 * (y docentes con permiso); el Jefe, los roles Docente y Coordinador de su departamento.
 */
#[Layout('layouts::app')]
class UsuarioDetalle extends Component
{
    use PaginaLivewire;

    #[Locked]
    public int $usuarioId;

    public string $nombres = '';

    public string $apellidos = '';

    /** @var array<int, string> */
    public array $roles = [];

    public ?int $carreraCoordina = null;

    public ?int $departamentoJefatura = null;

    public ?int $departamentoDocente = null;

    public ?int $carreraEstudiante = null;

    public ?int $planEstudiante = null;

    public ?int $cicloEstudiante = null;

    public string $carne = '';

    /** El carné ya existe y no se puede modificar. */
    #[Locked]
    public bool $carneFijo = false;

    public function mount(int $usuario, UsuarioService $usuarios): void
    {
        $this->usuarioId = $usuario;
        $this->precargar($usuarios);
    }

    public function editarDatos(UsuarioService $usuarios): void
    {
        $this->resetValidation();
        $this->precargar($usuarios);
        $this->dispatch('abrir-modal', 'editar-datos');
    }

    public function guardarDatos(UsuarioService $usuarios): void
    {
        $this->validate([
            'nombres' => 'required|string|max:80',
            'apellidos' => 'required|string|max:80',
        ], [], ['nombres' => __('nombres'), 'apellidos' => __('apellidos')]);

        $usuarios->actualizarDatos(auth()->user(), $this->usuarioId, ['nombres' => $this->nombres, 'apellidos' => $this->apellidos]);

        $this->dispatch('cerrar-modal', 'editar-datos');
        $this->dispatch('aviso', tipo: 'exito', mensaje: __('Se actualizaron los datos del usuario.'));
    }

    public function editarRoles(UsuarioService $usuarios): void
    {
        $this->resetValidation();
        $this->precargar($usuarios);
        $this->dispatch('abrir-modal', 'editar-roles');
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

    public function guardarRoles(UsuarioService $usuarios): void
    {
        $this->validate($this->reglasRoles(), [], $this->atributos());

        $usuarios->cambiarRoles(auth()->user(), $this->usuarioId, $this->roles, $this->asignaciones());

        $this->dispatch('cerrar-modal', 'editar-roles');
        $this->dispatch('aviso', tipo: 'exito', mensaje: __('Se actualizaron los roles y las asignaciones.'));
    }

    /**
     * El Administrador concede o retira a un Soporte el permiso de crear docentes (ADR-037).
     */
    public function permitirCrearDocentes(bool $permitir, UsuarioService $usuarios): void
    {
        $usuarios->permitirCrearDocentes(auth()->user(), $this->usuarioId, $permitir);
        $this->dispatch('aviso', tipo: 'exito', mensaje: $permitir ? __('Ahora puede crear docentes.') : __('Ya no puede crear docentes.'));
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
        $ficha = $usuarios->ficha($actor, $this->usuarioId);

        return $this->pagina('modules.identidad.usuario-detalle', $ficha + [
            'editaDatos' => $jerarquia->puedeEditarDatos($actor, $ficha['usuario']),
            'cambiaRoles' => $jerarquia->puedeCambiarRoles($actor, $ficha['usuario']),
            'esPropio' => $this->usuarioId === $actor->id,
            'rolesDisponibles' => RolService::ROLES,
            'rolesAsignables' => $jerarquia->rolesAsignables($actor),
            'concedeCrearDocente' => $jerarquia->controlTotal($actor) && $ficha['usuario']->hasRole('soporte_tecnico'),
            'creaDocentes' => $ficha['usuario']->hasDirectPermission(JerarquiaService::PERMISO_CREAR_DOCENTE),
        ], titulo: $ficha['usuario']->fullName());
    }

    /**
     * Solo formato. Que cada rol exija su asignación es regla de negocio (UsuarioService::cambiarRoles()).
     *
     * @return array<string, mixed>
     */
    private function reglasRoles(): array
    {
        return [
            'roles' => 'required|array|min:1',
            'roles.*' => ['string', Rule::in(RolService::ROLES)],
            'carreraCoordina' => 'nullable|integer',
            'departamentoJefatura' => 'nullable|integer',
            'departamentoDocente' => 'nullable|integer',
            'carreraEstudiante' => 'nullable|integer',
            'planEstudiante' => 'nullable|integer',
            'cicloEstudiante' => 'nullable|integer|between:1,'.AsignacionService::CICLO_MAXIMO,
            'carne' => 'nullable|string|max:20',
        ];
    }

    /**
     * Datos de asignación por rol marcado, en el formato de AsignacionService::aplicar(), sin los campos
     * vacíos ni los roles sin datos.
     *
     * @return array<string, array<string, mixed>>
     */
    private function asignaciones(): array
    {
        $datos = [
            'coordinador' => ['carrera' => $this->carreraCoordina],
            'jefe_departamento' => ['departamento' => $this->departamentoJefatura],
            'docente' => ['departamento' => $this->departamentoDocente],
            'estudiante' => ['carrera' => $this->carreraEstudiante, 'plan' => $this->planEstudiante, 'ciclo' => $this->cicloEstudiante, 'carne' => $this->carneFijo ? null : $this->carne],
        ];

        // Solo los roles que el actor asigna: las asignaciones de los demás no se tocan.
        $asignables = app(JerarquiaService::class)->rolesAsignables(auth()->user());
        $marcados = array_intersect_key($datos, array_flip(array_intersect($this->roles, $asignables)));
        $marcados = array_map(fn (array $campos) => array_filter($campos, fn ($valor) => $valor !== null && $valor !== ''), $marcados);

        return array_filter($marcados);
    }

    /**
     * @return array<string, string>
     */
    private function atributos(): array
    {
        return [
            'roles' => __('roles'),
            'carreraCoordina' => __('carrera que coordina'),
            'departamentoJefatura' => __('departamento que dirige'),
            'departamentoDocente' => __('departamento del docente'),
            'carreraEstudiante' => __('carrera'),
            'planEstudiante' => __('plan de estudios'),
            'cicloEstudiante' => __('ciclo'),
            'carne' => __('carné'),
        ];
    }

    private function precargar(UsuarioService $usuarios): void
    {
        $ficha = $usuarios->ficha(auth()->user(), $this->usuarioId);
        $asignacion = $ficha['asignacion'];

        $this->nombres = (string) $ficha['usuario']->first_name;
        $this->apellidos = (string) $ficha['usuario']->last_name;
        $this->roles = $ficha['rolesActuales'];
        $this->carreraCoordina = $asignacion['carreraCoordina'];
        $this->departamentoJefatura = $asignacion['departamentoJefatura'];
        $this->departamentoDocente = $asignacion['departamentoDocente'];
        $this->carreraEstudiante = $asignacion['carreraEstudiante'];
        $this->planEstudiante = $asignacion['planEstudiante'];
        $this->cicloEstudiante = $asignacion['cicloEstudiante'];
        $this->carne = (string) ($asignacion['carne'] ?? '');
        $this->carneFijo = $asignacion['carne'] !== null;
    }
}
