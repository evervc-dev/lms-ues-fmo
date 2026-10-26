<?php

namespace App\Modules\Academica\Services;

use App\Models\User;
use App\Modules\Academica\Events\MatriculaCambiada;
use App\Support\Alcance;
use App\Support\Busqueda;
use App\Support\DbContext;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Matrícula (RF09, RF29, ADR-030, ADR-032; Flujo Matrícula y cambio de grupo).
 * Valida cupo, duplicado y choque de horario; NO los prerrequisitos. Docente (S), Coordinador (C),
 * Jefe (D) y Administrador (G) inscriben; el estudiante se automatricula con la clave de la asignatura.
 * Retirar exige motivo y lo hacen Coordinador, Jefe y Administrador.
 */
class MatriculaService
{
    /** CP-RF29-05: 5 claves fallidas seguidas bloquean la auto-matrícula 15 minutos. */
    public const CLAVES_FALLIDAS = 5;

    public const BLOQUEO_SEGUNDOS = 900;

    private const VIA = ['G' => 'admin', 'D' => 'head', 'C' => 'coordinator', 'S' => 'teacher'];

    public function __construct(private Alcance $alcance, private HorarioService $horarios) {}

    /**
     * @param  array{buscar?: string, seccion?: string|int}  $filtros
     */
    public function matriculas(User $actor, array $filtros = [], int $porPagina = 25): LengthAwarePaginator
    {
        $buscar = mb_strtolower(trim($filtros['buscar'] ?? ''));
        $consulta = DB::table('enrollments')->join('users', 'users.id', '=', 'enrollments.student_id')
            ->join('sections', 'sections.id', '=', 'enrollments.section_id')->join('subjects', 'subjects.id', '=', 'sections.subject_id')
            ->leftJoin('student_profiles', 'student_profiles.user_id', '=', 'users.id')
            ->where('enrollments.period_id', PeriodoService::activoId())
            ->when($buscar !== '', fn ($q) => $q->where(fn ($q) => $q->whereRaw('lower(users.institutional_email) like ?', ["%{$buscar}%"])
                ->orWhereRaw("lower(users.first_name || ' ' || users.last_name) like ?", ["%{$buscar}%"])
                ->orWhereRaw('lower(subjects.code) like ?', ["%{$buscar}%"])))
            ->when($filtros['seccion'] ?? null, fn ($q, $s) => $q->where('enrollments.section_id', $s))
            ->orderBy('subjects.code')->orderBy('users.last_name')
            ->select('enrollments.id', 'enrollments.status', 'enrollments.enrolled_via', 'enrollments.created_at', 'users.first_name', 'users.last_name',
                'users.institutional_email', 'student_profiles.student_code', 'subjects.code', 'sections.code as grupo', 'sections.id as section_id');

        return $this->alcance->secciones($consulta, $actor, 'matricula.gestionar')->paginate($porPagina);
    }

    /**
     * Inscribe a un estudiante en una sección de su alcance.
     */
    public function inscribir(User $actor, int $estudianteId, int $seccionId): int
    {
        $alcance = $this->alcance->exigir($actor, 'matricula.gestionar');
        if (! $this->alcance->puedeEnSeccion($actor, 'matricula.gestionar', $seccionId)) {
            throw new AuthorizationException(__('No tiene permiso para realizar esta acción.'));
        }
        if (! DB::table('student_careers')->where('student_id', $estudianteId)->where('status', 'active')->exists()) {
            throw ValidationException::withMessages(['estudiante' => __('La persona no es estudiante activo.')]);
        }

        return $this->matricular($estudianteId, $seccionId, self::VIA[$alcance] ?? 'admin', $actor->id);
    }

    public function retirar(User $actor, int $matriculaId, string $motivo): void
    {
        $alcance = $this->alcance->exigir($actor, 'matricula.gestionar');
        $matricula = DB::table('enrollments')->where('id', $matriculaId)->first() ?? abort(404);
        if ($alcance === 'S' || ! $this->alcance->puedeEnSeccion($actor, 'matricula.gestionar', (int) $matricula->section_id)) {
            throw new AuthorizationException(__('No tiene permiso para realizar esta acción.'));
        }
        if ($matricula->status !== 'active') {
            throw ValidationException::withMessages(['motivo' => __('La matrícula ya no está activa.')]);
        }

        DbContext::run(function () use ($matricula, $motivo, $actor) {
            DB::table('enrollments')->where('id', $matricula->id)->update(['status' => 'withdrawn', 'updated_at' => now()]);
            DB::table('enrollment_changes')->insert(['enrollment_id' => $matricula->id, 'change_type' => 'withdrawn', 'reason' => $motivo, 'actor_id' => $actor->id, 'occurred_at' => now()]);
        }, 'enrollment.withdrawn', $motivo);

        MatriculaCambiada::dispatch((int) $matricula->id, 'retirada', (string) Str::ulid(), $motivo);
    }

    /**
     * Asignaturas de la clave: la clave se compara con las vigentes del período (se guardan con hash).
     *
     * @return array{asignatura: object, secciones: Collection<int, object>}
     */
    public function seccionesPorClave(User $estudiante, string $clave): array
    {
        $this->alcance->exigir($estudiante, 'matricula.automatricular');
        $limite = 'automatricula:'.$estudiante->id;
        if (RateLimiter::tooManyAttempts($limite, self::CLAVES_FALLIDAS)) {
            throw ValidationException::withMessages(['clave' => __('Demasiados intentos con claves no válidas. Intente de nuevo en :min minutos.', ['min' => (int) ceil(RateLimiter::availableIn($limite) / 60)])]);
        }
        $periodo = PeriodoService::activoId();
        $plan = DB::table('student_careers')->where('student_id', $estudiante->id)->where('status', 'active')->value('study_plan_id');

        $candidatas = DB::table('enrollment_keys')->join('subjects', 'subjects.id', '=', 'enrollment_keys.subject_id')
            ->join('career_subjects', fn ($j) => $j->on('career_subjects.subject_id', '=', 'subjects.id')->where('career_subjects.study_plan_id', $plan))
            ->where('enrollment_keys.period_id', $periodo)->where('enrollment_keys.is_active', true)
            ->where(fn ($q) => $q->whereNull('valid_until')->orWhere('valid_until', '>=', now()))
            ->get(['enrollment_keys.key_hash', 'subjects.id', 'subjects.code', 'subjects.name']);
        $asignatura = $candidatas->first(fn ($k) => Hash::check(trim($clave), $k->key_hash));

        if ($asignatura === null) {
            RateLimiter::hit($limite, self::BLOQUEO_SEGUNDOS);
            throw ValidationException::withMessages(['clave' => __('La clave no es válida, venció o no corresponde a una materia de su carrera.')]);
        }
        RateLimiter::clear($limite);

        $secciones = DB::table('sections')->where('period_id', $periodo)->where('subject_id', $asignatura->id)->where('status', 'open')
            ->select('id', 'code', 'max_capacity', DB::raw("(select count(*) from enrollments e where e.section_id = sections.id and e.status = 'active') as inscritos"))
            ->orderBy('code')->get()
            ->map(function ($s) use ($estudiante) {
                $s->llena = (int) $s->inscritos >= (int) $s->max_capacity;
                $s->choque = $this->horarios->chocaEstudiante($estudiante->id, (int) $s->id);
                $s->horario = DB::table('section_schedules')->leftJoin('classrooms', 'classrooms.id', '=', 'section_schedules.classroom_id')
                    ->where('section_id', $s->id)->orderBy('weekday')->get(['weekday', 'start_time', 'end_time', 'classrooms.code as aula']);

                return $s;
            });

        return ['asignatura' => $asignatura, 'secciones' => $secciones];
    }

    public function automatricular(User $estudiante, string $clave, int $seccionId): int
    {
        $opciones = $this->seccionesPorClave($estudiante, $clave);
        if (! $opciones['secciones']->contains('id', $seccionId)) {
            throw ValidationException::withMessages(['seccion' => __('Elija una de las secciones de la materia.')]);
        }

        return $this->matricular($estudiante->id, $seccionId, 'key', $estudiante->id);
    }

    /**
     * Claves vigentes por asignatura del período (Coordinador, su carrera).
     *
     * @return Collection<int, object>
     */
    public function claves(User $actor, string $buscar = ''): Collection
    {
        $this->alcance->exigir($actor, 'matricula.claves.gestionar');
        $periodo = PeriodoService::activoId();
        $buscar = Busqueda::fragmento($buscar);

        return DB::table('subjects')
            ->when($buscar !== '%%', fn ($q) => $q->where(fn ($q) => $q->whereRaw("lower(subjects.code) like ? escape '\\'", [$buscar])
                ->orWhereRaw("lower(subjects.name) like ? escape '\\'", [$buscar])))
            ->whereIn('subjects.id', DB::table('career_subjects')->join('study_plans', 'study_plans.id', '=', 'career_subjects.study_plan_id')
                ->whereIn('study_plans.career_id', $this->alcance->carreras($actor))->select('career_subjects.subject_id'))
            ->leftJoin('enrollment_keys as k', fn ($j) => $j->on('k.subject_id', '=', 'subjects.id')->where('k.period_id', $periodo)->where('k.is_active', true))
            ->select('subjects.id', 'subjects.code', 'subjects.name', 'k.id as clave_id', 'k.valid_until', 'k.updated_at as generada',
                DB::raw('(select count(*) from enrollments e where e.subject_id = subjects.id and e.period_id = '.(int) $periodo." and e.status = 'active' and e.enrolled_via = 'key') as por_clave"),
                DB::raw('(select count(*) from sections s where s.subject_id = subjects.id and s.period_id = '.(int) $periodo.') as secciones'))
            ->orderBy('subjects.code')->get();
    }

    /**
     * Genera (o cambia) la clave de una asignatura. Devuelve la clave en claro una sola vez: se guarda con hash.
     */
    public function generarClave(User $actor, int $asignaturaId, ?string $vence = null): string
    {
        $this->alcance->exigir($actor, 'matricula.claves.gestionar');
        if (! $this->claves($actor)->contains('id', $asignaturaId)) {
            throw new AuthorizationException(__('No tiene permiso para realizar esta acción.'));
        }
        $periodo = PeriodoService::activoId();
        $codigo = DB::table('subjects')->where('id', $asignaturaId)->value('code');
        $clave = $codigo.'-'.Str::upper(Str::random(5));

        DbContext::run(function () use ($asignaturaId, $periodo, $clave, $vence) {
            DB::table('enrollment_keys')->where('subject_id', $asignaturaId)->where('period_id', $periodo)->where('is_active', true)->update(['is_active' => false, 'updated_at' => now()]);
            DB::table('enrollment_keys')->insert(['subject_id' => $asignaturaId, 'period_id' => $periodo, 'key_hash' => Hash::make($clave),
                'valid_until' => $vence ? $vence.' 23:59:59' : null, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
        }, 'enrollment_key.generated');

        return $clave;
    }

    public function desactivarClave(User $actor, int $asignaturaId): void
    {
        $this->alcance->exigir($actor, 'matricula.claves.gestionar');
        if (! $this->claves($actor)->contains('id', $asignaturaId)) {
            throw new AuthorizationException(__('No tiene permiso para realizar esta acción.'));
        }
        DbContext::run(fn () => DB::table('enrollment_keys')->where('subject_id', $asignaturaId)->where('period_id', PeriodoService::activoId())
            ->where('is_active', true)->update(['is_active' => false, 'updated_at' => now()]), 'enrollment_key.disabled');
    }

    /**
     * Solicitudes de cambio de grupo de la carrera (o todas).
     *
     * @return Collection<int, object>
     */
    public function solicitudes(User $actor, string $estado = 'pending'): Collection
    {
        $consulta = DB::table('section_change_requests as r')->join('enrollments as e', 'e.id', '=', 'r.enrollment_id')
            ->join('users as u', 'u.id', '=', 'e.student_id')->join('sections as origen', 'origen.id', '=', 'e.section_id')
            ->join('sections as destino', 'destino.id', '=', 'r.target_section_id')->join('subjects', 'subjects.id', '=', 'origen.subject_id')
            ->leftJoin('student_profiles as p', 'p.user_id', '=', 'u.id')
            ->when($estado === 'pending', fn ($q) => $q->where('r.status', 'pending'), fn ($q) => $q->where('r.status', '!=', 'pending'))
            ->orderBy('r.created_at')
            ->select('r.id', 'r.status', 'r.justification', 'r.created_at', 'r.resolved_at', 'u.first_name', 'u.last_name', 'p.student_code',
                'subjects.code', 'subjects.name', 'origen.code as grupo_origen', 'destino.code as grupo_destino', 'destino.id as destino_id', 'e.student_id');

        return $this->alcance->secciones($consulta, $actor, 'matricula.gestionar', 'origen.id')->get();
    }

    /**
     * Último día para pedir cambio de grupo (CP-RF09-07): inicio del período + sus semanas de cambio (3 por defecto).
     */
    public function plazoDeCambio(int $periodoId): Carbon
    {
        $periodo = DB::table('academic_periods')->where('id', $periodoId)->first(['start_date', 'group_change_weeks']) ?? abort(404);

        return Carbon::parse($periodo->start_date)->addWeeks((int) $periodo->group_change_weeks)->endOfDay();
    }

    /**
     * Grupos de la misma materia a los que el estudiante puede pedir cambiarse, con su plazo.
     *
     * @return array{materia: object, plazo: Carbon, abierto: bool, pendiente: bool, secciones: Collection<int, object>}
     */
    public function opcionesDeCambio(User $estudiante, int $matriculaId): array
    {
        $this->alcance->exigir($estudiante, 'matricula.solicitar-cambio');
        $matricula = $this->matriculaPropia($estudiante, $matriculaId);
        $plazo = $this->plazoDeCambio((int) $matricula->period_id);

        $secciones = DB::table('sections')->where('period_id', $matricula->period_id)->where('subject_id', $matricula->subject_id)
            ->where('status', 'open')->where('id', '!=', $matricula->section_id)
            ->select('id', 'code', 'max_capacity', DB::raw("(select count(*) from enrollments e where e.section_id = sections.id and e.status = 'active') as inscritos"))
            ->orderBy('code')->get()
            ->each(function (object $s) use ($estudiante, $matricula): void {
                $s->llena = (int) $s->inscritos >= (int) $s->max_capacity;
                $s->choque = $this->horarios->chocaEstudiante($estudiante->id, (int) $s->id, (int) $matricula->section_id);
            });

        return [
            'materia' => DB::table('subjects')->where('id', $matricula->subject_id)->first(['code', 'name']),
            'plazo' => $plazo,
            'abierto' => now()->lte($plazo),
            'pendiente' => DB::table('section_change_requests')->where('enrollment_id', $matricula->id)->where('status', 'pending')->exists(),
            'secciones' => $secciones,
        ];
    }

    /**
     * El estudiante pide cambiar de grupo con una justificación, dentro del plazo (CP-RF09-07). La resuelve el Coordinador.
     */
    public function solicitarCambio(User $estudiante, int $matriculaId, int $seccionDestinoId, string $justificacion): void
    {
        $opciones = $this->opcionesDeCambio($estudiante, $matriculaId);
        if (! $opciones['abierto']) {
            throw ValidationException::withMessages(['destino' => __('Fuera de plazo: los cambios de grupo se pedían hasta el :fecha.', ['fecha' => $opciones['plazo']->format('d/m/Y')])]);
        }
        if ($opciones['pendiente']) {
            throw ValidationException::withMessages(['destino' => __('Ya tiene una solicitud de cambio pendiente en esta materia.')]);
        }
        if (! $opciones['secciones']->contains('id', $seccionDestinoId)) {
            throw ValidationException::withMessages(['destino' => __('Elija otro grupo abierto de la misma materia.')]);
        }
        if (trim($justificacion) === '') {
            throw ValidationException::withMessages(['justificacion' => __('Explique por qué necesita el cambio.')]);
        }
        $this->validarCupoYChoque($estudiante->id, $seccionDestinoId, (int) DB::table('enrollments')->where('id', $matriculaId)->value('section_id'));

        DbContext::run(fn () => DB::table('section_change_requests')->insert([
            'enrollment_id' => $matriculaId, 'target_section_id' => $seccionDestinoId, 'justification' => trim($justificacion),
            'status' => 'pending', 'created_at' => now(), 'updated_at' => now(),
        ]), 'enrollment.change.requested');
    }

    /**
     * Aprueba un cambio de grupo: la matrícula pasa a «transferida» y se crea la nueva, enlazada con transferred_to_id.
     * Pendiente (RF09): las entregas y notas quedan en la matrícula anterior; falta definir cómo se trasladan a la nueva.
     */
    public function aprobarCambio(User $actor, int $solicitudId): void
    {
        $solicitud = $this->solicitudPendiente($actor, $solicitudId);
        $origen = DB::table('enrollments')->where('id', $solicitud->enrollment_id)->first();
        $destino = DB::table('sections')->where('id', $solicitud->target_section_id)->first();

        $nueva = DbContext::run(function () use ($actor, $solicitud, $origen, $destino) {
            // Igual que al matricular: con la sección destino bloqueada, el último cupo no se entrega dos veces.
            DB::table('sections')->where('id', $destino->id)->lockForUpdate()->first();
            $this->validarCupoYChoque((int) $origen->student_id, (int) $destino->id, (int) $origen->section_id);

            DB::table('enrollments')->where('id', $origen->id)->update(['status' => 'transferred', 'updated_at' => now()]);
            $nueva = DB::table('enrollments')->insertGetId(['student_id' => $origen->student_id, 'section_id' => $destino->id, 'period_id' => $origen->period_id,
                'subject_id' => $origen->subject_id, 'status' => 'active', 'enrolled_via' => 'group_change', 'enrolled_by' => $actor->id, 'created_at' => now(), 'updated_at' => now()]);
            DB::table('enrollments')->where('id', $origen->id)->update(['transferred_to_id' => $nueva]);
            DB::table('enrollment_changes')->insert(['enrollment_id' => $origen->id, 'change_type' => 'transferred', 'reason' => $solicitud->justification, 'actor_id' => $actor->id, 'occurred_at' => now()]);
            DB::table('section_change_requests')->where('id', $solicitud->id)->update(['status' => 'approved', 'resolved_by' => $actor->id, 'resolved_at' => now(), 'updated_at' => now()]);

            return $nueva;
        }, 'enrollment.group_changed');

        MatriculaCambiada::dispatch((int) $nueva, 'trasladada', (string) Str::ulid());
    }

    public function rechazarCambio(User $actor, int $solicitudId, string $motivo): void
    {
        $solicitud = $this->solicitudPendiente($actor, $solicitudId);
        DbContext::run(fn () => DB::table('section_change_requests')->where('id', $solicitud->id)
            ->update(['status' => 'rejected', 'resolved_by' => $actor->id, 'resolved_at' => now(), 'updated_at' => now()]), 'enrollment.group_change_rejected', $motivo);

        MatriculaCambiada::dispatch((int) $solicitud->enrollment_id, 'cambio_rechazado', (string) Str::ulid(), $motivo);
    }

    private function solicitudPendiente(User $actor, int $solicitudId): object
    {
        $solicitud = DB::table('section_change_requests')->where('id', $solicitudId)->first() ?? abort(404);
        $seccion = (int) DB::table('enrollments')->where('id', $solicitud->enrollment_id)->value('section_id');
        if (! $this->alcance->puedeEnSeccion($actor, 'matricula.gestionar', $seccion)) {
            throw new AuthorizationException(__('No tiene permiso para realizar esta acción.'));
        }
        if ($solicitud->status !== 'pending') {
            throw ValidationException::withMessages(['solicitud' => __('La solicitud ya fue resuelta.')]);
        }

        return $solicitud;
    }

    private function matricular(int $estudianteId, int $seccionId, string $via, int $actorId): int
    {
        DB::table('sections')->where('id', $seccionId)->exists() || abort(404);

        // La sección queda bloqueada mientras se revisan el cupo y los choques: dos inscripciones al último cupo
        // esperan en fila y la segunda ya la encuentra llena (RF09).
        $id = (int) DbContext::run(function () use ($estudianteId, $seccionId, $via, $actorId) {
            $seccion = DB::table('sections')->where('id', $seccionId)->lockForUpdate()->first();
            if (DB::table('enrollments')->where('student_id', $estudianteId)->where('period_id', $seccion->period_id)
                ->where('subject_id', $seccion->subject_id)->where('status', 'active')->exists()) {
                throw ValidationException::withMessages(['seccion' => __('El estudiante ya está inscrito en esta materia en el período.')]);
            }
            $this->validarCupoYChoque($estudianteId, $seccionId);

            $id = DB::table('enrollments')->insertGetId(['student_id' => $estudianteId, 'section_id' => $seccion->id, 'period_id' => $seccion->period_id,
                'subject_id' => $seccion->subject_id, 'status' => 'active', 'enrolled_via' => $via, 'enrolled_by' => $actorId, 'created_at' => now(), 'updated_at' => now()]);
            DB::table('enrollment_changes')->insert(['enrollment_id' => $id, 'change_type' => 'enrolled', 'actor_id' => $actorId, 'occurred_at' => now()]);

            return $id;
        }, 'enrollment.created');

        MatriculaCambiada::dispatch($id, 'inscrita', (string) Str::ulid());

        return $id;
    }

    private function matriculaPropia(User $estudiante, int $matriculaId): object
    {
        return DB::table('enrollments')->where('id', $matriculaId)->where('student_id', $estudiante->id)->where('status', 'active')
            ->where('period_id', PeriodoService::activoId())->first() ?? abort(404);
    }

    private function validarCupoYChoque(int $estudianteId, int $seccionId, ?int $ignorarSeccion = null): void
    {
        $seccion = DB::table('sections')->where('id', $seccionId)->first();
        if ($seccion->status !== 'open') {
            throw ValidationException::withMessages(['seccion' => __('La sección no está abierta.')]);
        }
        $inscritos = DB::table('enrollments')->where('section_id', $seccionId)->where('status', 'active')->count();
        if ($inscritos >= (int) $seccion->max_capacity) {
            throw ValidationException::withMessages(['seccion' => __('La sección está llena.')]);
        }
        if ($choque = $this->horarios->chocaEstudiante($estudianteId, $seccionId, $ignorarSeccion)) {
            throw ValidationException::withMessages(['seccion' => __('Choca con el horario de :seccion.', ['seccion' => $choque])]);
        }
    }
}
