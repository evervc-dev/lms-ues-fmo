<?php

namespace App\Modules\Identidad\Services;

use App\Models\User;
use App\Support\Alcance;
use App\Support\DbContext;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Gestión de usuarios (RF04). Ver: `usuarios.ver` (Administrador y Soporte, G);
 * crear, desactivar y reactivar: `usuarios.gestionar` (Administrador). Nunca se eliminan.
 */
class UsuarioService
{
    public function __construct(private Alcance $alcance) {}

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

        return [
            'usuario' => $usuario,
            'estudiante' => DB::table('student_careers')->join('careers', 'careers.id', '=', 'student_careers.career_id')
                ->join('study_plans', 'study_plans.id', '=', 'student_careers.study_plan_id')
                ->leftJoin('student_profiles', 'student_profiles.user_id', '=', 'student_careers.student_id')
                ->where('student_careers.student_id', $usuarioId)->where('student_careers.status', 'active')
                ->first(['careers.name as carrera', 'study_plans.name as plan', 'student_careers.current_cycle as ciclo', 'student_profiles.student_code as carne']),
            'secciones' => DB::table('teaching_assignments')->join('sections', 'sections.id', '=', 'teaching_assignments.section_id')
                ->join('subjects', 'subjects.id', '=', 'sections.subject_id')->join('academic_periods', 'academic_periods.id', '=', 'sections.period_id')
                ->where('teacher_id', $usuarioId)->whereNull('ended_at')->where('academic_periods.status', 'active')
                ->orderBy('subjects.code')->get(['subjects.code', 'subjects.name', 'sections.code as grupo', 'teaching_assignments.is_responsible']),
            'coordina' => DB::table('career_coordinators')->join('careers', 'careers.id', '=', 'career_coordinators.career_id')
                ->where('user_id', $usuarioId)->whereNull('valid_to')->pluck('careers.name')->all(),
            'dirige' => DB::table('department_heads')->join('departments', 'departments.id', '=', 'department_heads.department_id')
                ->where('user_id', $usuarioId)->whereNull('valid_to')->pluck('departments.name')->all(),
            'dispositivo' => DB::table('student_devices')->where('student_id', $usuarioId)->where('status', 'active')->first(['created_at', 'last_used_at']),
            'accesos' => DB::table('login_history')->where('user_id', $usuarioId)->orderByDesc('occurred_at')->limit(10)
                ->get(['occurred_at', 'ip_address', 'result', 'failure_reason']),
        ];
    }

    /**
     * @param  array{correo: string, nombres: string, apellidos: string, rol: string}  $datos
     */
    public function crear(User $actor, array $datos): User
    {
        $this->alcance->exigir($actor, 'usuarios.gestionar');
        $correo = mb_strtolower(trim($datos['correo']));

        if (! str_ends_with($correo, '@ues.edu.sv')) {
            throw ValidationException::withMessages(['correo' => __('Solo se aceptan correos institucionales @ues.edu.sv.')]);
        }
        if (User::query()->whereRaw('lower(institutional_email) = ?', [$correo])->exists()) {
            throw ValidationException::withMessages(['correo' => __('Ya existe un usuario con ese correo.')]);
        }

        return DbContext::run(function () use ($correo, $datos) {
            $usuario = User::query()->create([
                'institutional_email' => $correo, 'first_name' => trim($datos['nombres']), 'last_name' => trim($datos['apellidos']), 'is_active' => true,
            ]);
            $usuario->assignRole($datos['rol']);

            return $usuario;
        }, 'user.created');
    }

    public function desactivar(User $actor, int $usuarioId, string $motivo): void
    {
        $this->alcance->exigir($actor, 'usuarios.gestionar');
        if ($usuarioId === $actor->id) {
            throw ValidationException::withMessages(['motivo' => __('No puede desactivar su propia cuenta.')]);
        }
        if ($this->esUltimoAdministrador($usuarioId)) {
            throw ValidationException::withMessages(['motivo' => __('Es el último Administrador activo: asigne el rol a otra persona antes de desactivarlo.')]);
        }

        DbContext::run(fn () => User::query()->whereKey($usuarioId)->update([
            'is_active' => false, 'deactivated_at' => now(), 'deactivated_by' => $actor->id,
        ]), 'user.deactivated', $motivo);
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
        $this->alcance->exigir($actor, 'usuarios.gestionar');

        DbContext::run(fn () => User::query()->whereKey($usuarioId)->update([
            'is_active' => true, 'deactivated_at' => null, 'deactivated_by' => null,
        ]), 'user.reactivated');
    }
}
