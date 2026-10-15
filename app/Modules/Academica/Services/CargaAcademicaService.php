<?php

namespace App\Modules\Academica\Services;

use App\Models\User;
use App\Support\Alcance;
use App\Support\DbContext;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Carga académica (RF08, maquetas 23 y 24): secciones del período con horario, aula y docentes.
 * Coordinador (C, su carrera) y Administrador (G). Se rechazan los choques de aula y de docente.
 */
class CargaAcademicaService
{
    private const DIAS = [1 => 'Lun', 2 => 'Mar', 3 => 'Mié', 4 => 'Jue', 5 => 'Vie', 6 => 'Sáb', 7 => 'Dom'];

    public function __construct(private Alcance $alcance, private HorarioService $horarios) {}

    /**
     * @param  array{buscar?: string, ciclo?: string, estado?: string}  $filtros
     * @return Collection<int, object>
     */
    public function secciones(User $actor, ?int $periodoId, array $filtros = []): Collection
    {
        $consulta = DB::table('sections')->join('subjects', 'subjects.id', '=', 'sections.subject_id')
            ->leftJoin('career_subjects', 'career_subjects.subject_id', '=', 'subjects.id')
            ->where('sections.period_id', $periodoId)
            ->select('sections.id', 'sections.ulid', 'sections.code as grupo', 'sections.max_capacity', 'sections.min_capacity', 'subjects.id as subject_id',
                'subjects.code', 'subjects.name', DB::raw('min(career_subjects.cycle) as ciclo'),
                DB::raw("(select count(*) from enrollments e where e.section_id = sections.id and e.status = 'active') as inscritos"))
            ->groupBy('sections.id', 'sections.ulid', 'sections.code', 'sections.max_capacity', 'sections.min_capacity', 'subjects.id', 'subjects.code', 'subjects.name')
            ->orderBy('subjects.code')->orderBy('sections.code');
        $buscar = mb_strtolower(trim($filtros['buscar'] ?? ''));
        $consulta->when($buscar !== '', fn ($q) => $q->where(fn ($q) => $q->whereRaw('lower(subjects.code) like ?', ["%{$buscar}%"])->orWhereRaw('lower(subjects.name) like ?', ["%{$buscar}%"])));
        $consulta->when($filtros['ciclo'] ?? null, fn ($q, $c) => $q->havingRaw('min(career_subjects.cycle) = ?', [(int) $c]));

        $secciones = $this->alcance->secciones($consulta, $actor, 'secciones.gestionar')->get();
        $ids = $secciones->pluck('id')->all();

        $docentes = DB::table('teaching_assignments')->join('users', 'users.id', '=', 'teaching_assignments.teacher_id')
            ->whereIn('section_id', $ids)->whereNull('ended_at')->orderByDesc('is_responsible')
            ->get(['section_id', 'users.id', 'users.first_name', 'users.last_name', 'is_responsible'])->groupBy('section_id');
        $bloques = DB::table('section_schedules')->leftJoin('classrooms', 'classrooms.id', '=', 'section_schedules.classroom_id')
            ->whereIn('section_id', $ids)->orderBy('weekday')->get(['section_id', 'weekday', 'start_time', 'end_time', 'classrooms.code as aula', 'classroom_id', 'period_id'])->groupBy('section_id');

        $resultado = $secciones->map(function ($s) use ($docentes, $bloques, $periodoId) {
            $s->docentes = ($docentes[$s->id] ?? collect())->values();
            $s->horario = ($bloques[$s->id] ?? collect())->map(fn ($b) => self::DIAS[$b->weekday].' '.substr($b->start_time, 0, 5).'–'.substr($b->end_time, 0, 5).($b->aula ? ' · '.$b->aula : ''))->all();
            $s->choque = ($bloques[$s->id] ?? collect())->map(fn ($b) => $this->horarios->chocaAula((int) $periodoId, $b->classroom_id ? (int) $b->classroom_id : null, (int) $b->weekday, substr($b->start_time, 0, 5), substr($b->end_time, 0, 5), (int) $s->id))->filter()->first();
            $s->estado = $s->choque ? 'choque' : ($s->docentes->isEmpty() ? 'sin_docente' : ((int) $s->inscritos >= (int) $s->max_capacity ? 'llena' : 'ok'));

            return $s;
        });

        return ($filtros['estado'] ?? '') !== '' ? $resultado->where('estado', $filtros['estado'])->values() : $resultado;
    }

    /**
     * Docentes que se pueden asignar (activos, con perfil docente y con el rol docente vigente), con su carga en el período.
     * Al quitar el rol el perfil se conserva como historial (RF04), por eso se exige también el rol.
     *
     * @return Collection<int, object>
     */
    public function docentesDisponibles(?int $periodoId): Collection
    {
        return DB::table('teacher_profiles')->join('users', 'users.id', '=', 'teacher_profiles.user_id')
            ->join('departments', 'departments.id', '=', 'teacher_profiles.department_id')
            ->tap(fn (Builder $q) => $this->soloDocentesActivos($q))
            ->select('users.id', 'users.first_name', 'users.last_name', 'departments.code as departamento',
                DB::raw('(select count(*) from teaching_assignments t join sections s on s.id = t.section_id where t.teacher_id = users.id and t.ended_at is null and s.period_id = '.(int) $periodoId.') as carga'))
            ->orderBy('users.last_name')->get();
    }

    public function crearSeccion(User $actor, int $periodoId, int $asignaturaId, string $grupo, int $cupoMaximo, int $cupoMinimo = 10): int
    {
        $this->alcance->exigir($actor, 'secciones.gestionar');
        $this->exigirAsignaturaEnAlcance($actor, $asignaturaId);
        if (DB::table('sections')->where('period_id', $periodoId)->where('subject_id', $asignaturaId)->where('code', $grupo)->exists()) {
            throw ValidationException::withMessages(['grupo' => __('Ya existe ese grupo para la asignatura en el período.')]);
        }

        return DbContext::run(fn () => DB::table('sections')->insertGetId([
            'ulid' => (string) str()->ulid(), 'period_id' => $periodoId, 'subject_id' => $asignaturaId, 'code' => $grupo,
            'min_capacity' => $cupoMinimo, 'max_capacity' => $cupoMaximo, 'status' => 'open', 'created_at' => now(), 'updated_at' => now(),
        ]), 'section.created');
    }

    public function agregarHorario(User $actor, int $seccionId, int $dia, string $inicio, string $fin, ?int $aulaId): void
    {
        $this->exigirSeccion($actor, $seccionId);
        if ($fin <= $inicio) {
            throw ValidationException::withMessages(['fin' => __('La hora de fin debe ser posterior a la de inicio.')]);
        }
        $periodo = (int) DB::table('sections')->where('id', $seccionId)->value('period_id');
        if ($choque = $this->horarios->chocaAula($periodo, $aulaId, $dia, $inicio, $fin, $seccionId)) {
            throw ValidationException::withMessages(['aula' => __('El aula ya está ocupada en ese horario por :seccion.', ['seccion' => $choque])]);
        }
        $nuevo = collect([(object) ['weekday' => $dia, 'start_time' => $inicio, 'end_time' => $fin]]);
        foreach (DB::table('teaching_assignments')->where('section_id', $seccionId)->whereNull('ended_at')->pluck('teacher_id') as $docente) {
            $otras = DB::table('teaching_assignments')->join('sections', 'sections.id', '=', 'teaching_assignments.section_id')
                ->where('teacher_id', $docente)->whereNull('ended_at')->where('sections.period_id', $periodo)->where('sections.id', '!=', $seccionId)->pluck('sections.id')->all();
            if ($this->horarios->seCruzan($nuevo, $this->horarios->bloques($otras))) {
                throw ValidationException::withMessages(['dia' => __('Ese horario choca con otra sección del docente asignado.')]);
            }
        }

        DbContext::run(fn () => DB::table('section_schedules')->insert([
            'section_id' => $seccionId, 'period_id' => $periodo, 'classroom_id' => $aulaId, 'weekday' => $dia, 'start_time' => $inicio, 'end_time' => $fin,
            'created_at' => now(), 'updated_at' => now(),
        ]), 'section.schedule_added');
    }

    /**
     * Asigna un docente. Si es el responsable, el responsable anterior pasa a co-docente.
     */
    public function asignarDocente(User $actor, int $seccionId, int $docenteId, bool $responsable = true): void
    {
        $this->alcance->exigir($actor, 'secciones.asignar-docente');
        $this->exigirSeccion($actor, $seccionId);
        if (! DB::table('teacher_profiles')->where('user_id', $docenteId)->exists()) {
            throw ValidationException::withMessages(['docente' => __('La persona no tiene perfil docente.')]);
        }
        if (! $this->soloDocentesActivos(DB::table('users')->where('users.id', $docenteId))->exists()) {
            throw ValidationException::withMessages(['docente' => __('La persona no es un docente activo.')]);
        }
        if (DB::table('teaching_assignments')->where('section_id', $seccionId)->where('teacher_id', $docenteId)->whereNull('ended_at')->exists()) {
            throw ValidationException::withMessages(['docente' => __('Ese docente ya está asignado a la sección.')]);
        }
        if ($choque = $this->horarios->chocaDocente($docenteId, $seccionId)) {
            throw ValidationException::withMessages(['docente' => __('El docente tiene un choque de horario con :seccion.', ['seccion' => $choque])]);
        }

        DbContext::run(function () use ($seccionId, $docenteId, $responsable) {
            if ($responsable) {
                DB::table('teaching_assignments')->where('section_id', $seccionId)->whereNull('ended_at')->where('is_responsible', true)->update(['is_responsible' => false, 'updated_at' => now()]);
            }
            DB::table('teaching_assignments')->insert(['section_id' => $seccionId, 'teacher_id' => $docenteId, 'is_responsible' => $responsable,
                'started_at' => now()->toDateString(), 'created_at' => now(), 'updated_at' => now()]);
        }, 'section.teacher_assigned');
    }

    public function quitarDocente(User $actor, int $seccionId, int $docenteId): void
    {
        $this->alcance->exigir($actor, 'secciones.asignar-docente');
        $this->exigirSeccion($actor, $seccionId);

        DbContext::run(fn () => DB::table('teaching_assignments')->where('section_id', $seccionId)->where('teacher_id', $docenteId)->whereNull('ended_at')
            ->update(['ended_at' => now()->toDateString(), 'is_responsible' => false, 'updated_at' => now()]), 'section.teacher_removed');
    }

    /**
     * Asignaturas que el actor puede programar (su carrera, o todas).
     *
     * @return Collection<int, object>
     */
    public function asignaturas(User $actor): Collection
    {
        $alcance = $this->alcance->exigir($actor, 'secciones.gestionar');

        return DB::table('subjects')->where('is_active', true)
            ->when($alcance === 'C', fn ($q) => $q->whereIn('id', DB::table('career_subjects')->join('study_plans', 'study_plans.id', '=', 'career_subjects.study_plan_id')
                ->whereIn('study_plans.career_id', $this->alcance->carreras($actor))->select('career_subjects.subject_id')))
            ->orderBy('code')->get(['id', 'code', 'name']);
    }

    private function exigirSeccion(User $actor, int $seccionId): void
    {
        if (! $this->alcance->puedeEnSeccion($actor, 'secciones.gestionar', $seccionId)) {
            abort(403);
        }
    }

    private function exigirAsignaturaEnAlcance(User $actor, int $asignaturaId): void
    {
        if (! $this->asignaturas($actor)->contains('id', $asignaturaId)) {
            abort(403);
        }
    }

    /**
     * Restringe una consulta que une `users` a los usuarios activos con el rol docente: al quitar el rol,
     * el perfil docente se conserva como historial (RF04) y no basta para asignar secciones.
     */
    private function soloDocentesActivos(Builder $consulta): Builder
    {
        return $consulta->where('users.is_active', true)
            ->whereExists(fn ($q) => $q->select(DB::raw(1))->from('model_has_roles')
                ->join('roles', 'roles.id', '=', 'model_has_roles.role_id')
                ->whereColumn('model_has_roles.model_id', 'users.id')
                ->where('model_has_roles.model_type', (new User)->getMorphClass())
                ->where('roles.name', 'docente'));
    }
}
