<?php

namespace App\Modules\Reportes\Services;

use App\Models\User;
use App\Modules\Academica\Services\PeriodoService;
use App\Modules\Asistencia\Services\AsistenciaService;
use App\Support\Alcance;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Panel de inicio por rol (RF24, ADR-034): un bloque por cada rol del usuario, con datos reales.
 * Debe cargar en menos de 3 s (RNF03): consultas agregadas y acotadas.
 */
class PanelService
{
    public function __construct(private Alcance $alcance) {}

    /**
     * @return array<string, mixed>
     */
    public function estudiante(User $u): array
    {
        $periodo = PeriodoService::activoId();
        $matriculas = DB::table('enrollments')->where('student_id', $u->id)->where('period_id', $periodo)->where('status', 'active');
        $secciones = (clone $matriculas)->pluck('section_id');

        return [
            'pendientes' => DB::table('assessments as a')->join('sections', 'sections.id', '=', 'a.section_id')->join('subjects', 'subjects.id', '=', 'sections.subject_id')
                ->whereIn('a.section_id', $secciones)->where('a.closes_at', '>=', now())->where('a.opens_at', '<=', now()->addDays(14))
                ->whereNotExists(fn ($q) => $q->from('submissions as s')->join('enrollments as e', 'e.id', '=', 's.enrollment_id')->whereColumn('s.assessment_id', 'a.id')
                    ->where('e.student_id', $u->id)->where('s.status', 'submitted'))
                ->whereNotExists(fn ($q) => $q->from('quiz_attempts as q')->join('enrollments as e', 'e.id', '=', 'q.enrollment_id')->whereColumn('q.assessment_id', 'a.id')
                    ->where('e.student_id', $u->id)->where('q.status', '!=', 'in_progress'))
                ->orderBy('a.closes_at')->limit(6)->get(['a.ulid', 'a.title', 'a.assessment_type', 'a.closes_at', 'sections.ulid as seccion', 'subjects.code']),
            'asistencia' => app(AsistenciaService::class)->miAsistencia($u),
            'notas' => DB::table('grades as g')->join('grade_items as i', 'i.id', '=', 'g.grade_item_id')->join('sections', 'sections.id', '=', 'g.section_id')
                ->join('subjects', 'subjects.id', '=', 'sections.subject_id')->whereIn('g.enrollment_id', (clone $matriculas)->pluck('id'))
                ->where('g.status', 'published')->orderByDesc('g.published_at')->limit(5)->get(['i.title', 'g.score', 'subjects.code', 'g.published_at']),
            'clasesVirtuales' => DB::table('video_sessions as v')->join('sections', 'sections.id', '=', 'v.section_id')->join('subjects', 'subjects.id', '=', 'sections.subject_id')
                ->whereIn('v.section_id', $secciones)->where('v.starts_at', '>=', now())->orderBy('v.starts_at')->limit(3)
                ->get(['v.topic', 'v.starts_at', 'v.meet_url', 'subjects.code']),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function docente(User $u): array
    {
        $secciones = DB::table('teaching_assignments')->join('sections', 'sections.id', '=', 'teaching_assignments.section_id')
            ->where('teacher_id', $u->id)->whereNull('ended_at')->where('sections.period_id', PeriodoService::activoId())->pluck('sections.id');
        $dia = (int) now()->dayOfWeekIso;

        return [
            'clasesHoy' => DB::table('section_schedules as h')->join('sections', 'sections.id', '=', 'h.section_id')->join('subjects', 'subjects.id', '=', 'sections.subject_id')
                ->leftJoin('classrooms', 'classrooms.id', '=', 'h.classroom_id')->whereIn('h.section_id', $secciones)->where('h.weekday', $dia)->orderBy('h.start_time')
                ->get(['sections.ulid', 'sections.code as grupo', 'subjects.code', 'subjects.name', 'h.start_time', 'h.end_time', 'classrooms.code as aula',
                    DB::raw("(select s.ulid from attendance_sessions s where s.section_id = sections.id and s.status = 'open' limit 1) as sesion_abierta")]),
            'porCalificar' => DB::table('submissions as s')->join('assessments as a', 'a.id', '=', 's.assessment_id')
                ->leftJoin('grades as g', fn ($j) => $j->on('g.enrollment_id', '=', 's.enrollment_id')->on('g.grade_item_id', '=', 'a.grade_item_id'))
                ->whereIn('s.section_id', $secciones)->where('s.status', 'submitted')->whereNull('g.id')->count()
                + DB::table('quiz_attempts as q')->join('assessments as a', 'a.id', '=', 'q.assessment_id')->whereIn('a.section_id', $secciones)->where('q.status', 'pending_grading')->count(),
            'matricula' => DB::table('enrollments')->whereIn('section_id', $secciones)->where('status', 'active')->count(),
            'secciones' => $secciones->count(),
            'alertas' => DB::table('academic_alerts as a')->join('enrollments as e', 'e.id', '=', 'a.enrollment_id')->join('users as u', 'u.id', '=', 'e.student_id')
                ->join('sections', 'sections.id', '=', 'e.section_id')->join('subjects', 'subjects.id', '=', 'sections.subject_id')
                ->whereIn('e.section_id', $secciones)->whereNull('a.closed_at')->orderByDesc('a.opened_at')->limit(5)
                ->get(['a.alert_type', 'u.first_name', 'u.last_name', 'subjects.code']),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function coordinador(User $u): array
    {
        $periodo = PeriodoService::activoId();
        $secciones = $this->alcance->secciones(DB::table('sections')->where('period_id', $periodo), $u, 'secciones.gestionar')->pluck('sections.id');

        return $this->gestion($secciones) + [
            'pendientes' => [
                'cambios' => $this->alcance->secciones(DB::table('section_change_requests as r')->join('enrollments as e', 'e.id', '=', 'r.enrollment_id')
                    ->where('r.status', 'pending'), $u, 'matricula.gestionar', 'e.section_id')->count(),
                'actas' => DB::table('grade_sheets')->whereIn('section_id', $secciones)->where('status', 'published')->count(),
                'cancelaciones' => DB::table('class_cancellations')->whereIn('section_id', $secciones)->where('status', 'requested')->count(),
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function jefe(User $u): array
    {
        $periodo = PeriodoService::activoId();
        $deps = $this->alcance->departamentos($u);
        $secciones = DB::table('sections')->join('subjects', 'subjects.id', '=', 'sections.subject_id')->where('sections.period_id', $periodo)->whereIn('subjects.department_id', $deps)->pluck('sections.id');

        return $this->gestion($secciones) + [
            'actas' => ['validadas' => DB::table('grade_sheets')->whereIn('section_id', $secciones)->where('status', 'validated')->count(), 'total' => $secciones->count()],
            'auditoria' => DB::table('audit_logs')->whereIn('department_id', $deps)->orderByDesc('occurred_at')->limit(4)->get(['event_type', 'entity_type', 'occurred_at']),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function administrador(User $u): array
    {
        $periodo = DB::table('academic_periods')->where('status', 'active')->first(['id', 'name', 'end_date']);
        $secciones = DB::table('sections')->where('period_id', $periodo?->id)->pluck('id');

        return $this->gestion($secciones) + [
            'periodo' => $periodo,
            'cierres' => ['autorizados' => DB::table('department_closures')->where('period_id', $periodo?->id)->count(), 'departamentos' => DB::table('departments')->count()],
            'usuarios' => ['activos' => DB::table('users')->where('is_active', true)->count(), 'accesosHoy' => DB::table('login_history')->where('occurred_at', '>=', now()->startOfDay())->where('result', 'success')->count()],
            'colas' => DB::table('failed_jobs')->count(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function soporte(User $u): array
    {
        return [
            'solicitudes' => DB::table('device_change_requests')->where('status', 'pending')->count(),
            'rechazosHoy' => DB::table('attendance_scan_attempts')->where('occurred_at', '>=', now()->startOfDay())->where('result', '!=', 'ok')
                ->groupBy('result')->selectRaw('result, count(*) as total')->pluck('total', 'result')->map(fn ($n) => (int) $n)->all(),
            'sinTelefono' => DB::table('student_careers')->where('status', 'active')
                ->whereNotIn('student_id', DB::table('student_devices')->where('status', 'active')->select('student_id'))->count(),
        ];
    }

    /**
     * Indicadores comunes de gestión sobre un conjunto de secciones.
     *
     * @param  Collection<int, mixed>  $secciones
     * @return array<string, mixed>
     */
    private function gestion(Collection $secciones): array
    {
        $asistencia = DB::table('attendance_records as r')->whereIn('r.section_id', $secciones)->selectRaw(AsistenciaService::porcentajeSql().' as p')->value('p');

        return [
            'secciones' => $secciones->count(),
            'matricula' => DB::table('enrollments')->whereIn('section_id', $secciones)->where('status', 'active')->count(),
            'sinDocente' => DB::table('sections')->whereIn('id', $secciones)
                ->whereNotExists(fn ($q) => $q->from('teaching_assignments as t')->whereColumn('t.section_id', 'sections.id')->whereNull('t.ended_at'))->count(),
            'riesgo' => DB::table('academic_alerts as a')->join('enrollments as e', 'e.id', '=', 'a.enrollment_id')->whereIn('e.section_id', $secciones)
                ->whereNull('a.closed_at')->distinct()->count('a.enrollment_id'),
            'asistencia' => $asistencia === null ? null : (float) $asistencia,
        ];
    }
}
