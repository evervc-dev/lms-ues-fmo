<?php

namespace App\Modules\Asistencia\Services;

use App\Models\User;
use App\Modules\Asistencia\Events\AlertaAsistenciaAbierta;
use App\Modules\Asistencia\Events\ClaseCancelada;
use App\Modules\Asistencia\Jobs\EvaluarAlertasAsistencia;
use App\Support\Alcance;
use App\Support\DbContext;
use Carbon\CarbonInterface;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Asistencia (RF19, RF22, RF26, RF28, RF32; ADR-028; Flujo Código temporal).
 * Porcentaje: presente o justificada = 1, tardanza = 0,5, ausente = 0 (parámetros provisionales).
 * La marcación por QR (cámara, GPS y token de dispositivo) está en AsistenciaQrService (RF20); el registro del dispositivo es de RF27.
 */
class AsistenciaService
{
    public const ESTADOS = ['present' => 'Presente', 'late' => 'Tarde', 'absent' => 'Ausente', 'justified' => 'Justificada'];

    public const METODOS = ['qr' => 'QR', 'code' => 'Código', 'manual' => 'Manual', 'import' => 'Importado', 'meet' => 'Meet'];

    /** Alertas de inasistencia (RF22): su ajuste en system_settings y el valor por omisión. */
    public const ALERTAS = ['attendance_85' => 85, 'attendance_78' => 78, 'attendance_75' => 75];

    /** Las que avisan al estudiante: preventiva y crítica. Bajo el mínimo solo se marca «en riesgo» (Flujo Alerta de inasistencias). */
    public const ALERTAS_CON_AVISO = ['attendance_85', 'attendance_78'];

    /**
     * Alertas que ve el personal, de la más grave a la menos grave (RF22, RF17). El preventivo (85 %) solo avisa al
     * estudiante. Las alertas se guardan por umbral y cómputo, así que un estudiante puede tener varias abiertas a
     * la vez; las pantallas del personal muestran una por matrícula, la más grave, y cuentan estudiantes.
     */
    public const ALERTAS_DEL_PERSONAL = ['attendance_75', 'grade_risk', 'attendance_78'];

    /** Gravedad de una alerta del personal (3 la más grave, 0 si no es del personal), para `max()` en SQL. */
    public static function gravedadSql(string $tabla = 'a'): string
    {
        $casos = collect(self::ALERTAS_DEL_PERSONAL)->reverse()->values()
            ->map(fn (string $tipo, int $i) => "when '{$tipo}' then ".($i + 1))->implode(' ');

        return "case {$tabla}.alert_type {$casos} else 0 end";
    }

    /** Tipo de alerta de una gravedad calculada con gravedadSql(). */
    public static function alertaDeGravedad(int $gravedad): ?string
    {
        return array_reverse(self::ALERTAS_DEL_PERSONAL)[$gravedad - 1] ?? null;
    }

    /** Vértices de un área por polígono (RF26): con menos no hay superficie; con más, el dibujo ya no es un aula ni un edificio. */
    public const VERTICES_MIN = 3;

    public const VERTICES_MAX = 50;

    /** Vigencia máxima de una sesión QR (5 a 15 min, ADR-028): una sesión abierta hace más tiempo ya venció. */
    public const VIGENCIA_MAXIMA_MINUTOS = 15;

    public function __construct(private Alcance $alcance, private GeocercaService $geocerca) {}

    /**
     * Expresión SQL del porcentaje de asistencia de un conjunto de registros. Los de un día cancelado (RF32) y las
     * inasistencias justificadas (ADR-030) no cuentan: ni suman ni son clase dictada. Sin ningún registro que cuente,
     * el porcentaje es NULL.
     */
    public static function porcentajeSql(string $tabla = 'r'): string
    {
        $cuenta = self::cuentaSql($tabla);

        $valida = "({$cuenta}) and {$tabla}.status <> 'justified'";

        return "round(100.0 * sum(case when not ({$valida}) then 0 when {$tabla}.status = 'present' then 1 when {$tabla}.status = 'late' then 0.5 else 0 end)"
            ." / nullif(sum(case when {$valida} then 1 else 0 end), 0), 1)";
    }

    /**
     * Condición SQL: el registro cuenta para el porcentaje porque su sesión ya se cerró y no cae en un día cancelado (RF32), sea
     * por una cancelación aprobada de la sección, de una carrera del grupo o de toda la facultad. Las carreras del grupo
     * son todas las que llevan su materia en el plan: la cancelación de una carrera alcanza al grupo entero (ADR-080).
     * Una sesión abierta no cuenta todavía: con marca de salida (ADR-079) la entrada sola dejaba el 100 % antes de
     * cerrar la clase, cuando al final podía quedar Tarde (QA Estudiante 23/11).
     */
    public static function cuentaSql(string $tabla = 'r'): string
    {
        return "exists (select 1 from attendance_sessions so where so.id = {$tabla}.session_id and so.status = 'closed') and "
            .'not exists (select 1 from attendance_sessions cs join class_cancellations cc on cc.date = cs.session_date'
            ." where cs.id = {$tabla}.session_id and cc.status = 'approved' and cc.kind = 'cancellation'"
            ." and (cc.scope = 'faculty' or (cc.scope = 'section' and cc.section_id = {$tabla}.section_id)"
            ." or (cc.scope = 'career' and cc.career_id in (select sp.career_id from sections sx join career_subjects csx on csx.subject_id = sx.subject_id"
            ." join study_plans sp on sp.id = csx.study_plan_id where sx.id = {$tabla}.section_id))))";
    }

    /**
     * Sesiones de la sección con sus conteos (docente y coordinador).
     *
     * @return Collection<int, object>
     */
    public function sesiones(User $usuario, int $seccionId): Collection
    {
        $this->exigirEnSeccion($usuario, 'asistencia.ver', $seccionId);

        return DB::table('attendance_sessions as s')->where('s.section_id', $seccionId)->orderByDesc('s.session_date')->orderByDesc('s.opened_at')
            ->select('s.id', 's.ulid', 's.session_date', 's.modality', 's.status', 's.opened_at',
                DB::raw("(select count(*) from attendance_records r where r.session_id = s.id and r.status = 'present') as presentes"),
                DB::raw("(select count(*) from attendance_records r where r.session_id = s.id and r.status = 'late') as tardes"),
                DB::raw("(select count(*) from attendance_records r where r.session_id = s.id and r.status = 'absent') as ausentes"),
                DB::raw("(select count(*) from attendance_records r where r.session_id = s.id and r.status = 'justified') as justificadas"))
            ->limit(100)->get();
    }

    /**
     * Historial del estudiante en una sección: registros, porcentaje por cómputo y justificaciones.
     *
     * @return array{registros: Collection<int, object>, porcentaje: ?float, porComputo: Collection<int, object>}
     */
    public function historial(User $estudiante, int $seccionId): array
    {
        $matricula = $this->matricula($estudiante, $seccionId) ?? throw new AuthorizationException(__('No tiene permiso para realizar esta acción.'));
        $registros = DB::table('attendance_records as r')->join('attendance_sessions as s', 's.id', '=', 'r.session_id')
            ->leftJoin('attendance_justifications as j', 'j.record_id', '=', 'r.id')
            ->where('r.enrollment_id', $matricula)->orderByDesc('s.session_date')
            ->get(['r.id', 'r.status', 'r.method', 'r.recorded_at', 'r.exit_recorded_at', 's.session_date', 's.modality', 's.status as sesion', 's.exit_opened_at',
                'j.status as justificacion', DB::raw(self::cuentaSql().' as cuenta')]);

        return [
            'registros' => $registros,
            'porcentaje' => $this->porcentaje($registros),
            'porComputo' => DB::table('attendance_records as r')->join('attendance_sessions as s', 's.id', '=', 'r.session_id')
                ->join('grading_components as c', 'c.id', '=', 's.grading_component_id')->where('r.enrollment_id', $matricula)
                ->groupBy('c.id', 'c.name', 'c.number')->orderBy('c.number')
                ->get(['c.name', DB::raw(self::porcentajeSql().' as porcentaje'), DB::raw('sum(case when '.self::cuentaSql().' then 1 else 0 end) as clases')]),
        ];
    }

    /**
     * Mi asistencia (RF22): porcentaje por materia del período con su nivel de alerta.
     *
     * @return Collection<int, object>
     */
    public function miAsistencia(User $estudiante): Collection
    {
        $this->alcance->exigir($estudiante, 'asistencia.marcar');
        $umbrales = self::umbralesDeAlerta();

        return DB::table('enrollments as e')->join('sections', 'sections.id', '=', 'e.section_id')->join('subjects', 'subjects.id', '=', 'sections.subject_id')
            ->join('academic_periods as p', 'p.id', '=', 'e.period_id')->where('p.status', 'active')
            ->where('e.student_id', $estudiante->id)->where('e.status', 'active')->orderBy('subjects.code')
            ->get(['e.id', 'sections.id as seccion_id', 'sections.ulid', 'sections.code as grupo', 'subjects.code', 'subjects.name',
                DB::raw('(select '.self::porcentajeSql().' from attendance_records r where r.enrollment_id = e.id) as porcentaje'),
                DB::raw('(select count(*) from attendance_records r where r.enrollment_id = e.id and '.self::cuentaSql().') as clases'),
                DB::raw("(select count(*) from attendance_records r where r.enrollment_id = e.id and r.status = 'absent' and ".self::cuentaSql().') as faltas'),
                // La clase de hoy, mientras sigue abierta: aún no entra al porcentaje.
                DB::raw("(select count(*) from attendance_records r join attendance_sessions s on s.id = r.session_id where r.enrollment_id = e.id and s.status = 'open') as en_curso")])
            ->each(fn ($m) => $m->nivel = $m->porcentaje === null ? 'sin_datos' : match (true) {
                // Los umbrales son los de system_settings (RF22), no valores fijos.
                $m->porcentaje < $umbrales['attendance_75'] => 'critico',
                $m->porcentaje < $umbrales['attendance_78'] => 'riesgo',
                $m->porcentaje < $umbrales['attendance_85'] => 'aviso',
                default => 'bien',
            });
    }

    /**
     * Abre la sesión de asistencia de hoy. Fuera del horario de la sección (con su margen) exige un motivo, como
     * «Clase adelantada» o «Reposición», que queda en la auditoría (RF19, ADR-075).
     */
    public function abrir(User $docente, int $seccionId, int $minutos, string $modalidad = 'in_person', ?string $motivo = null): string
    {
        $this->exigirEnSeccion($docente, 'asistencia.sesion.abrir', $seccionId);
        $this->exigirPeriodoActivo($seccionId);
        if ($minutos < 5 || $minutos > 15) {
            throw ValidationException::withMessages(['minutos' => __('La sesión dura entre 5 y 15 minutos.')]);
        }
        $fueraDeHorario = ! $this->dentroDelHorario($seccionId);
        if ($fueraDeHorario && blank($motivo)) {
            throw ValidationException::withMessages(['motivoFueraHorario' => __('Está fuera del horario del grupo teórico: indique el motivo para abrir la asistencia.')]);
        }
        // Una sesión olvidada de otro día no debe impedir abrir la de hoy: se cierra antes de comprobar.
        foreach ($this->vencidas($seccionId) as $vencida) {
            $this->cerrar($docente, $seccionId, $vencida->ulid);
        }
        if (DB::table('attendance_sessions')->where('section_id', $seccionId)->where('status', 'open')->exists()) {
            throw ValidationException::withMessages(['minutos' => __('Ya hay una sesión de asistencia abierta en este grupo teórico.')]);
        }
        $hoy = now()->toDateString();
        // Una sola sesión por grupo y día (ADR-076): con dos, quien marcó en una quedaba ausente en la otra y la clase
        // contaba doble. Lo que falte después de cerrar se corrige a mano, con motivo.
        if (DB::table('attendance_sessions')->where('section_id', $seccionId)->where('session_date', $hoy)->exists()) {
            throw ValidationException::withMessages(['minutos' => __('Ya se tomó la asistencia de hoy en este grupo teórico. Si falta alguien, corríjalo a mano en la sesión.')]);
        }
        // RF32: un cambio de modalidad aprobado para hoy fija el método. Virtual se registra con el reporte de Meet
        // (RF21, ADR-003), no con QR; presencial abre el QR con el área, aunque el docente eligiera otra cosa.
        $aprobada = $this->modalidadAprobada($seccionId, $hoy);
        if ($aprobada === 'virtual') {
            throw ValidationException::withMessages(['modalidad' => __('Hoy la clase es virtual por un cambio de modalidad aprobado: la asistencia se registra con el reporte de Meet, no con QR.')]);
        }
        $modalidad = $aprobada ?? $modalidad;
        // La asistencia virtual se registra con el reporte de Meet (RF21, ADR-003): una sesión abierta a mano es presencial.
        // Antes se podía abrir «Virtual» y luego confirmar el reporte del mismo día, y la clase contaba doble.
        if ($modalidad === 'virtual') {
            throw ValidationException::withMessages(['modalidad' => __('La asistencia de una clase virtual se registra con el reporte de Meet, en «Clases virtuales».')]);
        }
        // Acotada al CHECK de la tabla (5 a 30 s, ADR-028), que en SQLite no existe.
        $rotacion = min(30, max(5, (int) (json_decode((string) DB::table('system_settings')->where('key', 'qr_rotation_seconds_default')->value('value'), true) ?? 10)));

        try {
            return $this->insertarSesion($docente, $seccionId, $minutos, $modalidad, $hoy, $rotacion, $fueraDeHorario ? $motivo : null);
        } catch (UniqueConstraintViolationException) {
            // Dos clics seguidos: el índice de una sola sesión abierta por grupo rechaza la segunda (ADR-076). Solo
            // ese error: antes se atrapaba cualquier QueryException y un fallo distinto (en PostgreSQL, un CHECK o la
            // auditoría) salía como «ya hay una sesión abierta».
            throw ValidationException::withMessages(['minutos' => __('Ya hay una sesión de asistencia abierta en este grupo teórico.')]);
        }
    }

    private function insertarSesion(User $docente, int $seccionId, int $minutos, string $modalidad, string $hoy, int $rotacion, ?string $motivo): string
    {
        return DbContext::run(function () use ($docente, $seccionId, $minutos, $modalidad, $hoy, $rotacion) {
            $ulid = (string) Str::ulid();
            DB::table('attendance_sessions')->insert([
                'ulid' => $ulid, 'section_id' => $seccionId,
                'grading_component_id' => DB::table('grading_components')->where('section_id', $seccionId)->where('starts_on', '<=', $hoy)->where('ends_on', '>=', $hoy)->value('id'),
                'area_id' => $modalidad === 'in_person' ? DB::table('attendance_areas')->where('is_active', true)->value('id') : null,
                'session_date' => $hoy, 'modality' => $modalidad, 'status' => 'open', 'opened_at' => now(), 'qr_validity_minutes' => $minutos,
                // Sin tardanza con QR (ADR-046): «tarde» empieza cuando la sesión ya cerró.
                'qr_rotation_seconds' => $rotacion, 'late_after_minutes' => $minutos, 'opened_by' => $docente->id, 'created_at' => now(), 'updated_at' => now(),
            ]);

            return $ulid;
        }, 'attendance_session.opened', $motivo !== null ? __('Fuera de horario: :motivo', ['motivo' => trim($motivo)]) : null);
    }

    /**
     * Abre la marca de salida de la sesión del día (ADR-079): solo presencial, una vez y el mismo día. Si la entrada
     * sigue abierta, primero se cierra (quien no marcó queda ausente). La sesión vuelve a abrirse con un QR nuevo y
     * `opened_at` pasa a ser el inicio de la ventana de salida; el de la entrada queda en la auditoría.
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function abrirSalida(User $docente, int $seccionId, string $ulid, int $minutos): void
    {
        $this->exigirEnSeccion($docente, 'asistencia.sesion.abrir', $seccionId);
        $this->exigirPeriodoActivo($seccionId);
        if ($minutos < 5 || $minutos > 15) {
            throw ValidationException::withMessages(['minutosSalida' => __('La marca de salida dura entre 5 y 15 minutos.')]);
        }
        $sesion = DB::table('attendance_sessions')->where('section_id', $seccionId)->where('ulid', $ulid)->first() ?? abort(404);
        if ($sesion->modality !== 'in_person') {
            throw ValidationException::withMessages(['minutosSalida' => __('La marca de salida es solo para clases presenciales: la asistencia virtual se registra con el reporte de Meet.')]);
        }
        if ($sesion->exit_opened_at !== null) {
            throw ValidationException::withMessages(['minutosSalida' => __('La marca de salida de esta sesión ya se abrió.')]);
        }
        if (! Carbon::parse($sesion->session_date)->isToday()) {
            throw ValidationException::withMessages(['minutosSalida' => __('La marca de salida se abre el mismo día de la clase.')]);
        }

        DbContext::run(function () use ($sesion, $minutos) {
            if ($sesion->status === 'open') {
                $this->registrarCierre($sesion);
            }
            DB::table('attendance_sessions')->where('id', $sesion->id)->update(['status' => 'open', 'opened_at' => now(), 'exit_opened_at' => now(),
                'qr_validity_minutes' => $minutos, 'closed_at' => null, 'updated_at' => now()]);
        }, 'attendance_session.exit_opened');

        EvaluarAlertasAsistencia::dispatch($seccionId);
    }

    /**
     * ¿Hoy, a esta hora, cae un bloque del horario de la sección? Cuenta el margen antes del inicio y después del
     * fin. ASIS_BYPASS_WEEKEND quita la restricción para probar, salvo en producción (ADR-075).
     */
    public function dentroDelHorario(int $seccionId, ?CarbonInterface $momento = null): bool
    {
        if (config('lms.asistencia.bypass_horario') && ! app()->isProduction()) {
            return true;
        }
        $momento ??= now();
        $margen = (int) config('lms.asistencia.margen_horario_minutos', 15);
        $fecha = $momento->toDateString();

        return DB::table('section_schedules')->where('section_id', $seccionId)->where('weekday', $momento->isoWeekday())
            ->get(['start_time', 'end_time'])
            ->contains(fn (object $bloque) => $momento->between(
                Carbon::parse($fecha.' '.$bloque->start_time)->subMinutes($margen),
                Carbon::parse($fecha.' '.$bloque->end_time)->addMinutes($margen),
            ));
    }

    /**
     * Sesión: cada estudiante activo con su registro, conteos y rechazos.
     *
     * @return array{sesion: object, estudiantes: Collection<int, object>, rechazos: Collection<int, object>, conteo: array<string, int>, segundos: int, soloLectura: bool, fueraDeHorario: bool, motivoFueraHorario: ?string}
     */
    public function sesion(User $usuario, int $seccionId, string $ulid): array
    {
        $puedeOperar = $this->alcance->puedeEnSeccion($usuario, 'asistencia.sesion.abrir', $seccionId);
        if (! $puedeOperar && ! $this->alcance->puedeEnSeccion($usuario, 'asistencia.sesion.ver', $seccionId)) {
            throw new AuthorizationException(__('No tiene permiso para realizar esta acción.'));
        }
        $sesion = DB::table('attendance_sessions')->where('section_id', $seccionId)->where('ulid', $ulid)->first() ?? abort(404);
        if ($puedeOperar && $sesion->status === 'open' && now()->gt(Carbon::parse($sesion->opened_at)->addMinutes((int) $sesion->qr_validity_minutes))) {
            $this->cerrar($usuario, $seccionId, $ulid);
            $sesion = DB::table('attendance_sessions')->where('id', $sesion->id)->first();
        }

        $estudiantes = DB::table('enrollments as e')->join('users as u', 'u.id', '=', 'e.student_id')->leftJoin('student_profiles as p', 'p.user_id', '=', 'u.id')
            ->leftJoin('attendance_records as r', fn ($j) => $j->on('r.enrollment_id', '=', 'e.id')->where('r.session_id', $sesion->id))
            ->where('e.section_id', $seccionId)->where('e.status', 'active')->orderBy('u.last_name')
            ->get(['e.id as matricula', 'u.first_name', 'u.last_name', 'p.student_code', 'r.id as registro', 'r.status', 'r.method', 'r.recorded_at', 'r.exit_recorded_at', 'r.distance_m', 'r.correction_reason', 'r.meet_percent']);
        $motivoFueraHorario = $this->motivoFueraHorario($seccionId, (int) $sesion->id);

        return [
            'sesion' => $sesion,
            'estudiantes' => $estudiantes,
            'rechazos' => DB::table('attendance_scan_attempts as a')->join('users as u', 'u.id', '=', 'a.student_id')->where('a.session_id', $sesion->id)
                ->where('a.result', '!=', 'ok')->orderByDesc('a.occurred_at')->get(['a.result', 'a.distance_m', 'a.occurred_at', 'u.first_name', 'u.last_name']),
            'conteo' => $estudiantes->countBy(fn ($e) => $e->status ?? 'sin_registro')->all(),
            'segundos' => $sesion->status === 'open' ? max(0, (int) now()->diffInSeconds(Carbon::parse($sesion->opened_at)->addMinutes((int) $sesion->qr_validity_minutes), false)) : 0,
            'soloLectura' => ! $puedeOperar,
            // RF39: la apertura de la entrada; con la marca de salida, opened_at ya es la de la salida (ADR-079).
            'fueraDeHorario' => $motivoFueraHorario !== null
                || ($sesion->exit_opened_at === null && ! $this->dentroDelHorario($seccionId, Carbon::parse($sesion->opened_at))),
            'motivoFueraHorario' => $motivoFueraHorario,
        ];
    }

    /**
     * Motivo de abrir fuera del horario (ADR-075, RF39). Solo existe en la auditoría de PostgreSQL; quien llega aquí
     * ya tiene alcance sobre la sección, así que la RLS se abre solo para el departamento de esa sección (ADR-029).
     */
    private function motivoFueraHorario(int $seccionId, int $sesionId): ?string
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            return null;
        }
        $departamento = (int) DB::table('sections')->join('subjects', 'subjects.id', '=', 'sections.subject_id')->where('sections.id', $seccionId)->value('subjects.department_id');

        $motivo = DB::transaction(function () use ($departamento, $sesionId) {
            DbContext::auditScope(false, [$departamento]);

            return DB::table('audit_logs')->where('entity_type', 'attendance_sessions')->where('entity_id', $sesionId)
                ->where('event_type', 'attendance_session.opened')->whereNotNull('reason')->orderBy('occurred_at')->value('reason');
        });

        return $motivo !== null ? (string) $motivo : null;
    }

    /**
     * Marca o corrige a mano. Si ya había registro, es una corrección y exige motivo (queda auditada).
     */
    public function marcar(User $docente, int $seccionId, string $ulid, int $matriculaId, string $estado, ?string $motivo = null): void
    {
        $this->exigirEnSeccion($docente, 'asistencia.corregir', $seccionId);
        $this->exigirPeriodoActivo($seccionId);
        if (! array_key_exists($estado, self::ESTADOS)) {
            throw ValidationException::withMessages(['estado' => __('El estado de asistencia no es válido.')]);
        }
        $sesion = DB::table('attendance_sessions')->where('section_id', $seccionId)->where('ulid', $ulid)->first() ?? abort(404);
        DB::table('enrollments')->where('id', $matriculaId)->where('section_id', $seccionId)->where('status', 'active')->exists() || abort(404);
        $existente = DB::table('attendance_records')->where('session_id', $sesion->id)->where('enrollment_id', $matriculaId)->first();
        if ($existente && blank($motivo)) {
            throw ValidationException::withMessages(['motivo' => __('Corregir un registro exige un motivo.')]);
        }

        DbContext::run(function () use ($docente, $sesion, $seccionId, $matriculaId, $estado, $motivo, $existente) {
            if ($existente) {
                DB::table('attendance_records')->where('id', $existente->id)->update(['status' => $estado, 'corrected_by' => $docente->id, 'correction_reason' => $motivo, 'updated_at' => now()]);
            } else {
                DB::table('attendance_records')->insert(['session_id' => $sesion->id, 'section_id' => $seccionId, 'enrollment_id' => $matriculaId, 'status' => $estado,
                    'method' => 'manual', 'recorded_at' => now(), 'created_at' => now(), 'updated_at' => now()]);
            }
        }, $existente ? 'attendance.corrected' : 'attendance.manual', $motivo);

        EvaluarAlertasAsistencia::dispatch($seccionId);
    }

    /**
     * Segundos que dura el código temporal (`attendance_code_ttl_seconds`, ADR-095). Eran 30 s fijos (RF28): no
     * alcanzaban para dictarlo y escribirlo, sobre todo en la marca de salida (QA 01/12).
     */
    public static function vigenciaCodigo(): int
    {
        $segundos = (int) (json_decode((string) DB::table('system_settings')->where('key', 'attendance_code_ttl_seconds')->value('value'), true) ?? 120);

        return max(30, min($segundos, 600));
    }

    /**
     * Código temporal para un estudiante (RF28): 6 dígitos, solo para él, un uso, 30 s. Se guarda con hash.
     */
    public function generarCodigo(User $docente, int $seccionId, string $ulid, int $matriculaId): string
    {
        $this->exigirEnSeccion($docente, 'asistencia.codigo-temporal.generar', $seccionId);
        $this->exigirPeriodoActivo($seccionId);
        $sesion = DB::table('attendance_sessions')->where('section_id', $seccionId)->where('ulid', $ulid)->first() ?? abort(404);
        // La matrícula tiene que ser de este grupo y estar activa (RF28): no se emite código para otra sección ni para un retirado.
        DB::table('enrollments')->where('id', $matriculaId)->where('section_id', $seccionId)->where('status', 'active')->exists() || abort(404);
        if ($sesion->status !== 'open') {
            throw ValidationException::withMessages(['codigo' => __('La sesión ya cerró.')]);
        }
        // En la ventana de salida (ADR-079) el código marca la salida: lo que importa es si ya la marcó.
        $registro = DB::table('attendance_records')->where('session_id', $sesion->id)->where('enrollment_id', $matriculaId)->first(['id', 'exit_recorded_at']);
        if ($sesion->exit_opened_at === null && $registro !== null) {
            throw ValidationException::withMessages(['codigo' => __('El estudiante ya tiene registro en esta sesión.')]);
        }
        if ($sesion->exit_opened_at !== null && $registro?->exit_recorded_at !== null) {
            throw ValidationException::withMessages(['codigo' => __('El estudiante ya marcó su salida.')]);
        }
        $codigo = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        DbContext::run(function () use ($sesion, $matriculaId, $codigo, $docente) {
            DB::table('temporary_attendance_codes')->where('session_id', $sesion->id)->where('enrollment_id', $matriculaId)->whereNull('used_at')->delete();
            DB::table('temporary_attendance_codes')->insert(['session_id' => $sesion->id, 'enrollment_id' => $matriculaId, 'code_hash' => hash('sha256', $codigo),
                'expires_at' => now()->addSeconds(self::vigenciaCodigo()), 'issued_by' => $docente->id, 'created_at' => now()]);
        }, 'attendance.code_issued');

        return $codigo;
    }

    /**
     * El estudiante ingresa el código temporal que le dictó el docente. En la ventana de salida marca la salida (ADR-079).
     *
     * @return array{materia: string, salida: bool}
     */
    public function usarCodigo(User $estudiante, string $codigo): array
    {
        $this->alcance->exigir($estudiante, 'asistencia.marcar');
        $hash = hash('sha256', trim($codigo));
        $fila = DB::table('temporary_attendance_codes as t')->join('enrollments as e', 'e.id', '=', 't.enrollment_id')
            ->join('attendance_sessions as s', 's.id', '=', 't.session_id')->join('sections', 'sections.id', '=', 's.section_id')->join('subjects', 'subjects.id', '=', 'sections.subject_id')
            ->where('e.student_id', $estudiante->id)->where('e.status', 'active')->where('t.code_hash', $hash)->whereNull('t.used_at')
            ->first(['t.id', 't.expires_at', 't.session_id', 't.enrollment_id', 's.section_id', 's.status', 's.opened_at', 's.late_after_minutes', 's.exit_opened_at', 'subjects.code']);

        // Mensajes distintos para cada caso (QA 01/12): antes todo decía «vencido» y no se sabía si el código estaba mal
        // escrito, si se pasó el tiempo o si la ventana de la sesión ya había cerrado.
        if (! $fila) {
            throw ValidationException::withMessages(['codigo' => __('El código no es correcto o ya se usó. Revíselo o pida otro a su docente.')]);
        }
        if ($fila->status !== 'open') {
            throw ValidationException::withMessages(['codigo' => __('La sesión de asistencia ya cerró: pida a su docente que corrija su registro.')]);
        }
        if (now()->gt(Carbon::parse($fila->expires_at))) {
            throw ValidationException::withMessages(['codigo' => __('El código venció. Pida otro a su docente.')]);
        }
        if (! self::periodoActivo((int) $fila->section_id)) {
            throw ValidationException::withMessages(['codigo' => __('El período académico de este grupo no está activo: su asistencia ya no se puede modificar.')]);
        }
        $tarde = now()->gt(Carbon::parse($fila->opened_at)->addMinutes((int) $fila->late_after_minutes));

        DbContext::run(function () use ($fila, $tarde) {
            $usado = DB::table('temporary_attendance_codes')->where('id', $fila->id)->whereNull('used_at')->update(['used_at' => now()]);
            if ($usado === 0) {
                throw ValidationException::withMessages(['codigo' => __('El código no es correcto o ya se usó. Revíselo o pida otro a su docente.')]);
            }
            if ($fila->exit_opened_at !== null) {
                $this->registrarSalida((int) $fila->session_id, (int) $fila->section_id, (int) $fila->enrollment_id, 'code')
                    || throw ValidationException::withMessages(['codigo' => __('Ya marcó su salida en esta sesión.')]);

                return;
            }
            // Entre emitir y usar el código pudo marcar por QR o el docente a mano: se avisa en vez de chocar con el UNIQUE.
            if (DB::table('attendance_records')->where('session_id', $fila->session_id)->where('enrollment_id', $fila->enrollment_id)->exists()) {
                throw ValidationException::withMessages(['codigo' => __('Ya tiene registrada la asistencia de esta sesión.')]);
            }
            DB::table('attendance_records')->insert(['session_id' => $fila->session_id, 'section_id' => $fila->section_id, 'enrollment_id' => $fila->enrollment_id,
                'status' => $tarde ? 'late' : 'present', 'method' => 'code', 'recorded_at' => now(), 'created_at' => now(), 'updated_at' => now()]);
        }, 'attendance.code_used');
        EvaluarAlertasAsistencia::dispatch((int) $fila->section_id);

        return ['materia' => (string) $fila->code, 'salida' => $fila->exit_opened_at !== null];
    }

    /**
     * Cierra la sesión: quienes no marcaron quedan ausentes.
     */
    public function cerrar(User $docente, int $seccionId, string $ulid): void
    {
        $this->exigirEnSeccion($docente, 'asistencia.sesion.abrir', $seccionId);
        $sesion = DB::table('attendance_sessions')->where('section_id', $seccionId)->where('ulid', $ulid)->where('status', 'open')->first();
        if (! $sesion) {
            return;
        }
        DbContext::run(fn () => $this->registrarCierre($sesion), 'attendance_session.closed');

        EvaluarAlertasAsistencia::dispatch($seccionId);
    }

    /**
     * Cierra las sesiones abiertas cuya vigencia ya pasó, como si el docente las hubiera cerrado. Idempotente: solo
     * toma sesiones todavía abiertas. Sin este cierre, una sesión olvidada seguía «abierta» días después: el inicio
     * la ofrecía como la de hoy y no dejaba abrir otra.
     */
    public function cerrarVencidas(): int
    {
        $cerradas = collect();
        foreach ($this->vencidas() as $sesion) {
            // Una sesión que falla no detiene el cierre de las demás: se reporta y se sigue.
            try {
                DbContext::system(fn () => $this->registrarCierre($sesion), 'attendance_session.closed');
                $cerradas->push($sesion);
            } catch (Throwable $e) {
                report($e);
            }
        }
        $cerradas->pluck('section_id')->unique()->each(fn ($seccion) => EvaluarAlertasAsistencia::dispatch((int) $seccion));

        return $cerradas->count();
    }

    /**
     * Sesiones abiertas cuya vigencia ya pasó.
     *
     * @return Collection<int, \stdClass>
     */
    private function vencidas(?int $seccionId = null): Collection
    {
        return DB::table('attendance_sessions')->where('status', 'open')
            ->when($seccionId, fn ($q) => $q->where('section_id', $seccionId))
            ->get(['id', 'ulid', 'section_id', 'opened_at', 'qr_validity_minutes', 'exit_opened_at'])
            ->filter(fn (object $s) => now()->gt(Carbon::parse($s->opened_at)->addMinutes((int) $s->qr_validity_minutes)))
            ->values();
    }

    /**
     * Quienes no marcaron quedan ausentes y la sesión pasa a cerrada. Al cerrar la ventana de salida (ADR-079) se
     * recalcula cada registro: con entrada y salida queda el estado de la entrada; con una sola, tarde; sin ninguna,
     * ausente. Una corrección del docente a Presente o Tarde hecha antes vale como marca de entrada; las justificadas no
     * se tocan (ADR-079). Va dentro del DbContext de quien la llama.
     */
    private function registrarCierre(object $sesion): void
    {
        // Con el período ya cerrado no se escriben ausentes (el trigger los rechazaría, AC203): solo se cierra la sesión.
        $activo = self::periodoActivo((int) $sesion->section_id);
        $faltan = ! $activo ? collect() : DB::table('enrollments')->where('section_id', $sesion->section_id)->where('status', 'active')
            ->whereNotIn('id', DB::table('attendance_records')->where('session_id', $sesion->id)->select('enrollment_id'))->pluck('id');
        foreach ($faltan as $matricula) {
            DB::table('attendance_records')->insert(['session_id' => $sesion->id, 'section_id' => $sesion->section_id, 'enrollment_id' => $matricula, 'status' => 'absent',
                'method' => 'manual', 'recorded_at' => now(), 'created_at' => now(), 'updated_at' => now()]);
        }
        if ($activo && $sesion->exit_opened_at !== null) {
            $registros = DB::table('attendance_records')->where('session_id', $sesion->id);
            // Entrada sin salida: tarde. Salida sin entrada (ausente al cerrar la entrada): tarde. La entrada puede ser la
            // marca del estudiante o la corrección del docente; las justificadas no entran en ninguna de las dos.
            (clone $registros)->where('status', 'present')->whereNull('exit_recorded_at')->update(['status' => 'late', 'updated_at' => now()]);
            (clone $registros)->where('status', 'absent')->whereNotNull('exit_recorded_at')->update(['status' => 'late', 'updated_at' => now()]);
        }
        DB::table('attendance_sessions')->where('id', $sesion->id)->where('status', 'open')->update(['status' => 'closed', 'closed_at' => now(), 'updated_at' => now()]);
    }

    /**
     * Marca la salida de un estudiante (ADR-079). Quien no tenía registro lo obtiene como tarde: tiene la salida pero
     * no la entrada. Devuelve false si ya había marcado la salida. Va dentro del DbContext de quien la llama.
     *
     * @param  array<string, mixed>  $extra  Columnas del registro nuevo, como la distancia y el dispositivo del QR.
     */
    public static function registrarSalida(int $sesionId, int $seccionId, int $matriculaId, string $metodo, array $extra = []): bool
    {
        $registro = DB::table('attendance_records')->where('session_id', $sesionId)->where('enrollment_id', $matriculaId)->first(['id', 'exit_recorded_at']);
        if ($registro === null) {
            DB::table('attendance_records')->insert(['session_id' => $sesionId, 'section_id' => $seccionId, 'enrollment_id' => $matriculaId, 'status' => 'late',
                'method' => $metodo, 'recorded_at' => now(), 'exit_recorded_at' => now(), 'created_at' => now(), 'updated_at' => now()] + $extra);

            return true;
        }

        return DB::table('attendance_records')->where('id', $registro->id)->whereNull('exit_recorded_at')->update(['exit_recorded_at' => now(), 'updated_at' => now()]) === 1;
    }

    /**
     * Restringe una consulta de `attendance_sessions` a las que siguen vigentes: abiertas y de los últimos
     * 15 minutos. El cierre de las vencidas corre cada minuto; esto evita mostrar una vieja mientras tanto.
     *
     * @param  Builder  $consulta
     */
    public static function soloVigentes($consulta, string $tabla = 'attendance_sessions'): mixed
    {
        return $consulta->where("{$tabla}.status", 'open')
            ->where("{$tabla}.opened_at", '>=', now()->subMinutes(self::VIGENCIA_MAXIMA_MINUTOS));
    }

    public function justificar(User $estudiante, int $registroId, string $motivo, ?UploadedFile $documento): void
    {
        $this->alcance->exigir($estudiante, 'asistencia.marcar');
        $registro = DB::table('attendance_records as r')->join('enrollments as e', 'e.id', '=', 'r.enrollment_id')
            ->where('r.id', $registroId)->where('e.student_id', $estudiante->id)->first(['r.id', 'r.status']) ?? abort(404);
        if ($registro->status !== 'absent') {
            throw ValidationException::withMessages(['motivoJustificacion' => __('Solo se justifican las inasistencias.')]);
        }
        if (DB::table('attendance_justifications')->where('record_id', $registroId)->whereIn('status', ['pending', 'accepted'])->exists()) {
            throw ValidationException::withMessages(['motivoJustificacion' => __('Esa inasistencia ya tiene una justificación.')]);
        }
        $ruta = $documento?->store('justificaciones');
        DbContext::run(fn () => DB::table('attendance_justifications')->insert(['record_id' => $registroId, 'reason' => $motivo, 'file_path' => $ruta ?: null,
            'status' => 'pending', 'created_at' => now(), 'updated_at' => now()]), 'attendance.justification_submitted');
    }

    /**
     * Justificaciones pendientes del docente: las de una sesión concreta si se indica `$sesionId`, o las de toda la
     * sección si no (RF19).
     *
     * @return Collection<int, object>
     */
    public function justificacionesPendientes(User $docente, int $seccionId, ?int $sesionId = null): Collection
    {
        $this->exigirEnSeccion($docente, 'asistencia.corregir', $seccionId);

        return DB::table('attendance_justifications as j')->join('attendance_records as r', 'r.id', '=', 'j.record_id')->join('attendance_sessions as s', 's.id', '=', 'r.session_id')
            ->join('enrollments as e', 'e.id', '=', 'r.enrollment_id')->join('users as u', 'u.id', '=', 'e.student_id')
            ->where('r.section_id', $seccionId)->where('j.status', 'pending')
            ->when($sesionId !== null, fn ($q) => $q->where('r.session_id', $sesionId))
            ->orderBy('j.created_at')
            ->get(['j.id', 'j.reason', 'j.file_path', 's.ulid as sesion_ulid', 's.session_date', 'u.first_name', 'u.last_name']);
    }

    public function revisarJustificacion(User $docente, int $seccionId, int $justificacionId, bool $aceptar): void
    {
        $this->exigirEnSeccion($docente, 'asistencia.corregir', $seccionId);
        $this->exigirPeriodoActivo($seccionId);
        $j = DB::table('attendance_justifications as j')->join('attendance_records as r', 'r.id', '=', 'j.record_id')
            ->where('j.id', $justificacionId)->where('r.section_id', $seccionId)->where('j.status', 'pending')->first(['j.id', 'j.record_id', 'j.reason']) ?? abort(404);

        DbContext::run(function () use ($docente, $j, $aceptar) {
            DB::table('attendance_justifications')->where('id', $j->id)->update(['status' => $aceptar ? 'accepted' : 'rejected', 'reviewed_by' => $docente->id, 'reviewed_at' => now(), 'updated_at' => now()]);
            if ($aceptar) {
                DB::table('attendance_records')->where('id', $j->record_id)->update(['status' => 'justified', 'corrected_by' => $docente->id, 'correction_reason' => __('Justificación aceptada: :m', ['m' => $j->reason]), 'updated_at' => now()]);
            }
        }, $aceptar ? 'attendance.justification_accepted' : 'attendance.justification_rejected');

        if ($aceptar) {
            EvaluarAlertasAsistencia::dispatch($seccionId);
        }
    }

    /**
     * Modalidad que fija para la sección un cambio de modalidad aprobado en esa fecha (RF32), o null si no hay. Vale el
     * de la sección, el de una carrera de su asignatura o el de toda la facultad; si hay varios, manda el más cercano.
     */
    public function modalidadAprobada(int $seccionId, string $fecha): ?string
    {
        $carreras = self::carrerasDeSeccion($seccionId);

        $modalidad = DB::table('class_cancellations')->where('status', 'approved')->where('kind', 'modality_change')->whereDate('date', $fecha)
            ->where(fn ($q) => $q->where('scope', 'faculty')
                ->orWhere(fn ($s) => $s->where('scope', 'section')->where('section_id', $seccionId))
                ->orWhere(fn ($c) => $c->where('scope', 'career')->whereIn('career_id', $carreras)))
            ->orderByRaw("case scope when 'section' then 0 when 'career' then 1 else 2 end")->value('new_modality');

        return $modalidad === null ? null : (string) $modalidad;
    }

    /**
     * El docente pide cancelar una clase o cambiar su modalidad (RF32); la aprueba el Coordinador.
     */
    public function solicitarCancelacion(User $docente, int $seccionId, string $fecha, string $tipo, string $motivo, ?string $modalidad = null): void
    {
        $this->exigirEnSeccion($docente, 'clases.solicitar-cancelacion', $seccionId);
        if ($tipo === 'modality_change' && ! in_array($modalidad, ['virtual', 'in_person'], true)) {
            throw ValidationException::withMessages(['tipoCancelacion' => __('Indique la nueva modalidad: presencial o virtual.')]);
        }
        DbContext::run(fn () => DB::table('class_cancellations')->insert(['scope' => 'section', 'section_id' => $seccionId, 'date' => $fecha, 'kind' => $tipo,
            'new_modality' => $tipo === 'modality_change' ? $modalidad : null, 'reason' => $motivo, 'status' => 'requested', 'requested_by' => $docente->id,
            'created_at' => now(), 'updated_at' => now()]), 'class_cancellation.requested', $motivo);
    }

    /**
     * Solicitudes y cancelaciones (Coordinador: su carrera; Administrador: todas).
     *
     * @return Collection<int, object>
     */
    public function cancelaciones(User $actor, string $estado = 'requested'): Collection
    {
        $alcance = $this->alcance->exigir($actor, 'clases.cancelar');
        $consulta = DB::table('class_cancellations as c')->leftJoin('sections', 'sections.id', '=', 'c.section_id')->leftJoin('subjects', 'subjects.id', '=', 'sections.subject_id')
            ->leftJoin('careers', 'careers.id', '=', 'c.career_id')->join('users as u', 'u.id', '=', 'c.requested_by')
            ->when($estado === 'requested', fn ($q) => $q->where('c.status', 'requested'), fn ($q) => $q->where('c.status', '!=', 'requested'))
            ->orderBy('c.date')
            ->select('c.*', 'subjects.code', 'sections.code as grupo', 'careers.code as carrera', DB::raw("u.first_name || ' ' || u.last_name as solicitante"));

        if ($alcance === 'C') {
            $secciones = $this->alcance->secciones(DB::table('sections')->select('sections.id'), $actor, 'clases.cancelar');
            $consulta->where(fn ($q) => $q->whereIn('c.section_id', $secciones)->orWhereIn('c.career_id', $this->alcance->carreras($actor)));
        }

        return $consulta->get();
    }

    /**
     * El Coordinador o el Administrador aprueba o rechaza la solicitud. Al aprobarla se avisa a los afectados (RF32).
     */
    public function resolverCancelacion(User $actor, int $id, bool $aprobar): void
    {
        $solicitud = $this->cancelaciones($actor)->firstWhere('id', $id) ?? abort(404);
        DbContext::run(fn () => DB::table('class_cancellations')->where('id', $id)->update(['status' => $aprobar ? 'approved' : 'rejected', 'approved_by' => $actor->id, 'updated_at' => now()]),
            $aprobar ? 'class_cancellation.approved' : 'class_cancellation.rejected', $solicitud->reason);

        if ($aprobar) {
            ClaseCancelada::dispatch($id);
        }
    }

    /**
     * Cancelación directa de la facultad (Administrador) o de una carrera (Coordinador).
     */
    public function cancelarDirecto(User $actor, string $fecha, string $motivo): void
    {
        $alcance = $this->alcance->exigir($actor, 'clases.cancelar');
        $carrera = $alcance === 'C' ? ($this->alcance->carreras($actor)[0] ?? throw new AuthorizationException(__('No tiene permiso para realizar esta acción.'))) : null;
        $id = DbContext::run(fn () => DB::table('class_cancellations')->insertGetId(['scope' => $carrera ? 'career' : 'faculty', 'career_id' => $carrera, 'date' => $fecha, 'kind' => 'cancellation',
            'reason' => $motivo, 'status' => 'approved', 'requested_by' => $actor->id, 'approved_by' => $actor->id, 'created_at' => now(), 'updated_at' => now()]), 'class_cancellation.created', $motivo);

        ClaseCancelada::dispatch((int) $id);
    }

    /**
     * Abre y cierra las alertas de inasistencia de las matrículas activas de la sección, por cómputo (RF22). Lo
     * llama el job EvaluarAlertasAsistencia; es idempotente: con los mismos registros no cambia nada.
     *
     * Una alerta se abre cuando el porcentaje del cómputo baja del umbral y se cierra cuando lo vuelve a superar.
     * El aviso al estudiante sale una sola vez por umbral y cómputo (RNF12): si la alerta se cerró y se vuelve a
     * abrir, ya no avisa. Si de una vez cruza el preventivo y el crítico, sale un solo aviso, el crítico, y el
     * preventivo queda como avisado.
     *
     * @return int Alertas abiertas en esta evaluación.
     */
    public function evaluarAlertas(int $seccionId): int
    {
        $umbrales = self::umbralesDeAlerta();
        $porcentajes = DB::table('attendance_records as r')->join('attendance_sessions as s', 's.id', '=', 'r.session_id')
            ->join('enrollments as e', 'e.id', '=', 'r.enrollment_id')->where('r.section_id', $seccionId)->where('e.status', 'active')
            ->groupBy('r.enrollment_id', 's.grading_component_id')
            ->get(['r.enrollment_id', 's.grading_component_id', DB::raw(self::porcentajeSql().' as porcentaje')]);
        $abiertas = DB::table('academic_alerts')->whereIn('enrollment_id', $porcentajes->pluck('enrollment_id')->unique())
            ->whereIn('alert_type', array_keys($umbrales))->whereNull('closed_at')->get();

        $nuevas = DbContext::system(function () use ($porcentajes, $abiertas, $umbrales) {
            $nuevas = [];
            foreach ($porcentajes as $p) {
                $porcentaje = $p->porcentaje === null ? null : (float) $p->porcentaje;
                $aviso = null;
                foreach ($umbrales as $tipo => $umbral) {
                    $abierta = $abiertas->first(fn ($a) => (int) $a->enrollment_id === (int) $p->enrollment_id && $a->alert_type === $tipo
                        && (int) $a->grading_component_id === (int) $p->grading_component_id);
                    $baja = $porcentaje !== null && $porcentaje < $umbral;

                    if ($baja && ! $abierta) {
                        $avisada = DB::table('academic_alerts')->where('enrollment_id', $p->enrollment_id)->where('alert_type', $tipo)
                            ->where('grading_component_id', $p->grading_component_id)->whereNotNull('notified_at')->exists();
                        $avisar = in_array($tipo, self::ALERTAS_CON_AVISO, true) && ! $avisada;
                        $id = DB::table('academic_alerts')->insertGetId(['enrollment_id' => $p->enrollment_id, 'alert_type' => $tipo,
                            'grading_component_id' => $p->grading_component_id, 'opened_at' => now(), 'notified_at' => $avisar ? now() : null]);
                        if ($avisar) {
                            // Los umbrales van de menos a más grave: el último que se abre es el que se avisa.
                            $aviso = [$id, $porcentaje];
                        }
                    }
                    if (! $baja && $abierta) {
                        DB::table('academic_alerts')->where('id', $abierta->id)->update(['closed_at' => now()]);
                    }
                }
                if ($aviso !== null) {
                    $nuevas[] = $aviso;
                }
            }

            return $nuevas;
        }, 'academic_alert.evaluated');

        foreach ($nuevas as [$id, $porcentaje]) {
            AlertaAsistenciaAbierta::dispatch((int) $id, $porcentaje);
        }

        return count($nuevas);
    }

    /**
     * Umbrales vigentes de las alertas (RF22): preventivo y crítico de `attendance_alert_thresholds` y el mínimo de
     * `min_attendance_percent`, con 85, 78 y 75 si faltan.
     *
     * @return array<string, float>
     */
    public static function umbralesDeAlerta(): array
    {
        $ajuste = fn (string $clave) => json_decode((string) DB::table('system_settings')->where('key', $clave)->value('value'), true);
        [$preventivo, $critico] = array_pad((array) ($ajuste('attendance_alert_thresholds') ?? []), 2, null);

        return [
            'attendance_85' => (float) ($preventivo ?? self::ALERTAS['attendance_85']),
            'attendance_78' => (float) ($critico ?? self::ALERTAS['attendance_78']),
            'attendance_75' => (float) ($ajuste('min_attendance_percent') ?? self::ALERTAS['attendance_75']),
        ];
    }

    /**
     * Secciones del período activo que alcanza una cancelación (RF32): la sección, las de una carrera o todas.
     *
     * @return Collection<int, int>
     */
    public static function seccionesDeCancelacion(object $cancelacion): Collection
    {
        return DB::table('sections')->join('academic_periods as p', 'p.id', '=', 'sections.period_id')->where('p.status', 'active')
            ->when($cancelacion->scope === 'section', fn ($q) => $q->where('sections.id', $cancelacion->section_id))
            ->when($cancelacion->scope === 'career', fn ($q) => $q->whereIn('sections.id', app(Alcance::class)->seccionesDeCarreras([(int) $cancelacion->career_id])))
            ->pluck('sections.id')->map(fn ($id) => (int) $id);
    }

    /**
     * Carreras de un grupo: todas las que llevan su materia en el plan (ADR-080).
     *
     * @return Collection<int, int>
     */
    public static function carrerasDeSeccion(int $seccionId): Collection
    {
        return collect(Alcance::carrerasDeSeccion($seccionId));
    }

    /**
     * @return Collection<int, object>
     */
    public function areas(User $admin): Collection
    {
        $this->alcance->exigir($admin, 'areas-asistencia.gestionar');

        return DB::table('attendance_areas')->orderBy('name')->get();
    }

    public function guardarArea(User $admin, ?int $id, string $nombre, float $lat, float $lng, int $radio): void
    {
        $this->alcance->exigir($admin, 'areas-asistencia.gestionar');
        if ($lat < -90 || $lat > 90 || $lng < -180 || $lng > 180 || $radio < 10 || $radio > 5000) {
            throw ValidationException::withMessages(['radio' => __('Revise las coordenadas y el radio (entre 10 y 5 000 m).')]);
        }
        $this->escribirArea($id, ['name' => $nombre, 'area_type' => 'circle', 'center_lat' => $lat, 'center_lng' => $lng, 'radius_m' => $radio, 'polygon' => null]);
    }

    /**
     * Área por polígono (RF26): de 3 a 50 vértices [[lat, lng], …] con coordenadas válidas y sin lados que se
     * crucen. Guarda su centroide en center_lat y center_lng para la lista y el mapa; no lleva radio. El margen por
     * la imprecisión del GPS va dentro del dibujo: el polígono no tiene otra columna donde guardarlo.
     *
     * @param  array<int, mixed>  $vertices
     */
    public function guardarPoligono(User $admin, ?int $id, string $nombre, array $vertices): void
    {
        $this->alcance->exigir($admin, 'areas-asistencia.gestionar');
        // Un vértice que no son dos números queda en INF y lo rechaza la validación de rango.
        $vertices = array_values(array_map(fn (mixed $v) => is_array($v) && is_numeric($v[0] ?? null) && is_numeric($v[1] ?? null)
            ? [(float) $v[0], (float) $v[1]] : [INF, INF], $vertices));
        if (count($vertices) > 1 && $vertices[0] === $vertices[count($vertices) - 1]) {
            array_pop($vertices); // Un GeoJSON repite el primer vértice al final para cerrar el anillo.
        }

        if (count($vertices) < self::VERTICES_MIN || count($vertices) > self::VERTICES_MAX) {
            throw ValidationException::withMessages(['vertices' => __('El polígono necesita entre :min y :max vértices; tiene :n.', ['min' => self::VERTICES_MIN, 'max' => self::VERTICES_MAX, 'n' => count($vertices)])]);
        }
        foreach ($vertices as [$lat, $lng]) {
            if (! is_finite($lat) || ! is_finite($lng) || $lat < -90 || $lat > 90 || $lng < -180 || $lng > 180) {
                throw ValidationException::withMessages(['vertices' => __('Hay un vértice con coordenadas fuera de rango.')]);
            }
        }
        if ($this->geocerca->seCruza($vertices)) {
            throw ValidationException::withMessages(['vertices' => __('Los lados del polígono se cruzan. Dibújelo siguiendo el contorno, sin volver sobre sus pasos.')]);
        }

        [$lat, $lng] = $this->geocerca->centroide($vertices);
        $this->escribirArea($id, ['name' => $nombre, 'area_type' => 'polygon', 'center_lat' => round($lat, 7), 'center_lng' => round($lng, 7), 'radius_m' => null,
            'polygon' => json_encode($vertices)]);
    }

    /**
     * Crea o actualiza el área. Al cambiar de forma se vacían los campos de la otra, para que el CHECK de
     * attendance_areas_shape se cumpla.
     *
     * @param  array<string, mixed>  $fila
     */
    private function escribirArea(?int $id, array $fila): void
    {
        $fila['updated_at'] = now();
        DbContext::run(fn () => $id ? DB::table('attendance_areas')->where('id', $id)->update($fila) : DB::table('attendance_areas')->insert($fila + ['is_active' => true, 'created_at' => now()]), 'attendance_area.saved');
    }

    public function alternarArea(User $admin, int $id): void
    {
        $this->alcance->exigir($admin, 'areas-asistencia.gestionar');
        DbContext::run(fn () => DB::table('attendance_areas')->where('id', $id)->update(['is_active' => DB::raw('not is_active'), 'updated_at' => now()]), 'attendance_area.toggled');
    }

    /**
     * @param  Collection<int, object>  $registros
     */
    private function porcentaje(Collection $registros): ?float
    {
        // Los registros de un día cancelado (RF32) y las justificadas (ADR-030) no cuentan.
        $registros = $registros->filter(fn ($r) => (bool) $r->cuenta && $r->status !== 'justified');
        if ($registros->isEmpty()) {
            return null;
        }
        $puntos = $registros->sum(fn ($r) => match ($r->status) {
            'present' => 1, 'late' => 0.5, default => 0
        });

        return round(100 * $puntos / $registros->count(), 1);
    }

    /**
     * ¿El período del grupo está activo? La asistencia solo se escribe entonces: con el período cerrado, el trigger
     * `fn_block_closed_period` la rechaza (AC203), y en `planned` aún no hay clases.
     */
    public static function periodoActivo(int $seccionId): bool
    {
        return DB::table('sections')->join('academic_periods as p', 'p.id', '=', 'sections.period_id')
            ->where('sections.id', $seccionId)->where('p.status', 'active')->exists();
    }

    /**
     * @throws ValidationException
     */
    public static function exigirPeriodoActivo(int $seccionId): void
    {
        if (! self::periodoActivo($seccionId)) {
            throw ValidationException::withMessages(['periodo' => __('El período académico de este grupo no está activo: su asistencia ya no se puede modificar.')]);
        }
    }

    /**
     * Permiso con alcance sobre la sección; sin él, 403 (ADR-026).
     *
     * @throws AuthorizationException
     */
    private function exigirEnSeccion(User $usuario, string $permiso, int $seccionId): void
    {
        if (! $this->alcance->puedeEnSeccion($usuario, $permiso, $seccionId)) {
            throw new AuthorizationException(__('No tiene permiso para realizar esta acción.'));
        }
    }

    private function matricula(User $usuario, int $seccionId): ?int
    {
        $id = DB::table('enrollments')->where('student_id', $usuario->id)->where('section_id', $seccionId)->where('status', 'active')->value('id');

        return $id === null ? null : (int) $id;
    }
}
