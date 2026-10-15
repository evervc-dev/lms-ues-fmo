<?php

namespace App\Modules\Identidad\Services;

use App\Models\User;
use App\Support\Alcance;
use App\Support\DbContext;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Gestión de usuarios (RF04). Ver: `usuarios.ver` (Administrador y Soporte, G);
 * crear, editar datos y roles, desactivar y reactivar: `usuarios.gestionar` con alcance G (Administrador). Nunca se eliminan.
 * Los roles con ámbito van atados a su asignación (AsignacionService).
 */
class UsuarioService
{
    public function __construct(private Alcance $alcance, private AsignacionService $asignaciones) {}

    /**
     * @param  array{buscar?: string, rol?: string, estado?: string}  $filtros
     */
    public function listar(User $actor, array $filtros, int $porPagina = 20): LengthAwarePaginator
    {
        $this->alcance->exigir($actor, 'usuarios.ver');
        $buscar = mb_strtolower(trim($filtros['buscar'] ?? ''));

        return User::query()->with('roles')
            ->when($buscar !== '', fn ($q) => $q->where(fn ($q) => $q->whereRaw('lower(institutional_email) like ?', ["%{$buscar}%"])
                ->orWhereRaw("lower(first_name || ' ' || last_name) like ?", ["%{$buscar}%"])))
            ->when($filtros['rol'] ?? null, fn ($q, $rol) => $q->role($rol))
            ->when(($filtros['estado'] ?? '') === 'activos', fn ($q) => $q->where('is_active', true))
            ->when(($filtros['estado'] ?? '') === 'inactivos', fn ($q) => $q->where('is_active', false))
            ->orderBy('last_name')->orderBy('first_name')
            ->paginate($porPagina);
    }

    /**
     * @return array{total: int, activos: int, porRol: array<string, int>}
     */
    public function resumen(User $actor): array
    {
        $this->alcance->exigir($actor, 'usuarios.ver');

        return [
            'total' => User::query()->count(),
            'activos' => User::query()->where('is_active', true)->count(),
            'porRol' => DB::table('model_has_roles')->join('roles', 'roles.id', '=', 'model_has_roles.role_id')
                ->groupBy('roles.name')->selectRaw('roles.name as rol, count(*) as total')->pluck('total', 'rol')->map(fn ($n) => (int) $n)->all(),
        ];
    }

    /**
     * Ficha del usuario: roles, asignaciones vigentes, perfil académico, dispositivo y últimos accesos.
     *
     * @return array<string, mixed>
     */
    public function ficha(User $actor, int $usuarioId): array
    {
        $this->alcance->exigir($actor, 'usuarios.ver');
        $usuario = User::query()->with('roles')->findOrFail($usuarioId);
        $vigentes = $this->asignaciones->vigentes($usuarioId);
        $departamento = fn (?int $id): ?string => $id === null ? null : DB::table('departments')->where('id', $id)->value('name');

        return [
            'usuario' => $usuario,
            'rolesActuales' => $usuario->roles->pluck('name')->all(),
            'esEmergencia' => (bool) $usuario->is_emergency,
            'asignacion' => $vigentes,
            'docenteEn' => $departamento($vigentes['departamentoDocente']),
            'estudiante' => DB::table('student_careers')->join('careers', 'careers.id', '=', 'student_careers.career_id')
                ->join('study_plans', 'study_plans.id', '=', 'student_careers.study_plan_id')
                ->leftJoin('student_profiles', 'student_profiles.user_id', '=', 'student_careers.student_id')
                ->where('student_careers.student_id', $usuarioId)->where('student_careers.status', 'active')
                ->first(['careers.name as carrera', 'study_plans.name as plan', 'student_careers.current_cycle as ciclo', 'student_profiles.student_code as carne']),
            'secciones' => DB::table('teaching_assignments')->join('sections', 'sections.id', '=', 'teaching_assignments.section_id')
                ->join('subjects', 'subjects.id', '=', 'sections.subject_id')->join('academic_periods', 'academic_periods.id', '=', 'sections.period_id')
                ->where('teacher_id', $usuarioId)->whereNull('ended_at')->where('academic_periods.status', 'active')
                ->orderBy('subjects.code')->get(['subjects.code', 'subjects.name', 'sections.code as grupo', 'teaching_assignments.is_responsible']),
            'coordina' => array_filter([$vigentes['carreraCoordina'] === null ? null : DB::table('careers')->where('id', $vigentes['carreraCoordina'])->value('name')]),
            'dirige' => array_filter([$departamento($vigentes['departamentoJefatura'])]),
            'dispositivo' => DB::table('student_devices')->where('student_id', $usuarioId)->where('status', 'active')->first(['created_at', 'last_used_at']),
            'accesos' => DB::table('login_history')->where('user_id', $usuarioId)->orderByDesc('occurred_at')->limit(10)
                ->get(['occurred_at', 'ip_address', 'result', 'failure_reason']),
        ];
    }

    /**
     * Crea la cuenta con su rol y, si el rol la requiere, su asignación, en la misma transacción.
     *
     * @param  array{correo: string, nombres: string, apellidos: string, rol: string, asignacion?: array<string, mixed>}  $datos
     */
    public function crear(User $actor, array $datos): User
    {
        $this->exigirGlobal($actor);
        $correo = mb_strtolower(trim($datos['correo']));
        $rol = $datos['rol'];
        $asignacion = $datos['asignacion'] ?? [];

        if (! str_ends_with($correo, '@ues.edu.sv')) {
            throw ValidationException::withMessages(['correo' => __('Solo se aceptan correos institucionales @ues.edu.sv.')]);
        }
        if (User::query()->whereRaw('lower(institutional_email) = ?', [$correo])->exists()) {
            throw ValidationException::withMessages(['correo' => __('Ya existe un usuario con ese correo.')]);
        }
        if (! in_array($rol, RolService::ROLES, true)) {
            throw ValidationException::withMessages(['rol' => __('El rol elegido no existe.')]);
        }
        if (in_array($rol, AsignacionService::ROLES_CON_ASIGNACION, true) && ($asignacion === [] || ! $this->asignaciones->datosCompletos($rol, $asignacion))) {
            throw ValidationException::withMessages(['asignacion' => __('El rol :rol requiere su asignación.', ['rol' => __('roles.'.$rol)])]);
        }

        return DbContext::run(function () use ($actor, $correo, $datos, $rol, $asignacion) {
            $usuario = User::query()->create([
                'institutional_email' => $correo, 'first_name' => trim($datos['nombres']), 'last_name' => trim($datos['apellidos']), 'is_active' => true,
            ]);
            $usuario->assignRole($rol);
            $this->escribirAsignacion($actor, $usuario->id, $rol, $asignacion, 'asignacion');

            return $usuario;
        }, 'user.created');
    }

    /**
     * Edita nombres y apellidos. El correo institucional no se edita.
     *
     * @param  array{nombres: string, apellidos: string}  $datos
     */
    public function actualizarDatos(User $actor, int $usuarioId, array $datos): void
    {
        $this->exigirGlobal($actor);
        User::query()->findOrFail($usuarioId);
        $nombres = trim($datos['nombres']);
        $apellidos = trim($datos['apellidos']);

        $errores = array_filter([
            'nombres' => $nombres === '' ? __('Ingrese los nombres.') : null,
            'apellidos' => $apellidos === '' ? __('Ingrese los apellidos.') : null,
        ]);
        if ($errores !== []) {
            throw ValidationException::withMessages($errores);
        }

        DbContext::run(fn () => User::query()->whereKey($usuarioId)->update([
            'first_name' => $nombres, 'last_name' => $apellidos,
        ]), 'user.updated');
    }

    /**
     * Cambia los roles del usuario. Cada rol nuevo con ámbito necesita su asignación (o tenerla vigente);
     * al quitar coordinador o jefe se cierran sus vigencias. Los perfiles docente y de estudiante se conservan.
     * Nadie cambia sus propios roles. No se quita Docente con secciones vigentes ni Estudiante con matrículas activas.
     * Los errores de campo de una asignación usan la clave `asignaciones.<rol>.<campo>`.
     *
     * @param  array<int, string>  $roles
     * @param  array<string, array<string, mixed>>  $asignaciones  Datos de AsignacionService::aplicar() indexados por rol.
     */
    public function cambiarRoles(User $actor, int $usuarioId, array $roles, array $asignaciones = []): void
    {
        $this->exigirGlobal($actor);
        $usuario = User::query()->with('roles')->findOrFail($usuarioId);
        if ($usuarioId === $actor->id) {
            throw ValidationException::withMessages(['roles' => __('No puede modificar sus propios roles; pídaselo a otro Administrador.')]);
        }
        $roles = array_values(array_unique(array_map('strval', $roles)));

        if ($roles === []) {
            throw ValidationException::withMessages(['roles' => __('El usuario debe tener al menos un rol.')]);
        }
        if (array_diff($roles, RolService::ROLES) !== []) {
            throw ValidationException::withMessages(['roles' => __('Uno de los roles elegidos no existe.')]);
        }
        if ($usuario->is_emergency) {
            throw ValidationException::withMessages(['roles' => __('La cuenta de emergencia no admite cambios de roles.')]);
        }

        $actuales = $usuario->roles->pluck('name')->all();
        $quitados = array_values(array_diff($actuales, $roles));
        $nuevos = array_values(array_diff($roles, $actuales));

        if (in_array('administrador', $quitados, true) && $this->esUltimoAdministrador($usuarioId)) {
            throw ValidationException::withMessages(['roles' => __('Es el último Administrador activo: asigne el rol a otra persona antes de quitárselo.')]);
        }
        $this->exigirSinDependencias($usuarioId, $quitados);

        $faltantes = [];
        foreach ($nuevos as $rol) {
            if (! $this->asignaciones->datosCompletos($rol, $asignaciones[$rol] ?? []) && $this->asignaciones->faltaAsignacion($usuarioId, $rol)) {
                $faltantes["asignaciones.{$rol}"] = __('El rol :rol requiere su asignación.', ['rol' => __('roles.'.$rol)]);
            }
        }
        if ($faltantes !== []) {
            throw ValidationException::withMessages($faltantes);
        }

        DbContext::run(function () use ($actor, $usuario, $roles, $quitados, $nuevos, $asignaciones) {
            if ($quitados !== []) {
                $usuario->removeRole($quitados);
            }
            if ($nuevos !== []) {
                $usuario->assignRole($nuevos);
            }
            foreach ($quitados as $rol) {
                $this->asignaciones->cerrarPorRol($actor, $usuario->id, $rol);
            }
            foreach ($roles as $rol) {
                if (! empty($asignaciones[$rol])) {
                    $this->escribirAsignacion($actor, $usuario->id, $rol, $asignaciones[$rol], "asignaciones.{$rol}");
                }
            }
        }, 'user.roles_changed');
    }

    /**
     * No se quita Docente con secciones vigentes en períodos no cerrados, ni Estudiante con matrículas activas.
     *
     * @param  array<int, string>  $quitados
     */
    private function exigirSinDependencias(int $usuarioId, array $quitados): void
    {
        if (in_array('docente', $quitados, true)) {
            $secciones = DB::table('teaching_assignments')->join('sections', 'sections.id', '=', 'teaching_assignments.section_id')
                ->join('subjects', 'subjects.id', '=', 'sections.subject_id')->join('academic_periods', 'academic_periods.id', '=', 'sections.period_id')
                ->where('teaching_assignments.teacher_id', $usuarioId)->whereNull('teaching_assignments.ended_at')
                ->where('academic_periods.status', '!=', 'closed')
                ->orderBy('subjects.code')->orderBy('sections.code')
                ->get(['subjects.code', 'sections.code as grupo'])->map(fn ($s) => $s->code.' · '.$s->grupo);

            if ($secciones->isNotEmpty()) {
                throw ValidationException::withMessages(['roles' => __('Tiene secciones asignadas en el período (:secciones). Reasígnelas en Carga académica antes de quitar el rol Docente.', ['secciones' => $secciones->implode(', ')])]);
            }
        }

        if (in_array('estudiante', $quitados, true)
            && DB::table('enrollments')->join('academic_periods', 'academic_periods.id', '=', 'enrollments.period_id')
                ->where('enrollments.student_id', $usuarioId)->where('enrollments.status', 'active')
                ->where('academic_periods.status', '!=', 'closed')->exists()) {
            throw ValidationException::withMessages(['roles' => __('Tiene matrículas activas. Retírelas antes de quitar el rol Estudiante.')]);
        }
    }

    /**
     * Escribe la asignación y antepone el prefijo a las claves de sus errores de campo
     * (p. ej. `asignaciones.estudiante.carne` o `asignacion.carne`).
     *
     * @param  array<string, mixed>  $datos
     */
    private function escribirAsignacion(User $actor, int $usuarioId, string $rol, array $datos, string $prefijo): void
    {
        try {
            $this->asignaciones->escribir($actor, $usuarioId, $rol, $datos);
        } catch (ValidationException $e) {
            $errores = [];
            foreach ($e->errors() as $campo => $mensajes) {
                $errores["{$prefijo}.{$campo}"] = $mensajes;
            }

            throw ValidationException::withMessages($errores);
        }
    }

    /**
     * Toda escritura de usuarios exige `usuarios.gestionar` con alcance G.
     *
     * @throws AuthorizationException
     */
    private function exigirGlobal(User $actor): void
    {
        if ($this->alcance->exigir($actor, 'usuarios.gestionar') !== 'G') {
            throw new AuthorizationException(__('No tiene permiso para realizar esta acción.'));
        }
    }

    /**
     * Desactiva la cuenta y cierra sus sesiones abiertas (driver de sesión database) en la misma transacción.
     */
    public function desactivar(User $actor, int $usuarioId, string $motivo): void
    {
        $this->exigirGlobal($actor);
        if ($usuarioId === $actor->id) {
            throw ValidationException::withMessages(['motivo' => __('No puede desactivar su propia cuenta.')]);
        }
        if ($this->esUltimoAdministrador($usuarioId)) {
            throw ValidationException::withMessages(['motivo' => __('Es el último Administrador activo: asigne el rol a otra persona antes de desactivarlo.')]);
        }

        DbContext::run(function () use ($actor, $usuarioId) {
            User::query()->whereKey($usuarioId)->update([
                'is_active' => false, 'deactivated_at' => now(), 'deactivated_by' => $actor->id,
            ]);
            DB::table('sessions')->where('user_id', $usuarioId)->delete();
        }, 'user.deactivated', $motivo);
    }

    /**
     * CP-RF03-03: el sistema nunca se queda sin un Administrador activo.
     */
    public function esUltimoAdministrador(int $usuarioId): bool
    {
        $administradores = User::role('administrador')->where('is_active', true)->pluck('id');

        return $administradores->contains($usuarioId) && $administradores->count() === 1;
    }

    public function reactivar(User $actor, int $usuarioId): void
    {
        $this->exigirGlobal($actor);

        DbContext::run(fn () => User::query()->whereKey($usuarioId)->update([
            'is_active' => true, 'deactivated_at' => null, 'deactivated_by' => null,
        ]), 'user.reactivated');
    }
}
