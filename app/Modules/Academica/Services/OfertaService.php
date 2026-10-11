<?php

namespace App\Modules\Academica\Services;

use App\Models\User;
use App\Support\Alcance;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Estadísticas de oferta académica (RF10): inscritos, aprobados y reprobados por asignatura, y una
 * propuesta de grupos para el próximo período.
 *
 * Fórmula PROVISIONAL (el RF10 la tiene pendiente): demanda = reprobados de la materia + aprobados de
 * su prerrequisito en el último período cerrado; grupos = ⌈demanda ÷ 40⌉.
 */
class OfertaService
{
    public const CUPO_REFERENCIA = 40;

    public function __construct(private Alcance $alcance) {}

    /**
     * @return array{filas: Collection<int, object>, cerrado: ?string, totales: array<string, int>}
     */
    public function estadisticas(User $actor): array
    {
        $alcance = $this->alcance->exigir($actor, 'oferta.estadisticas.ver');
        $activo = PeriodoService::activoId();
        $cerrado = DB::table('academic_periods')->where('status', 'closed')->orderByDesc('end_date')->first(['id', 'name']);

        $asignaturas = DB::table('subjects')->where('is_active', true)
            ->when($alcance === 'D', fn ($q) => $q->whereIn('department_id', $this->alcance->departamentos($actor)))
            ->when($alcance === 'C', fn ($q) => $q->whereIn('id', DB::table('career_subjects')->join('study_plans', 'study_plans.id', '=', 'career_subjects.study_plan_id')
                ->whereIn('study_plans.career_id', $this->alcance->carreras($actor))->select('career_subjects.subject_id')))
            ->orderBy('code')->get(['id', 'code', 'name']);
        $ids = $asignaturas->pluck('id')->all();

        $inscritos = DB::table('enrollments')->where('period_id', $activo)->where('status', 'active')->whereIn('subject_id', $ids)
            ->groupBy('subject_id')->selectRaw('subject_id, count(*) as total')->pluck('total', 'subject_id');
        $resultados = $cerrado ? DB::table('enrollment_results')->join('enrollments', 'enrollments.id', '=', 'enrollment_results.enrollment_id')
            ->where('enrollments.period_id', $cerrado->id)->groupBy('enrollments.subject_id', 'enrollment_results.result')
            ->get(['enrollments.subject_id', 'enrollment_results.result', DB::raw('count(*) as n')])->groupBy('subject_id') : collect();
        $prerrequisitos = DB::table('subject_prerequisites')->whereIn('subject_id', $ids)->get()->groupBy('subject_id');

        $aprobados = fn (int $id) => (int) ($resultados[$id] ?? collect())->firstWhere('result', 'passed')?->n;
        $filas = $asignaturas->map(function ($a) use ($inscritos, $resultados, $prerrequisitos, $aprobados) {
            $a->inscritos = (int) ($inscritos[$a->id] ?? 0);
            $a->aprobados = $aprobados($a->id);
            $a->reprobados = (int) ($resultados[$a->id] ?? collect())->firstWhere('result', 'failed')?->n;
            $a->demanda = $a->reprobados + ($prerrequisitos[$a->id] ?? collect())->sum(fn ($p) => $aprobados((int) $p->prerequisite_id));
            $a->grupos = (int) ceil($a->demanda / self::CUPO_REFERENCIA);

            return $a;
        });

        return [
            'filas' => $filas,
            'cerrado' => $cerrado?->name,
            'totales' => ['inscritos' => $filas->sum('inscritos'), 'aprobados' => $filas->sum('aprobados'), 'reprobados' => $filas->sum('reprobados'), 'grupos' => $filas->sum('grupos')],
        ];
    }
}
