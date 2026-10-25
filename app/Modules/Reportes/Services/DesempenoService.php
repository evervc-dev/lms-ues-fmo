<?php

namespace App\Modules\Reportes\Services;

use App\Models\User;
use App\Modules\Academica\Services\PeriodoService;
use App\Support\Alcance;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Indicadores de desempeño docente (RF33, maqueta 27) del período en curso, para el Jefe (D).
 * Fórmulas provisionales (RF33 tiene la definición pendiente):
 * - Puntualidad: % de sesiones de asistencia abiertas a más tardar 15 min después del inicio de la clase.
 * - Recursos: recursos publicados en sus secciones.
 * - Revisión: horas promedio entre la entrega y su nota.
 * - Notas publicadas: % de actividades con notas publicadas entre las que ya cerraron.
 */
class DesempenoService
{
    public function __construct(private Alcance $alcance) {}

    /**
     * Indicadores de los docentes del alcance en un período (RF33): el elegido, o el activo si no se elige.
     *
     * @return Collection<int, object>
     */
    public function indicadores(User $jefe, ?int $periodoId = null): Collection
    {
        $alcance = $this->alcance->exigir($jefe, 'desempeno-docente.ver');
        $periodo = $periodoId ?? PeriodoService::activoId();

        $docentes = DB::table('teacher_profiles as t')->join('users as u', 'u.id', '=', 't.user_id')->join('departments as d', 'd.id', '=', 't.department_id')
            ->when($alcance !== 'G', fn ($q) => $q->whereIn('t.department_id', $this->alcance->departamentos($jefe)))
            ->whereExists(fn ($q) => $q->from('teaching_assignments as a')->join('sections as s', 's.id', '=', 'a.section_id')
                ->whereColumn('a.teacher_id', 'u.id')->whereNull('a.ended_at')->where('s.period_id', $periodo))
            ->orderBy('u.last_name')->get(['u.id', 'u.first_name', 'u.last_name', 'd.code as departamento']);

        return $docentes->map(function ($d) use ($periodo) {
            $secciones = DB::table('teaching_assignments')->join('sections', 'sections.id', '=', 'teaching_assignments.section_id')
                ->where('teacher_id', $d->id)->whereNull('ended_at')->where('sections.period_id', $periodo)->pluck('sections.id');
            $d->secciones = $secciones->count();
            $d->puntualidad = $this->puntualidad($d->id, $secciones);
            $d->recursos = DB::table('resources')->join('units', 'units.id', '=', 'resources.unit_id')->whereIn('units.section_id', $secciones)->whereNull('resources.deleted_at')->count();
            $horas = DB::table('submissions as s')->join('assessments as a', 'a.id', '=', 's.assessment_id')
                ->join('grades as g', fn ($j) => $j->on('g.enrollment_id', '=', 's.enrollment_id')->on('g.grade_item_id', '=', 'a.grade_item_id'))
                ->whereIn('s.section_id', $secciones)->where('s.status', 'submitted')->limit(500)->get(['s.submitted_at', 'g.created_at'])
                ->map(fn ($r) => max(0, Carbon::parse($r->submitted_at)->diffInHours(Carbon::parse($r->created_at), false)));
            $d->revisionHoras = $horas->isEmpty() ? null : round($horas->avg(), 1);
            $cerradas = DB::table('grade_items as i')->join('assessments as a', 'a.grade_item_id', '=', 'i.id')->whereIn('i.section_id', $secciones)->where('a.closes_at', '<', now());
            $total = (clone $cerradas)->count();
            $d->publicadas = $total ? round(100 * (clone $cerradas)->where('i.is_published', true)->count() / $total) : null;

            return $d;
        });
    }

    /**
     * Períodos que se pueden consultar: el activo y los cerrados, del más reciente al más antiguo.
     *
     * @return Collection<int, object>
     */
    public function periodos(): Collection
    {
        return DB::table('academic_periods')->whereIn('status', ['active', 'closed'])->orderByDesc('start_date')->get(['id', 'name', 'status']);
    }

    /**
     * @param  Collection<int, mixed>  $secciones
     */
    private function puntualidad(int $docente, Collection $secciones): ?float
    {
        $sesiones = DB::table('attendance_sessions as s')->join('section_schedules as h', fn ($j) => $j->on('h.section_id', '=', 's.section_id'))
            ->whereIn('s.section_id', $secciones)->where('s.opened_by', $docente)->whereNotNull('s.opened_at')->limit(1000)
            ->get(['s.id', 's.opened_at', 'h.weekday', 'h.start_time'])
            ->groupBy('id')->map(function ($bloques) {
                $abierta = Carbon::parse($bloques->first()->opened_at)->timezone('America/El_Salvador');
                $bloque = $bloques->firstWhere('weekday', $abierta->dayOfWeekIso);
                if (! $bloque) {
                    return null;
                }
                $inicio = $abierta->copy()->setTimeFromTimeString($bloque->start_time);

                return $abierta->lte($inicio->addMinutes(15));
            })->filter(fn ($v) => $v !== null);

        return $sesiones->isEmpty() ? null : round(100 * $sesiones->filter()->count() / $sesiones->count(), 1);
    }
}
