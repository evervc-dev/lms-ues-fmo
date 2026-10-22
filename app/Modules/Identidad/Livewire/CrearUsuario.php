<?php

namespace App\Modules\Identidad\Livewire;

use App\Modules\Identidad\Livewire\Concerns\ConAsignacion;
use App\Modules\Identidad\Services\JerarquiaService;
use App\Modules\Identidad\Services\UsuarioService;
use App\Support\Navegacion\PaginaLivewire;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Validate;
use Livewire\Component;

/**
 * Crear una cuenta institucional (RF04, maqueta 29, ADR-037). Va en página y no en un modal porque con los
 * campos de asignación del rol pasa de 6 (docs/13 Layout/Layout base.md).
 *
 * Quién puede crear y qué roles puede dar lo decide JerarquiaService: el Administrador todos; Soporte,
 * estudiantes, y docentes solo con el permiso directo `usuarios.crear-docente`.
 */
#[Layout('layouts::app')]
class CrearUsuario extends Component
{
    use ConAsignacion;
    use PaginaLivewire;

    #[Validate('required|email|max:120', as: 'correo')]
    public string $correo = '';

    #[Validate('required|string|max:80', as: 'nombres')]
    public string $nombres = '';

    #[Validate('required|string|max:80', as: 'apellidos')]
    public string $apellidos = '';

    public string $rolNuevo = '';

    public function mount(JerarquiaService $jerarquia): void
    {
        abort_unless($jerarquia->puedeCrear(auth()->user()), 403);

        $this->rolNuevo = $this->rolesCreables()[0] ?? '';
    }

    /** Orden de la lista, del rol más frecuente al menos frecuente. */
    private const ORDEN = ['estudiante', 'docente', 'coordinador', 'jefe_departamento', 'soporte_tecnico', 'administrador'];

    /**
     * Roles que el actor puede dar al crear la cuenta.
     *
     * @return array<int, string>
     */
    #[Computed]
    public function rolesCreables(): array
    {
        return array_values(array_intersect(self::ORDEN, app(JerarquiaService::class)->rolesAsignables(auth()->user())));
    }

    public function crear(UsuarioService $usuarios): void
    {
        $this->validate(['rolNuevo' => ['required', Rule::in($this->rolesCreables())]], [], ['rolNuevo' => __('rol')]);
        $this->validate();
        $this->validate($this->reglasAsignacion(), [], $this->atributosAsignacion());

        $usuario = $usuarios->crear(auth()->user(), [
            'correo' => $this->correo, 'nombres' => $this->nombres, 'apellidos' => $this->apellidos,
            'rol' => $this->rolNuevo, 'asignacion' => $this->asignacionDe($this->rolNuevo),
        ]);

        session()->flash('aviso', ['tipo' => 'exito', 'mensaje' => __('Se creó la cuenta de :correo.', ['correo' => $usuario->institutional_email])]);
        $this->redirectRoute('usuarios.show', ['usuario' => $usuario->id], navigate: true);
    }

    public function render(): View
    {
        return $this->pagina('modules.identidad.crear-usuario');
    }
}
