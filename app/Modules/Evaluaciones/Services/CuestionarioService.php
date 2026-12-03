<?php

namespace App\Modules\Evaluaciones\Services;

use App\Models\User;
use App\Modules\Calificaciones\Jobs\EvaluarRiesgoAcademico;
use App\Modules\Calificaciones\Services\CalificacionService;
use App\Modules\Evaluaciones\Events\IntentoCalificado;
use App\Modules\Evaluaciones\Events\RevisionCuestionarioPublicada;
use App\Support\Alcance;
use App\Support\DbContext;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Cuestionarios (RF16, ADR-009; Flujo Resolución de cuestionario) y bancos de preguntas.
 * Cuatro tipos: opción múltiple, verdadero/falso, respuesta corta y ensayo. El tiempo lo controla el
 * servidor (deadline_at); las respuestas se guardan solas; los ensayos los califica el docente.
 */
class CuestionarioService
{
    public const TIPOS = ['multiple_choice' => 'Opción múltiple', 'true_false' => 'Verdadero / falso', 'short_answer' => 'Respuesta corta', 'essay' => 'Ensayo'];

    public function __construct(private Alcance $alcance, private ActividadService $actividades, private CalificacionService $calificaciones, private ProrrogaService $prorrogas) {}

    /**
     * Bancos propios y compartidos conmigo.
     *
     * @return Collection<int, object>
     */
    public function bancos(User $docente): Collection
    {
        $this->alcance->exigir($docente, 'banco-preguntas.gestionar');

        return DB::table('question_banks as b')->leftJoin('subjects', 'subjects.id', '=', 'b.subject_id')->join('users as u', 'u.id', '=', 'b.owner_id')
            ->where(fn ($q) => $q->where('b.owner_id', $docente->id)->orWhereIn('b.id', DB::table('question_bank_shares')->where('user_id', $docente->id)->select('bank_id')))
            ->select('b.*', 'subjects.code', DB::raw("u.first_name || ' ' || u.last_name as dueno"), DB::raw('(select count(*) from questions q where q.bank_id = b.id) as preguntas'))
            ->orderBy('b.name')->get();
    }

    /**
     * Renombra el banco o le cambia la asignatura. Solo el dueño: un banco compartido no se edita desde fuera.
     */
    public function renombrarBanco(User $docente, int $bancoId, string $nombre, ?int $asignaturaId): void
    {
        $this->exigirDuenoDelBanco($docente, $bancoId);

        DbContext::run(fn () => DB::table('question_banks')->where('id', $bancoId)
            ->update(['name' => $nombre, 'subject_id' => $asignaturaId, 'updated_at' => now()]), 'question_bank.updated');
    }

    /**
     * Borra el banco con sus preguntas. Solo el dueño, y nunca si algún cuestionario lo sortea: esas preguntas
     * son las que ya respondieron o van a responder los estudiantes.
     *
     * @throws ValidationException
     */
    public function eliminarBanco(User $docente, int $bancoId): void
    {
        $this->exigirDuenoDelBanco($docente, $bancoId);

        if (DB::table('quiz_question_rules')->where('bank_id', $bancoId)->exists()) {
            throw ValidationException::withMessages(['banco' => __('No se puede borrar: hay cuestionarios que sortean preguntas de este banco.')]);
        }

        DbContext::run(function () use ($bancoId) {
            $preguntas = DB::table('questions')->where('bank_id', $bancoId)->pluck('id');
            DB::table('question_options')->whereIn('question_id', $preguntas)->delete();
            DB::table('questions')->where('bank_id', $bancoId)->delete();
            DB::table('question_bank_shares')->where('bank_id', $bancoId)->delete();
            DB::table('question_banks')->where('id', $bancoId)->delete();
        }, 'question_bank.deleted');
    }

    /**
     * El dueño del banco, o 403. Compartirlo da acceso de lectura, no de administración.
     */
    private function exigirDuenoDelBanco(User $docente, int $bancoId): void
    {
        $this->alcance->exigir($docente, 'banco-preguntas.gestionar');
        $banco = DB::table('question_banks')->where('id', $bancoId)->first(['owner_id']) ?? abort(404);
        abort_unless((int) $banco->owner_id === $docente->id, 403);
    }

    /**
     * Los temas que de verdad existen en un banco, para elegirlos en vez de escribirlos.
     *
     * @return Collection<int, string>
     */
    public function temasDelBanco(User $docente, int $bancoId): Collection
    {
        // bancos() ya filtra por los suyos y los compartidos con él; si no está, 404.
        $this->bancos($docente)->firstWhere('id', $bancoId) ?? abort(404);

        return DB::table('questions')->where('bank_id', $bancoId)->whereNotNull('topic')->where('topic', '!=', '')
            ->distinct()->orderBy('topic')->pluck('topic');
    }

    public function crearBanco(User $docente, string $nombre, ?int $asignaturaId): int
    {
        $this->alcance->exigir($docente, 'banco-preguntas.gestionar');

        return DbContext::run(fn () => DB::table('question_banks')->insertGetId(['owner_id' => $docente->id, 'subject_id' => $asignaturaId, 'name' => $nombre, 'created_at' => now(), 'updated_at' => now()]), 'question_bank.created');
    }

    /**
     * @return array{banco: object, preguntas: Collection<int, object>, esDueno: bool, compartidoCon: Collection<int, object>}
     */
    public function banco(User $docente, int $bancoId): array
    {
        $banco = $this->bancos($docente)->firstWhere('id', $bancoId) ?? abort(404);
        $preguntas = DB::table('questions')->where('bank_id', $bancoId)->orderBy('id')->get()
            ->each(fn ($p) => $p->opciones = DB::table('question_options')->where('question_id', $p->id)->orderBy('position')->get(['text', 'is_correct']));

        return [
            'banco' => $banco,
            'preguntas' => $preguntas,
            'esDueno' => (int) $banco->owner_id === $docente->id,
            'compartidoCon' => DB::table('question_bank_shares')->join('users', 'users.id', '=', 'question_bank_shares.user_id')->where('bank_id', $bancoId)
                ->get(['users.id', 'users.first_name', 'users.last_name']),
        ];
    }

    /**
     * @param  array{tipo: string, enunciado: string, tema?: string|null, opciones?: array<int, string>, correcta?: int|string|null, aceptadas?: string|null, justificacion?: string|null, puntos?: float|int|string|null}  $datos  puntos: valor de la pregunta, de más de 0 a 10 (1 si no se envía)
     */
    public function agregarPregunta(User $docente, int $bancoId, array $datos): void
    {
        $this->banco($docente, $bancoId);
        $opciones = match ($datos['tipo']) {
            'true_false' => [__('Verdadero'), __('Falso')],
            'multiple_choice' => array_values(array_filter(array_map('trim', $datos['opciones'] ?? []))),
            default => [],
        };
        if ($datos['tipo'] === 'multiple_choice' && count($opciones) < 2) {
            throw ValidationException::withMessages(['opciones' => __('Escriba al menos dos opciones.')]);
        }
        $correcta = (int) ($datos['correcta'] ?? 0);
        if ($opciones !== [] && ! isset($opciones[$correcta])) {
            throw ValidationException::withMessages(['correcta' => __('Marque la opción correcta.')]);
        }
        $puntos = isset($datos['puntos']) ? (float) $datos['puntos'] : 1.0;
        if ($puntos <= 0 || $puntos > 10) {
            throw ValidationException::withMessages(['puntos' => __('El puntaje debe ser mayor a 0 y hasta 10 puntos.')]);
        }

        DbContext::run(function () use ($bancoId, $datos, $opciones, $correcta, $puntos) {
            $aceptadas = array_values(array_filter(array_map('trim', explode(',', (string) ($datos['aceptadas'] ?? '')))));
            $id = DB::table('questions')->insertGetId([
                'bank_id' => $bancoId, 'question_type' => $datos['tipo'], 'statement' => $datos['enunciado'], 'topic' => $datos['tema'] ?? null,
                'points' => $puntos,
                'accepted_answers' => $datos['tipo'] === 'short_answer' ? json_encode($aceptadas) : null,
                'justification' => $datos['justificacion'] ?? null, 'created_at' => now(), 'updated_at' => now(),
            ]);
            foreach ($opciones as $i => $texto) {
                DB::table('question_options')->insert(['question_id' => $id, 'text' => $texto, 'is_correct' => $i === $correcta, 'position' => $i, 'created_at' => now(), 'updated_at' => now()]);
            }
        }, 'question.created');
    }

    public function actualizarPuntosPregunta(User $docente, int $bancoId, int $preguntaId, float $puntos): void
    {
        $this->exigirDuenoDelBanco($docente, $bancoId);
        if ($puntos <= 0 || $puntos > 10) {
            throw ValidationException::withMessages(['puntos' => __('El puntaje debe ser mayor a 0 y hasta 10 puntos.')]);
        }

        DbContext::run(function () use ($bancoId, $preguntaId, $puntos) {
            DB::table('questions')->where('id', $preguntaId)->where('bank_id', $bancoId)
                ->update(['points' => $puntos, 'updated_at' => now()]);
        }, 'question.updated');
    }

    public function compartir(User $docente, int $bancoId, int $colegaId): void
    {
        $datos = $this->banco($docente, $bancoId);
        abort_unless($datos['esDueno'], 403);
        DB::table('teacher_profiles')->where('user_id', $colegaId)->exists() || throw ValidationException::withMessages(['colega' => __('La persona no es docente.')]);
        DbContext::run(fn () => DB::table('question_bank_shares')->insertOrIgnore(['bank_id' => $bancoId, 'user_id' => $colegaId]), 'question_bank.shared');
    }

    /**
     * Con `verificacion` es la verificación de lectura de una lección (RF38, ADR-091): sin cómputo ni peso, sin ítem de
     * calificación (no suma a la nota) y sin preguntas de ensayo, que dejarían al docente calificando algo que no cuenta.
     *
     * @param  array{componente?: int|null, titulo: string, instrucciones?: string|null, abre: string, cierra: string, peso?: float|null, minutos: int, intentos: int, navegacion: string, banco: int, cantidad: int, tema?: string|null, verificacion?: bool, espera?: int|null, clave?: string|null}  $datos
     */
    public function crearCuestionario(User $docente, int $seccionId, array $datos): string
    {
        abort_unless($this->alcance->puedeEnSeccion($docente, 'cuestionarios.gestionar', $seccionId), 403);
        $this->bancos($docente)->contains('id', $datos['banco']) || abort(403);
        $verificacion = (bool) ($datos['verificacion'] ?? false);
        if ($verificacion) {
            $this->sinEnsayos((int) $datos['banco'], $datos['tema'] ?? null);
        } else {
            $this->actividades->validarPeso((int) $datos['componente'], $seccionId, (float) $datos['peso']);
        }
        $disponibles = DB::table('questions')->where('bank_id', $datos['banco'])->when($datos['tema'] ?? null, fn ($q, $t) => $q->where('topic', $t))->count();
        // Cantidad 0 = todas las del banco con ese tema; el intento las sortea al empezar.
        if ($disponibles === 0) {
            throw ValidationException::withMessages(['cantidad' => __('El banco no tiene preguntas con ese tema. Elija otro tema o agregue preguntas al banco.')]);
        }
        if ($datos['cantidad'] > 0 && $disponibles < $datos['cantidad']) {
            throw ValidationException::withMessages(['cantidad' => __('El banco solo tiene :n preguntas con ese filtro.', ['n' => $disponibles])]);
        }
        if (Carbon::parse($datos['cierra'])->lte(Carbon::parse($datos['abre']))) {
            throw ValidationException::withMessages(['cierra' => __('El cierre debe ser posterior a la apertura.')]);
        }

        return DbContext::run(function () use ($seccionId, $datos, $verificacion) {
            $item = $verificacion ? null : DB::table('grade_items')->insertGetId(['component_id' => $datos['componente'], 'section_id' => $seccionId, 'item_type' => 'quiz', 'title' => $datos['titulo'],
                'weight_percent' => $datos['peso'], 'is_published' => false, 'created_at' => now(), 'updated_at' => now()]);
            $ulid = (string) Str::ulid();
            $id = DB::table('assessments')->insertGetId(['ulid' => $ulid, 'section_id' => $seccionId, 'grade_item_id' => $item, 'assessment_type' => 'quiz', 'title' => $datos['titulo'],
                'instructions' => $datos['instrucciones'] ?? null, 'opens_at' => $datos['abre'], 'closes_at' => $datos['cierra'], 'max_attempts' => max(1, $datos['intentos']),
                'is_anonymous' => false, 'created_at' => now(), 'updated_at' => now()]);
            DB::table('quiz_settings')->insert(['assessment_id' => $id, 'time_limit_minutes' => $datos['minutos'], 'autosave_seconds' => 30, 'navigation' => $datos['navegacion'],
                'review_published' => false, 'is_reading_check' => $verificacion] + self::ajustesDeAcceso($datos));
            DB::table('quiz_question_rules')->insert(['assessment_id' => $id, 'bank_id' => $datos['banco'], 'topic' => $datos['tema'] ?? null, 'quantity' => $datos['cantidad'], 'created_at' => now(), 'updated_at' => now()]);

            return $ulid;
        }, 'assessment.created');
    }

    /**
     * @param  array{componente: int, titulo: string, instrucciones?: string|null, abre: string, cierra: string, peso: float, minutos: int, intentos: int, navegacion: string, banco?: int|null, cantidad?: int|null, tema?: string|null, espera?: int|null, clave?: string|null}  $datos
     */
    public function actualizarCuestionario(User $docente, int $seccionId, string $ulid, array $datos): void
    {
        abort_unless($this->alcance->puedeEnSeccion($docente, 'cuestionarios.gestionar', $seccionId), 403);
        $c = DB::table('assessments')->where('section_id', $seccionId)->where('ulid', $ulid)->where('assessment_type', 'quiz')->first() ?? abort(404);
        $verificacion = self::esVerificacion((int) $c->id);

        if (isset($datos['banco'])) {
            $this->bancos($docente)->contains('id', $datos['banco']) || abort(403);
            if ($verificacion) {
                $this->sinEnsayos((int) $datos['banco'], $datos['tema'] ?? null);
            }
            $disponibles = DB::table('questions')->where('bank_id', $datos['banco'])->when($datos['tema'] ?? null, fn ($q, $t) => $q->where('topic', $t))->count();
            if ($disponibles === 0) {
                throw ValidationException::withMessages(['cantidad' => __('El banco no tiene preguntas con ese tema. Elija otro tema o agregue preguntas al banco.')]);
            }
            if ($datos['cantidad'] > 0 && $disponibles < $datos['cantidad']) {
                throw ValidationException::withMessages(['cantidad' => __('El banco solo tiene :n preguntas con ese filtro.', ['n' => $disponibles])]);
            }
        }

        if (! $verificacion) {
            $this->actividades->validarPeso((int) $datos['componente'], $seccionId, (float) $datos['peso'], (int) $c->grade_item_id);
        }

        if (Carbon::parse($datos['cierra'])->lte(Carbon::parse($datos['abre']))) {
            throw ValidationException::withMessages(['cierra' => __('El cierre debe ser posterior a la apertura.')]);
        }

        DbContext::run(function () use ($c, $datos, $verificacion) {
            if (! $verificacion) {
                DB::table('grade_items')->where('id', $c->grade_item_id)->update([
                    'component_id' => $datos['componente'],
                    'title' => $datos['titulo'],
                    'weight_percent' => $datos['peso'],
                    'updated_at' => now(),
                ]);
            }

            DB::table('assessments')->where('id', $c->id)->update([
                'title' => $datos['titulo'],
                'instructions' => $datos['instrucciones'] ?? null,
                'opens_at' => $datos['abre'],
                'closes_at' => $datos['cierra'],
                'max_attempts' => max(1, $datos['intentos']),
                'updated_at' => now(),
            ]);

            DB::table('quiz_settings')->where('assessment_id', $c->id)->update([
                'time_limit_minutes' => $datos['minutos'],
                'navigation' => $datos['navegacion'],
            ] + self::ajustesDeAcceso($datos));

            if (isset($datos['banco'])) {
                DB::table('quiz_question_rules')->where('assessment_id', $c->id)->update([
                    'bank_id' => $datos['banco'],
                    'topic' => $datos['tema'] ?? null,
                    'quantity' => $datos['cantidad'],
                    'updated_at' => now(),
                ]);
            }
        }, 'assessment.updated');
    }

    /**
     * Columnas de la espera de revisión y de la clave del examen (ADR-096) que trae `$datos`. Una clave ausente no se
     * toca; una vacía la quita. La espera va de 0 a 1440 minutos; ausente, queda la global (ADR-040).
     *
     * @param  array<string, mixed>  $datos
     * @return array<string, mixed>
     */
    private static function ajustesDeAcceso(array $datos): array
    {
        $columnas = [];
        if (array_key_exists('espera', $datos)) {
            $espera = $datos['espera'];
            if ($espera !== null && ((int) $espera < 0 || (int) $espera > 1440)) {
                throw ValidationException::withMessages(['espera' => __('La espera para ver la nota va de 0 a 1440 minutos.')]);
            }
            $columnas['review_delay_minutes'] = $espera === null ? null : (int) $espera;
        }
        if (array_key_exists('clave', $datos)) {
            $clave = trim((string) $datos['clave']);
            if ($clave !== '' && (mb_strlen($clave) < 4 || mb_strlen($clave) > 30)) {
                throw ValidationException::withMessages(['clave' => __('La clave del examen tiene entre 4 y 30 caracteres.')]);
            }
            $columnas['access_code_encrypted'] = $clave === '' ? null : Crypt::encryptString($clave);
        }

        return $columnas;
    }

    /**
     * Clave del examen en claro para el docente (ADR-096), o null si no tiene.
     */
    public static function claveDelExamen(int $cuestionarioId): ?string
    {
        $cifrada = DB::table('quiz_settings')->where('assessment_id', $cuestionarioId)->value('access_code_encrypted');

        return $cifrada === null ? null : Crypt::decryptString((string) $cifrada);
    }

    /**
     * @return array{cuestionario: object, regla: ?object, intentosCount: int}
     */
    public function cuestionarioParaEditar(User $docente, int $seccionId, string $ulid): array
    {
        abort_unless($this->alcance->puedeEnSeccion($docente, 'cuestionarios.gestionar', $seccionId), 403);
        $c = DB::table('assessments as a')->join('quiz_settings as s', 's.assessment_id', '=', 'a.id')
            ->leftJoin('grade_items as g', 'g.id', '=', 'a.grade_item_id')
            ->where('a.section_id', $seccionId)->where('a.ulid', $ulid)->where('a.assessment_type', 'quiz')
            ->where(fn ($q) => $q->whereNotNull('a.grade_item_id')->orWhere('s.is_reading_check', true))
            ->first(['a.*', 's.time_limit_minutes', 's.navigation', 's.is_reading_check', 's.review_delay_minutes', 'g.component_id', 'g.weight_percent', 'g.id as item_id']) ?? abort(404);

        $regla = DB::table('quiz_question_rules')->where('assessment_id', $c->id)->first();
        $intentosCount = DB::table('quiz_attempts')->where('assessment_id', $c->id)->count();

        return [
            'cuestionario' => $c,
            'regla' => $regla,
            'intentosCount' => $intentosCount,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function cuestionario(User $usuario, int $seccionId, string $ulid): array
    {
        abort_unless($this->alcance->puedeEnSeccion($usuario, 'contenidos.ver', $seccionId), 403);
        // La verificación de lectura (ADR-091) no tiene ítem de calificación; una evaluación copiada sin programar (RF14) tampoco, y esa no se muestra.
        $c = DB::table('assessments as a')->join('quiz_settings as s', 's.assessment_id', '=', 'a.id')->leftJoin('grade_items as g', 'g.id', '=', 'a.grade_item_id')
            ->where('a.section_id', $seccionId)->where('a.ulid', $ulid)->where('a.assessment_type', 'quiz')
            ->where(fn ($q) => $q->whereNotNull('a.grade_item_id')->orWhere('s.is_reading_check', true))
            ->first(['a.*', 's.time_limit_minutes', 's.navigation', 's.review_published', 's.is_reading_check', 's.review_delay_minutes', 's.access_code_encrypted', 'g.weight_percent', 'g.is_published', 'g.id as item_id']) ?? abort(404);
        $matricula = $this->actividades->matricula($usuario, $seccionId);
        $gestiona = $this->alcance->puedeEnSeccion($usuario, 'cuestionarios.gestionar', $seccionId);
        $prorroga = $matricula ? $this->prorrogas->vigente($matricula, (int) $c->id, 'submission') : null;
        $estado = $this->actividades->estado($c);
        if ($estado === 'cerrada' && $prorroga !== null) {
            $estado = 'abierta';
        }

        // La clave cifrada no sale del servicio: el estudiante solo sabe si se le pide; el docente la ve para dictarla.
        $pideClave = $c->access_code_encrypted !== null;
        $clave = $gestiona && $pideClave ? Crypt::decryptString((string) $c->access_code_encrypted) : null;
        unset($c->access_code_encrypted);

        return [
            'cuestionario' => $c,
            'estado' => $estado,
            'prorroga' => $prorroga,
            'pideClave' => $pideClave,
            'claveExamen' => $clave,
            'aciertos' => $gestiona && $estado === 'cerrada' ? $this->aciertos((int) $c->id) : collect(),
            'preguntas' => (int) DB::table('quiz_question_rules')->where('assessment_id', $c->id)->sum('quantity'),
            'misIntentos' => $matricula ? DB::table('quiz_attempts')->where('assessment_id', $c->id)->where('enrollment_id', $matricula)->orderBy('attempt_number')->get() : collect(),
            'esEstudiante' => $matricula !== null,
            'gestiona' => $gestiona,
            'revisionVisible' => self::revisionVisible($c),
            'revisionDesde' => self::revisionDesde($c),
        ];
    }

    /**
     * Porcentaje de aciertos por pregunta en los intentos enviados (CP-RF16-05), de la más difícil a la más fácil.
     * Acierto = la respuesta obtuvo el valor completo de la pregunta; los ensayos cuentan cuando ya tienen nota.
     *
     * @return Collection<int, object>
     */
    public function aciertos(int $cuestionarioId): Collection
    {
        return DB::table('attempt_answers as r')->join('quiz_attempts as q', 'q.id', '=', 'r.attempt_id')->join('questions as p', 'p.id', '=', 'r.question_id')
            ->where('q.assessment_id', $cuestionarioId)->whereNotNull('q.submitted_at')->whereNotNull('r.score')
            ->groupBy('p.id', 'p.statement', 'p.question_type')
            ->selectRaw('p.id, p.statement, p.question_type, count(*) as respuestas, sum(case when r.score >= 1 then 1 else 0 end) as aciertos')
            ->get()
            ->each(function (object $p): void {
                $p->porcentaje = (int) round(100 * (int) $p->aciertos / max(1, (int) $p->respuestas));
            })
            ->sortBy([['porcentaje', 'asc'], ['id', 'asc']])->values();
    }

    /**
     * Inicia (o retoma) el intento: sortea las preguntas según las reglas y fija el límite en el servidor.
     */
    public function iniciar(User $estudiante, int $seccionId, string $ulid, ?string $clave = null): string
    {
        $this->alcance->exigir($estudiante, 'cuestionarios.resolver');
        $datos = $this->cuestionario($estudiante, $seccionId, $ulid);
        $c = $datos['cuestionario'];
        $matricula = $this->actividades->matricula($estudiante, $seccionId) ?? abort(403);
        $prorroga = $this->prorrogas->vigente($matricula, (int) $c->id, 'submission');

        if ($abierto = $datos['misIntentos']->firstWhere('status', 'in_progress')) {
            return $abierto->ulid;
        }
        if ($datos['estado'] !== 'abierta' && $prorroga === null) {
            throw ValidationException::withMessages(['intento' => __('El cuestionario no está abierto.')]);
        }
        if ($datos['misIntentos']->count() >= (int) $c->max_attempts) {
            throw ValidationException::withMessages(['intento' => __('Ya usó sus :n intentos.', ['n' => $c->max_attempts])]);
        }
        // Lección con cuestionario (RF38, ADR-091): primero se completa la lectura. Se comprueba aquí y no solo en la
        // vista, para que el enlace directo al cuestionario no se la salte.
        $leccion = DB::table('quiz_settings')->where('assessment_id', $c->id)->value('required_resource_id');
        if ($leccion !== null && ! DB::table('resource_progress')->where('resource_id', $leccion)->where('enrollment_id', $matricula)->exists()) {
            throw ValidationException::withMessages(['intento' => __('Primero complete la lectura de la lección.')]);
        }
        $this->exigirClave((int) $c->id, (int) $estudiante->id, $clave);

        return DbContext::run(function () use ($c, $matricula, $datos, $prorroga) {
            $inicio = now();
            $limite = $inicio->copy()->addMinutes((int) $c->time_limit_minutes);
            $cierre = $prorroga ? Carbon::parse($prorroga) : Carbon::parse($c->closes_at);
            $ulid = (string) Str::ulid();
            $intento = DB::table('quiz_attempts')->insertGetId(['ulid' => $ulid, 'assessment_id' => $c->id, 'enrollment_id' => $matricula, 'attempt_number' => $datos['misIntentos']->count() + 1,
                'started_at' => $inicio, 'deadline_at' => $limite->min($cierre), 'status' => 'in_progress', 'created_at' => now(), 'updated_at' => now()]);
            $posicion = 0;
            foreach (DB::table('quiz_question_rules')->where('assessment_id', $c->id)->get() as $regla) {
                $ids = DB::table('questions')->where('bank_id', $regla->bank_id)
                    ->when($regla->topic, fn ($q, $t) => $q->where('topic', $t))->pluck('id')->shuffle();
                // Con cantidad 0 entran todas las del banco; si no, solo las que diga la regla.
                $ids = (int) $regla->quantity > 0 ? $ids->take((int) $regla->quantity) : $ids;
                foreach ($ids as $id) {
                    DB::table('attempt_answers')->insert(['attempt_id' => $intento, 'question_id' => $id, 'position' => $posicion++]);
                }
            }

            return $ulid;
        }, 'quiz_attempt.started');
    }

    /**
     * Un examen con clave (ADR-096) solo empieza si el estudiante la escribe bien. Retomar un intento en curso no la
     * pide. Cinco errores seguidos bloquean un minuto, para que no se adivine probando.
     *
     * @throws ValidationException
     */
    private function exigirClave(int $cuestionarioId, int $estudianteId, ?string $clave): void
    {
        $esperada = self::claveDelExamen($cuestionarioId);
        if ($esperada === null) {
            return;
        }
        $llave = "clave-examen:{$cuestionarioId}:{$estudianteId}";
        if (RateLimiter::tooManyAttempts($llave, 5)) {
            throw ValidationException::withMessages(['clave' => __('Demasiados intentos con una clave incorrecta. Espere :s segundos.', ['s' => RateLimiter::availableIn($llave)])]);
        }
        if ($clave === null || ! hash_equals($esperada, trim($clave))) {
            RateLimiter::hit($llave, 60);

            throw ValidationException::withMessages(['clave' => $clave === null || trim($clave) === '' ? __('Este examen pide una clave para empezar: pídasela a su docente.') : __('La clave del examen no es correcta.')]);
        }
        RateLimiter::clear($llave);
    }

    /**
     * @return array{intento: object, cuestionario: object, preguntas: Collection<int, object>, segundos: int}
     */
    public function intento(User $estudiante, string $ulid): array
    {
        $intento = DB::table('quiz_attempts as q')->join('enrollments as e', 'e.id', '=', 'q.enrollment_id')->where('q.ulid', $ulid)
            ->first(['q.*', 'e.student_id', 'e.section_id']) ?? abort(404);
        abort_unless((int) $intento->student_id === $estudiante->id, 403);
        $this->vencerSiCorresponde($intento);

        $cuestionario = DB::table('assessments as a')->join('quiz_settings as s', 's.assessment_id', '=', 'a.id')->join('sections', 'sections.id', '=', 'a.section_id')
            ->join('subjects', 'subjects.id', '=', 'sections.subject_id')->where('a.id', $intento->assessment_id)
            ->first(['a.id', 'a.ulid', 'a.title', 'a.closes_at', 's.navigation', 's.review_published', 'subjects.code', 'sections.ulid as seccion']);
        $cuestionario->revision_visible = self::revisionVisible($cuestionario);
        $preguntas = DB::table('attempt_answers as r')->join('questions as p', 'p.id', '=', 'r.question_id')->where('r.attempt_id', $intento->id)->orderBy('r.position')
            ->get(['r.id as respuesta_id', 'r.position', 'r.selected_option_id', 'r.answer_text', 'r.score', 'p.id', 'p.question_type', 'p.statement', 'p.justification', 'p.points']);
        $opciones = DB::table('question_options')->whereIn('question_id', $preguntas->pluck('id'))->orderBy('position')->get(['id', 'question_id', 'text', 'is_correct'])->groupBy('question_id');
        $preguntas->each(fn ($p) => $p->opciones = ($opciones[$p->id] ?? collect())->values());

        return [
            'intento' => DB::table('quiz_attempts')->where('id', $intento->id)->first(),
            'cuestionario' => $cuestionario,
            'preguntas' => $preguntas,
            'segundos' => max(0, (int) now()->diffInSeconds(Carbon::parse($intento->deadline_at), false)),
        ];
    }

    /**
     * Guarda una respuesta del intento propio. Solo se escribe si el intento sigue en curso y dentro del límite, en
     * la misma sentencia: una corrección simultánea (docente o job) no queda con una respuesta posterior (ADR-042).
     */
    public function guardarRespuesta(User $estudiante, string $ulid, int $respuestaId, ?int $opcion, ?string $texto): void
    {
        $this->alcance->exigir($estudiante, 'cuestionarios.resolver');
        $respuesta = DB::table('attempt_answers as r')->join('quiz_attempts as q', 'q.id', '=', 'r.attempt_id')->join('enrollments as e', 'e.id', '=', 'q.enrollment_id')
            ->leftJoin('quiz_settings as s', 's.assessment_id', '=', 'q.assessment_id')
            ->where('r.id', $respuestaId)->where('q.ulid', $ulid)->first(['r.question_id', 'r.position', 'q.id as intento', 'q.status', 'q.deadline_at', 'e.student_id', 's.navigation']) ?? abort(404);
        abort_unless((int) $respuesta->student_id === $estudiante->id, 403);
        // Una a una (RF16): el servidor rechaza una respuesta anterior a la última que ya se guardó. Antes solo lo
        // impedía el componente, y manipulando la petición se reescribía una pregunta ya pasada.
        if ($respuesta->navigation === 'linear') {
            $ultima = DB::table('attempt_answers')->where('attempt_id', $respuesta->intento)->whereNotNull('saved_at')->max('position');
            abort_if($ultima !== null && (int) $respuesta->position < (int) $ultima, 403);
        }
        if ($opcion !== null && ! DB::table('question_options')->where('id', $opcion)->where('question_id', $respuesta->question_id)->exists()) {
            abort(422);
        }

        $guardada = DB::table('attempt_answers')->where('id', $respuestaId)
            ->whereExists(fn ($q) => $q->selectRaw('1')->from('quiz_attempts')->whereColumn('quiz_attempts.id', 'attempt_answers.attempt_id')
                ->where('quiz_attempts.status', 'in_progress')->where('quiz_attempts.deadline_at', '>=', now()))
            ->update(['selected_option_id' => $opcion, 'answer_text' => $texto === null ? null : mb_substr($texto, 0, 10000), 'saved_at' => now()]);
        if ($guardada === 0) {
            if ($respuesta->status === 'in_progress') {
                $this->corregir((int) $respuesta->intento, soloSiVencio: true, evento: 'quiz_attempt.expired');
            }
            throw ValidationException::withMessages(['intento' => __('El intento ya terminó.')]);
        }
    }

    /**
     * Termina el intento: corrige opción múltiple, V/F y respuesta corta; los ensayos quedan pendientes.
     * La nota (0–10) se guarda como borrador hasta que el docente publica.
     */
    public function terminar(User $estudiante, string $ulid): void
    {
        $this->alcance->exigir($estudiante, 'cuestionarios.resolver');
        $datos = $this->intento($estudiante, $ulid);
        if ($datos['intento']->status === 'in_progress') {
            $this->corregir((int) $datos['intento']->id);
        }
    }

    /**
     * Minutos tras el cierre en que la corrección se muestra sola y se aceptan solicitudes de revisión (ADR-040). Con
     * el cuestionario, la espera que eligió el docente en ese examen (ADR-096); sin ella, la global.
     */
    public static function demoraRevision(?object $cuestionario = null): int
    {
        if ($cuestionario !== null && isset($cuestionario->id)) {
            $propia = property_exists($cuestionario, 'review_delay_minutes')
                ? $cuestionario->review_delay_minutes
                : DB::table('quiz_settings')->where('assessment_id', $cuestionario->id)->value('review_delay_minutes');
            if ($propia !== null) {
                return (int) $propia;
            }
        }

        return (int) (json_decode((string) DB::table('system_settings')->where('key', 'quiz_review_delay_minutes')->value('value'), true) ?? 10);
    }

    /** Minutos máximos que el docente puede dar después del cierre del cuestionario (ADR-042). */
    public const TIEMPO_EXTRA_MAXIMO = 30;

    /**
     * Fin efectivo del cuestionario: su cierre o el límite del último intento aún en curso con tiempo extra, el que
     * sea mayor. Los intentos ya enviados no retrasan la corrección.
     */
    public static function finEfectivo(object $cuestionario): Carbon
    {
        $cierre = Carbon::parse($cuestionario->closes_at);
        $ultimo = DB::table('quiz_attempts')->where('assessment_id', $cuestionario->id)->where('status', 'in_progress')->max('deadline_at');

        return $ultimo !== null && Carbon::parse($ultimo)->gt($cierre) ? Carbon::parse($ultimo) : $cierre;
    }

    /**
     * Momento desde el que se ve la corrección: el fin efectivo más la demora. Así nadie la ve mientras otro
     * estudiante sigue respondiendo con tiempo extra (ADR-040, ADR-042).
     */
    public static function revisionDesde(object $cuestionario): Carbon
    {
        return self::finEfectivo($cuestionario)->addMinutes(self::demoraRevision($cuestionario));
    }

    /**
     * El cuestionario es la verificación de lectura de una lección (ADR-091): no suma a la nota.
     */
    public static function esVerificacion(int $cuestionarioId): bool
    {
        return (bool) DB::table('quiz_settings')->where('assessment_id', $cuestionarioId)->value('is_reading_check');
    }

    /**
     * Rechaza un banco (o un tema del banco) con preguntas de ensayo para una verificación de lectura: el ensayo exige
     * que el docente lo califique a mano, y la verificación no suma a la nota (ADR-091).
     *
     * @throws ValidationException
     */
    private function sinEnsayos(int $bancoId, ?string $tema): void
    {
        $ensayos = DB::table('questions')->where('bank_id', $bancoId)->when($tema, fn ($q, $t) => $q->where('topic', $t))->where('question_type', 'essay')->exists();
        if ($ensayos) {
            throw ValidationException::withMessages(['banco' => __('La verificación de lectura no admite preguntas de ensayo: elija otro banco o un tema sin ensayos.')]);
        }
    }

    public static function revisionVisible(object $cuestionario): bool
    {
        if (property_exists($cuestionario, 'review_published') && (bool) $cuestionario->review_published) {
            return true;
        }

        if (isset($cuestionario->id) && (bool) DB::table('quiz_settings')->where('assessment_id', $cuestionario->id)->value('review_published')) {
            return true;
        }

        return now()->gte(self::revisionDesde($cuestionario));
    }

    /**
     * Recalcula la nota del intento y la de la actividad tras cambiar los puntos de una respuesta (RF35).
     * No abre transacción: se llama dentro del DbContext::run() de quien cambia los puntos.
     */
    public function recalcularIntento(int $intentoId): void
    {
        $this->registrarNota($intentoId);
    }

    /**
     * Cierra y corrige los intentos cuyo tiempo venció sin que el estudiante los enviara (cerró el navegador, perdió
     * la conexión). Lo corre el job CerrarIntentosVencidos cada minuto; idempotente.
     */
    public function cerrarVencidos(): int
    {
        $vencidos = DB::table('quiz_attempts')->where('status', 'in_progress')->where('deadline_at', '<', now())->pluck('id');
        $cerrados = 0;
        foreach ($vencidos as $id) {
            // Un intento que falla (p. ej. período cerrado) no detiene a los demás.
            try {
                DbContext::system(fn () => $this->corregir((int) $id, soloSiVencio: true, evento: 'quiz_attempt.expired'));
                $cerrados++;
            } catch (Throwable $excepcion) {
                report($excepcion);
            }
        }

        return $cerrados;
    }

    /**
     * Monitor del docente (RF16, ADR-042): cada estudiante de la sección con su intento más reciente.
     *
     * @return array{cuestionario: object, filas: Collection<int, object>, resumen: array{sin_empezar: int, en_curso: int, enviados: int}, finEfectivo: Carbon, topeExtra: Carbon, revisionDesde: Carbon, enVivo: bool}
     */
    public function monitor(User $docente, int $seccionId, string $ulid): array
    {
        abort_unless($this->alcance->puedeEnSeccion($docente, 'cuestionarios.gestionar', $seccionId), 403);
        $c = $this->cuestionarioDeSeccion($seccionId, $ulid);

        $intentos = DB::table('quiz_attempts')->where('assessment_id', $c->id)->orderBy('attempt_number')->get()->keyBy('enrollment_id');
        $respondidas = DB::table('attempt_answers')->join('quiz_attempts', 'quiz_attempts.id', '=', 'attempt_answers.attempt_id')
            ->where('quiz_attempts.assessment_id', $c->id)->where(fn ($q) => $q->whereNotNull('attempt_answers.selected_option_id')->orWhere('attempt_answers.answer_text', '!=', ''))
            ->groupBy('attempt_answers.attempt_id')->selectRaw('attempt_answers.attempt_id, count(*) as total')->pluck('total', 'attempt_id');
        $totales = DB::table('attempt_answers')->join('quiz_attempts', 'quiz_attempts.id', '=', 'attempt_answers.attempt_id')
            ->where('quiz_attempts.assessment_id', $c->id)->groupBy('attempt_answers.attempt_id')->selectRaw('attempt_answers.attempt_id, count(*) as total')->pluck('total', 'attempt_id');
        $puntos = DB::table('attempt_answers as r')->join('quiz_attempts as q', 'q.id', '=', 'r.attempt_id')
            ->leftJoin('questions as p', 'p.id', '=', 'r.question_id')
            ->leftJoin('question_options as o', 'o.id', '=', 'r.selected_option_id')
            ->where('q.assessment_id', $c->id)
            ->groupBy('r.attempt_id')
            ->selectRaw('r.attempt_id, sum(case when r.score is not null then r.score * coalesce(p.points, 1.0) when p.question_type in (\'multiple_choice\', \'true_false\') and o.is_correct is true then coalesce(p.points, 1.0) else 0.0 end) as suma, sum(coalesce(p.points, 1.0)) as cant')
            ->get()->keyBy('attempt_id');

        $filas = DB::table('enrollments as e')->join('users as u', 'u.id', '=', 'e.student_id')->where('e.section_id', $seccionId)->where('e.status', 'active')
            ->orderBy('u.last_name')->orderBy('u.first_name')->get(['e.id as matricula', 'u.first_name', 'u.last_name'])
            ->each(function (object $f) use ($intentos, $respondidas, $totales, $puntos): void {
                $i = $intentos[$f->matricula] ?? null;
                $f->intento = $i;
                $f->estado = $i === null ? 'sin_empezar' : ($i->status === 'in_progress' ? 'en_curso' : 'enviado');
                $f->segundos = $i && $i->status === 'in_progress' ? max(0, (int) now()->diffInSeconds(Carbon::parse($i->deadline_at), false)) : null;
                $f->respondidas = $i ? (int) ($respondidas[$i->id] ?? 0) : 0;
                $f->preguntas = $i ? (int) ($totales[$i->id] ?? 0) : 0;
                $p = $i ? ($puntos[$i->id] ?? null) : null;
                $f->nota = $i?->score !== null ? (float) $i->score : ($p && $p->cant > 0 && ($f->estado === 'enviado' || $f->respondidas > 0) ? round(10 * (float) $p->suma / $p->cant, 1) : null);
            });

        $resumen = ['sin_empezar' => $filas->where('estado', 'sin_empezar')->count(), 'en_curso' => $filas->where('estado', 'en_curso')->count(), 'enviados' => $filas->where('estado', 'enviado')->count()];
        $fin = self::finEfectivo($c);

        return [
            'cuestionario' => $c,
            'filas' => $filas,
            'resumen' => $resumen,
            'finEfectivo' => $fin,
            'topeExtra' => Carbon::parse($c->closes_at)->addMinutes(self::TIEMPO_EXTRA_MAXIMO),
            'revisionDesde' => $fin->copy()->addMinutes(self::demoraRevision($c)),
            // Se actualiza solo mientras el cuestionario está abierto o queda alguien respondiendo.
            'enVivo' => $resumen['en_curso'] > 0 || now()->between(Carbon::parse($c->opens_at), Carbon::parse($c->closes_at)),
        ];
    }

    /**
     * El docente cierra un intento en curso: se corrige y se envía con lo guardado.
     */
    public function cerrarIntento(User $docente, int $seccionId, string $cuestionarioUlid, string $intentoUlid): void
    {
        $intento = $this->intentoDelMonitor($docente, $seccionId, $cuestionarioUlid, $intentoUlid);
        if ($intento->status !== 'in_progress') {
            throw ValidationException::withMessages(['intento' => __('El intento ya terminó.')]);
        }

        $this->corregir((int) $intento->id, evento: 'quiz_attempt.closed_by_teacher');
    }

    /**
     * Da minutos extra a intentos en curso: los indicados o, sin lista, todos los de la actividad. El límite nuevo
     * nunca pasa de TIEMPO_EXTRA_MAXIMO minutos después del cierre (ADR-042). Devuelve cuántos se ampliaron.
     *
     * @param  array<int, string>|null  $intentos  ulids; null = todos los intentos en curso
     */
    public function darTiempo(User $docente, int $seccionId, string $cuestionarioUlid, ?array $intentos, int $minutos): int
    {
        abort_unless($this->alcance->puedeEnSeccion($docente, 'cuestionarios.gestionar', $seccionId), 403);
        $c = $this->cuestionarioDeSeccion($seccionId, $cuestionarioUlid);
        if ($minutos < 1 || $minutos > 60) {
            throw ValidationException::withMessages(['minutos' => __('Dé entre 1 y 60 minutos.')]);
        }
        if ($intentos === []) {
            throw ValidationException::withMessages(['minutos' => __('Elija al menos un estudiante con el intento en curso.')]);
        }
        $tope = Carbon::parse($c->closes_at)->addMinutes(self::TIEMPO_EXTRA_MAXIMO);

        return DbContext::run(function () use ($c, $intentos, $minutos, $tope) {
            $enCurso = DB::table('quiz_attempts')->where('assessment_id', $c->id)->where('status', 'in_progress')
                ->when($intentos !== null, fn ($q) => $q->whereIn('ulid', $intentos))->lockForUpdate()->get(['id', 'deadline_at']);
            $ampliados = 0;
            foreach ($enCurso as $i) {
                // Si el intento ya venció (el job aún no lo cerró), los minutos cuentan desde ahora.
                $nuevo = Carbon::parse($i->deadline_at)->max(now())->addMinutes($minutos)->min($tope);
                if ($nuevo->gt(Carbon::parse($i->deadline_at))) {
                    DB::table('quiz_attempts')->where('id', $i->id)->update(['deadline_at' => $nuevo, 'updated_at' => now()]);
                    $ampliados++;
                }
            }

            return $ampliados;
        }, 'quiz_attempt.extended');
    }

    /**
     * El docente publica anticipadamente la corrección a los estudiantes sin esperar los minutos de demora (ADR-040, ADR-042).
     * Solo si no hay intentos en curso.
     *
     * @throws ValidationException
     */
    public function publicarRevisionAnticipada(User $docente, int $seccionId, string $ulid): void
    {
        abort_unless($this->alcance->puedeEnSeccion($docente, 'cuestionarios.gestionar', $seccionId), 403);
        $c = $this->cuestionarioDeSeccion($seccionId, $ulid);

        if (DB::table('quiz_attempts')->where('assessment_id', $c->id)->where('status', 'in_progress')->exists()) {
            throw ValidationException::withMessages(['revision' => __('No se puede publicar la corrección mientras haya intentos en curso.')]);
        }

        DbContext::run(function () use ($c) {
            $marcado = DB::table('quiz_settings')->where('assessment_id', $c->id)->where('review_published', false)
                ->update(['review_published' => true]);
            if ($marcado > 0) {
                RevisionCuestionarioPublicada::dispatch((int) $c->id);
            }
        }, 'quiz_review.available');
    }

    /**
     * Datos mínimos del cuestionario para el monitor y sus acciones (se consultan cada 15 s).
     */
    private function cuestionarioDeSeccion(int $seccionId, string $ulid): object
    {
        return DB::table('assessments as a')->leftJoin('quiz_settings as s', 's.assessment_id', '=', 'a.id')
            ->where('a.section_id', $seccionId)->where('a.ulid', $ulid)->where('a.assessment_type', 'quiz')
            ->first(['a.id', 'a.ulid', 'a.title', 'a.opens_at', 'a.closes_at', 's.review_published']) ?? abort(404);
    }

    private function intentoDelMonitor(User $docente, int $seccionId, string $cuestionarioUlid, string $intentoUlid): object
    {
        abort_unless($this->alcance->puedeEnSeccion($docente, 'cuestionarios.gestionar', $seccionId), 403);
        $c = $this->cuestionarioDeSeccion($seccionId, $cuestionarioUlid);

        return DB::table('quiz_attempts')->where('assessment_id', $c->id)->where('ulid', $intentoUlid)->first() ?? abort(404);
    }

    /**
     * Respuestas y puntuación de un intento para que el docente lo revise (RF16).
     *
     * @return array{estudiante: object, intento: \stdClass, cuestionario: object, preguntas: Collection<int, \stdClass>, notaCalculada: float}
     */
    public function intentoParaDocente(User $docente, int $seccionId, string $cuestionarioUlid, string $intentoUlid): array
    {
        abort_unless($this->alcance->puedeEnSeccion($docente, 'cuestionarios.gestionar', $seccionId), 403);
        $c = $this->cuestionarioDeSeccion($seccionId, $cuestionarioUlid);
        $intento = DB::table('quiz_attempts as q')->join('enrollments as e', 'e.id', '=', 'q.enrollment_id')
            ->join('users as u', 'u.id', '=', 'e.student_id')
            ->where('q.assessment_id', $c->id)->where('q.ulid', $intentoUlid)
            ->first(['q.*', 'u.first_name', 'u.last_name', 'u.institutional_email as email', 'e.id as matricula_id']) ?? abort(404);

        $preguntas = DB::table('attempt_answers as r')->join('questions as p', 'p.id', '=', 'r.question_id')
            ->where('r.attempt_id', $intento->id)->orderBy('r.position')
            ->get(['r.id as respuesta_id', 'r.position', 'r.selected_option_id', 'r.answer_text', 'r.score', 'p.id as question_id', 'p.question_type', 'p.statement', 'p.justification', 'p.accepted_answers', 'p.points']);

        $opciones = DB::table('question_options')->whereIn('question_id', $preguntas->pluck('question_id'))->orderBy('position')
            ->get(['id', 'question_id', 'text', 'is_correct'])->groupBy('question_id');

        $preguntas->each(function (object $p) use ($opciones): void {
            $p->opciones = ($opciones[$p->question_id] ?? collect())->values();
            $ptsMax = (float) ($p->points ?? 1.0);
            if ($p->score === null && in_array($p->question_type, ['multiple_choice', 'true_false'], true) && $p->selected_option_id) {
                $proporcion = (float) (bool) $p->opciones->firstWhere('id', $p->selected_option_id)?->is_correct;
                $p->puntos_estimados = $proporcion * $ptsMax;
            } elseif ($p->score === null && $p->question_type === 'short_answer' && $p->answer_text) {
                $aceptadas = array_map(fn ($a) => mb_strtolower(trim($a)), json_decode((string) $p->accepted_answers, true) ?: []);
                $proporcion = (float) in_array(mb_strtolower(trim((string) $p->answer_text)), $aceptadas, true);
                $p->puntos_estimados = $proporcion * $ptsMax;
            } elseif ($p->score !== null) {
                $p->puntos_estimados = (float) $p->score * $ptsMax;
            } else {
                $p->puntos_estimados = 0.0;
            }
        });

        $totalMax = (float) $preguntas->sum('points');
        $notaCalculada = $totalMax > 0 ? round(10 * $preguntas->sum('puntos_estimados') / $totalMax, 1) : 0.0;

        return [
            'estudiante' => (object) ['first_name' => $intento->first_name, 'last_name' => $intento->last_name, 'email' => $intento->email],
            'intento' => $intento,
            'cuestionario' => $c,
            'preguntas' => $preguntas,
            'notaCalculada' => $intento->score !== null ? (float) $intento->score : $notaCalculada,
        ];
    }

    public function calificarEnsayo(User $docente, int $respuestaId, float $puntos): void
    {
        $respuesta = DB::table('attempt_answers as r')->join('quiz_attempts as q', 'q.id', '=', 'r.attempt_id')->join('assessments as a', 'a.id', '=', 'q.assessment_id')
            ->join('questions as p', 'p.id', '=', 'r.question_id')
            ->where('r.id', $respuestaId)->first(['r.id', 'q.id as intento', 'q.status', 'a.section_id', 'p.question_type']) ?? abort(404);
        abort_unless($this->alcance->puedeEnSeccion($docente, 'calificaciones.gestionar', (int) $respuesta->section_id), 403);
        // Solo se califican a mano los ensayos de un intento ya enviado: las demás preguntas se corrigen solas.
        if ($respuesta->question_type !== 'essay' || $respuesta->status === 'in_progress') {
            throw ValidationException::withMessages(['puntos' => __('Solo se califican los ensayos de un intento ya enviado.')]);
        }
        $this->calificaciones->exigirActaAbierta((int) $respuesta->section_id);
        if ($puntos < 0 || $puntos > 1) {
            throw ValidationException::withMessages(['puntos' => __('Califique el ensayo entre 0 y 1 (proporción del valor de la pregunta).')]);
        }
        DbContext::run(function () use ($respuesta, $puntos) {
            DB::table('attempt_answers')->where('id', $respuesta->id)->update(['score' => $puntos]);
            $this->registrarNota((int) $respuesta->intento);
        }, 'quiz_essay.graded');
    }

    private function vencerSiCorresponde(object $intento): void
    {
        if ($intento->status === 'in_progress' && now()->gt(Carbon::parse($intento->deadline_at))) {
            $this->corregir((int) $intento->id, soloSiVencio: true, evento: 'quiz_attempt.expired');
        }
    }

    /**
     * Corrige y envía el intento. Bajo bloqueo: el estudiante, el docente o el job pueden cerrarlo a la vez y se
     * corrige una sola vez. Con `$soloSiVencio`, vuelve a comprobar el límite: si el docente dio minutos extra
     * mientras tanto, no se cierra (ADR-042).
     */
    private function corregir(int $intentoId, bool $soloSiVencio = false, string $evento = 'quiz_attempt.submitted'): void
    {
        DbContext::run(function () use ($intentoId, $soloSiVencio) {
            $actual = DB::table('quiz_attempts')->where('id', $intentoId)->lockForUpdate()->first(['status', 'deadline_at']);
            if ($actual->status !== 'in_progress' || ($soloSiVencio && now()->lte(Carbon::parse($actual->deadline_at)))) {
                return;
            }
            $respuestas = DB::table('attempt_answers as r')->join('questions as p', 'p.id', '=', 'r.question_id')->where('r.attempt_id', $intentoId)
                ->get(['r.id', 'r.selected_option_id', 'r.answer_text', 'p.question_type', 'p.accepted_answers']);
            foreach ($respuestas as $r) {
                $puntos = match ($r->question_type) {
                    'multiple_choice', 'true_false' => (float) (bool) DB::table('question_options')->where('id', $r->selected_option_id)->value('is_correct'),
                    'short_answer' => (float) in_array(mb_strtolower(trim((string) $r->answer_text)), array_map(fn ($a) => mb_strtolower(trim($a)), json_decode((string) $r->accepted_answers, true) ?: []), true),
                    default => null,
                };
                DB::table('attempt_answers')->where('id', $r->id)->update(['score' => $puntos]);
            }
            $hayEnsayos = $respuestas->contains('question_type', 'essay');
            DB::table('quiz_attempts')->where('id', $intentoId)->update(['status' => $hayEnsayos ? 'pending_grading' : 'graded', 'submitted_at' => now(), 'updated_at' => now()]);
            $this->registrarNota($intentoId);
        }, $evento);
    }

    /**
     * Nota del intento sobre 10 y, si es la mejor, nota de la actividad (borrador hasta publicar).
     */
    private function registrarNota(int $intentoId): void
    {
        $intento = DB::table('quiz_attempts')->where('id', $intentoId)->first();
        $respuestas = DB::table('attempt_answers as r')
            ->join('questions as p', 'p.id', '=', 'r.question_id')
            ->where('r.attempt_id', $intentoId)
            ->get(['r.score', 'p.points']);
        $totalPuntos = (float) $respuestas->sum('points');
        $puntosObtenidos = (float) $respuestas->sum(fn ($r) => (float) ($r->score ?? 0) * (float) ($r->points ?? 1.0));
        $nota = $totalPuntos > 0 ? round(10 * $puntosObtenidos / $totalPuntos, 2) : 0;
        $pendientes = $respuestas->whereNull('score')->count();
        DB::table('quiz_attempts')->where('id', $intentoId)->update(['score' => $nota, 'status' => $pendientes ? 'pending_grading' : 'graded', 'updated_at' => now()]);

        $item = DB::table('assessments')->join('grade_items', 'grade_items.id', '=', 'assessments.grade_item_id')->where('assessments.id', $intento->assessment_id)->first(['grade_items.id', 'grade_items.section_id', 'grade_items.is_published']);
        // Verificación de lectura (ADR-091): el resultado queda solo en el intento, como retroalimentación; no va al libro de notas.
        if ($item === null) {
            return;
        }
        $mejor = (float) DB::table('quiz_attempts')->where('assessment_id', $intento->assessment_id)->where('enrollment_id', $intento->enrollment_id)->max('score');
        DB::table('grades')->updateOrInsert(['grade_item_id' => $item->id, 'enrollment_id' => $intento->enrollment_id], [
            'section_id' => $item->section_id, 'score' => $mejor, 'score_before_penalty' => $mejor, 'status' => $item->is_published ? 'published' : 'draft',
            'published_at' => CalificacionService::publicadaDesde((int) $item->id, (int) $intento->enrollment_id, (bool) $item->is_published), 'updated_at' => now(), 'created_at' => now()]);

        // Siempre corre dentro de un DbContext::run(): el job se despacha al confirmar la transacción (y con él se toma
        // el candado único), y solo si la nota quedó publicada, para reevaluar el riesgo académico de la sección (RF17).
        if ($item->is_published) {
            $seccion = (int) $item->section_id;
            $evaluacion = (int) $intento->assessment_id;
            $matricula = (int) $intento->enrollment_id;
            DB::afterCommit(function () use ($seccion, $evaluacion, $matricula): void {
                EvaluarRiesgoAcademico::dispatch($seccion);
                // La nota ya nació publicada: no habrá un «publicar notas» que complete los recursos de la regla
                // de nota mínima (RF18, ADR-067).
                IntentoCalificado::dispatch($evaluacion, $matricula);
            });
        }
    }
}
