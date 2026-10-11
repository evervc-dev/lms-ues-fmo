<?php

namespace App\Modules\Identidad\Services;

use App\Models\User;
use App\Support\DbContext;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Mi perfil (docs/13 Layout/Layout base.md): datos de solo lectura, preferencias de aviso por correo
 * (RF23) y sesiones abiertas (RNF01). To do sobre lo propio (alcance P).
 */
class PerfilService
{
    /**
     * @return array<string, mixed>
     */
    public function datos(User $usuario): array
    {
        return [
            'estudiante' => DB::table('student_careers')->join('careers', 'careers.id', '=', 'student_careers.career_id')
                ->join('study_plans', 'study_plans.id', '=', 'student_careers.study_plan_id')
                ->leftJoin('student_profiles', 'student_profiles.user_id', '=', 'student_careers.student_id')
                ->where('student_careers.student_id', $usuario->id)->where('student_careers.status', 'active')
                ->first(['careers.name as carrera', 'study_plans.name as plan', 'student_careers.current_cycle as ciclo', 'student_profiles.student_code as carne']),
            'departamento' => DB::table('teacher_profiles')->join('departments', 'departments.id', '=', 'teacher_profiles.department_id')
                ->where('user_id', $usuario->id)->value('departments.name'),
            'coordina' => DB::table('career_coordinators')->join('careers', 'careers.id', '=', 'career_coordinators.career_id')
                ->where('user_id', $usuario->id)->whereNull('valid_to')->pluck('careers.name')->all(),
            'dirige' => DB::table('department_heads')->join('departments', 'departments.id', '=', 'department_heads.department_id')
                ->where('user_id', $usuario->id)->whereNull('valid_to')->pluck('departments.name')->all(),
        ];
    }

    /**
     * @return Collection<int, object{codigo: string, descripcion: string, correo: bool}>
     */
    public function preferencias(User $usuario): Collection
    {
        $apagados = DB::table('notification_preferences')->where('user_id', $usuario->id)->where('mail_enabled', false)->pluck('event_code')->all();

        return DB::table('notification_events')->orderBy('code')->get(['code', 'description'])
            ->map(fn ($e) => (object) ['codigo' => $e->code, 'descripcion' => $e->description, 'correo' => ! in_array($e->code, $apagados, true)]);
    }

    public function alternarCorreo(User $usuario, string $evento): bool
    {
        $usuario->checkPermissionTo('notificaciones.preferencias') || abort(403);
        abort_unless(DB::table('notification_events')->where('code', $evento)->exists(), 404);

        $actual = DB::table('notification_preferences')->where('user_id', $usuario->id)->where('event_code', $evento)->value('mail_enabled');
        $nuevo = $actual === null ? false : ! (bool) $actual;
        DbContext::run(fn () => DB::table('notification_preferences')->updateOrInsert(['user_id' => $usuario->id, 'event_code' => $evento], ['mail_enabled' => $nuevo]));

        return $nuevo;
    }

    /**
     * Sesiones abiertas (driver «database») y últimos accesos.
     *
     * @return array{sesiones: Collection<int, object>, accesos: Collection<int, object>, disponible: bool}
     */
    public function sesiones(User $usuario): array
    {
        $disponible = config('session.driver') === 'database';

        return [
            'disponible' => $disponible,
            'sesiones' => $disponible ? DB::table('sessions')->where('user_id', $usuario->id)->orderByDesc('last_activity')->get(['id', 'ip_address', 'user_agent', 'last_activity']) : collect(),
            'accesos' => DB::table('login_history')->where('user_id', $usuario->id)->orderByDesc('occurred_at')->limit(10)->get(['occurred_at', 'ip_address', 'user_agent', 'result']),
        ];
    }

    public function cerrarOtrasSesiones(User $usuario, string $sesionActual): int
    {
        $usuario->checkPermissionTo('perfil.sesiones.cerrar') || abort(403);

        return DB::table('sessions')->where('user_id', $usuario->id)->where('id', '!=', $sesionActual)->delete();
    }

    /**
     * @return array{activo: object|null, solicitud: object|null}
     */
    public function dispositivo(User $usuario): array
    {
        return [
            'activo' => DB::table('student_devices')->where('student_id', $usuario->id)->where('status', 'active')->first(['created_at', 'last_used_at']),
            'solicitud' => DB::table('device_change_requests')->where('student_id', $usuario->id)->orderByDesc('created_at')->first(['status', 'reason', 'created_at', 'resolved_at']),
        ];
    }
}
