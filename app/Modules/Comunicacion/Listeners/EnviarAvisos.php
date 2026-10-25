<?php

namespace App\Modules\Comunicacion\Listeners;

use App\Modules\Academica\Events\HorarioCambiado;
use App\Modules\Calificaciones\Events\ActaDevuelta;
use App\Modules\Calificaciones\Events\ActaPublicada;
use App\Modules\Calificaciones\Events\NotasPublicadas;
use App\Modules\Calificaciones\Events\RevisionResuelta;
use App\Modules\Calificaciones\Events\RevisionSolicitada;
use App\Modules\Comunicacion\Notifications\Aviso;
use App\Modules\Comunicacion\Services\NotificacionService;
use App\Modules\Evaluaciones\Events\ProrrogaConcedida;
use App\Modules\Evaluaciones\Events\RevisionCuestionarioPublicada;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Convierte los eventos de Académica, Calificaciones y Evaluaciones en avisos (RF23). Cada aviso lleva su dedup_key, así
 * que un evento repetido no duplica el aviso; NotificacionService decide además si se agrupa o si va por correo.
 */
class EnviarAvisos
{
    public function __construct(private NotificacionService $notificaciones) {}

    public function notasPublicadas(NotasPublicadas $evento): void
    {
        $item = DB::table('grade_items')->where('id', $evento->itemId)->first(['id', 'title']);
        $estudiantes = DB::table('grades')->join('enrollments', 'enrollments.id', '=', 'grades.enrollment_id')
            ->where('grades.grade_item_id', $evento->itemId)->where('grades.status', 'published')->pluck('enrollments.student_id');

        $this->enviar($estudiantes->all(), new Aviso('grade.published', __('Nota publicada: :t', ['t' => $item->title]),
            __('Ya puede ver su nota y la retroalimentación; si no está de acuerdo, puede solicitar revisión.'), route('mis-notas'), 'grade.published:item:'.$item->id));
    }

    /**
     * Avisa a los coordinadores vigentes de las carreras de la asignatura que el acta espera su validación (RF34).
     * La clave lleva la fecha de publicación: si el acta vuelve a publicarse tras una devolución, el aviso se repite.
     */
    public function actaPublicada(ActaPublicada $evento): void
    {
        $s = $this->seccionConActa($evento->seccionId);
        $coordinadores = DB::table('career_coordinators')->whereNull('valid_to')
            ->whereIn('career_id', DB::table('career_subjects')->join('study_plans', 'study_plans.id', '=', 'career_subjects.study_plan_id')
                ->where('career_subjects.subject_id', $s->subject_id)->select('study_plans.career_id'))
            ->pluck('user_id');

        $this->enviar($coordinadores->unique()->all(), new Aviso('grade_sheet.published', __('Acta por validar: :c', ['c' => $s->code.'-'.$s->grupo]),
            __('El docente publicó el acta de :a. Revísela y valídela o devuélvala con observaciones.', ['a' => $s->name]),
            route('actas'), 'grade_sheet.published:section:'.$s->id.':'.Carbon::parse($s->published_at)->timestamp));
    }

    /**
     * Avisa a los docentes vigentes de la sección que el Coordinador devolvió el acta, con el motivo (RF34).
     */
    public function actaDevuelta(ActaDevuelta $evento): void
    {
        $s = $this->seccionConActa($evento->seccionId);
        $docentes = DB::table('teaching_assignments')->where('section_id', $s->id)->whereNull('ended_at')->pluck('teacher_id');

        $this->enviar($docentes->unique()->all(), new Aviso('grade_sheet.returned', __('Acta devuelta: :c', ['c' => $s->code.'-'.$s->grupo]),
            __('El Coordinador devolvió el acta de :a. Observaciones: :m', ['a' => $s->name, 'm' => $evento->motivo]),
            route('secciones.acta', ['seccion' => $s->ulid]), 'grade_sheet.returned:section:'.$s->id.':'.Carbon::parse($s->updated_at)->timestamp));
    }

    public function revisionCuestionarioPublicada(RevisionCuestionarioPublicada $evento): void
    {
        $c = DB::table('assessments')->join('sections', 'sections.id', '=', 'assessments.section_id')->where('assessments.id', $evento->cuestionarioId)
            ->first(['assessments.id', 'assessments.ulid', 'assessments.title', 'sections.ulid as seccion']);
        $estudiantes = DB::table('quiz_attempts')->join('enrollments', 'enrollments.id', '=', 'quiz_attempts.enrollment_id')
            ->where('quiz_attempts.assessment_id', $c->id)->where('quiz_attempts.status', '!=', 'in_progress')->distinct()->pluck('enrollments.student_id');

        $this->enviar($estudiantes->all(), new Aviso('feedback.available', __('Revisión disponible: :t', ['t' => $c->title]),
            __('Ya puede ver la corrección de su intento.'), route('secciones.cuestionarios.show', ['seccion' => $c->seccion, 'cuestionario' => $c->ulid]), 'feedback.available:quiz:'.$c->id));
    }

    public function revisionSolicitada(RevisionSolicitada $evento): void
    {
        $s = $this->solicitud($evento->solicitud);
        $docentes = DB::table('teaching_assignments')->where('section_id', $s->section_id)->whereNull('ended_at')->pluck('teacher_id');

        $this->enviar($docentes->all(), new Aviso('grade_review.requested', __('Solicitud de revisión: :t', ['t' => $s->title]),
            trans_choice('{1} :n pide revisar 1 ítem.|[2,*] :n pide revisar :count ítems.', $s->items, ['n' => trim($s->first_name.' '.$s->last_name)]),
            route('secciones.revisiones', ['seccion' => $s->seccion]), 'grade_review.requested:'.$evento->solicitud));
    }

    public function revisionResuelta(RevisionResuelta $evento): void
    {
        $s = $this->solicitud($evento->solicitud);
        $cuerpo = $s->status === 'resolved_changed'
            ? __('Su nota cambió de :a a :b.', ['a' => number_format((float) $s->score_before, 1), 'b' => number_format((float) $s->score_after, 1)])
            : __('Su nota se mantiene en :a. Vea la respuesta del docente.', ['a' => number_format((float) $s->score_after, 1)]);
        $quiz = $s->assessment_type === 'quiz';

        $this->enviar([$s->student_id], new Aviso('grade_review.resolved', __('Revisión resuelta: :t', ['t' => $s->title]), $cuerpo,
            route($quiz ? 'secciones.cuestionarios.show' : 'secciones.tareas.show', ['seccion' => $s->seccion, $quiz ? 'cuestionario' : 'tarea' => $s->actividad]),
            'grade_review.resolved:'.$evento->solicitud));
    }

    public function prorrogaConcedida(ProrrogaConcedida $evento): void
    {
        $p = DB::table('assessment_extensions as x')->join('assessments as a', 'a.id', '=', 'x.assessment_id')->join('enrollments as e', 'e.id', '=', 'x.enrollment_id')
            ->join('sections', 'sections.id', '=', 'x.section_id')->where('x.id', $evento->prorrogaId)
            ->first(['x.kind', 'x.until', 'x.updated_at', 'a.title', 'a.ulid', 'a.assessment_type', 'e.student_id', 'sections.ulid as seccion']);
        $hasta = Carbon::parse($p->until)->timezone('America/El_Salvador')->format('d/m/Y H:i');
        $quiz = $p->assessment_type === 'quiz';

        $this->enviar([$p->student_id], new Aviso('extension.granted', __('Prórroga: :t', ['t' => $p->title]),
            $p->kind === 'submission' ? __('Puede entregar hasta el :f sin penalización.', ['f' => $hasta]) : __('Puede pedir revisión de su nota hasta el :f.', ['f' => $hasta]),
            route($quiz ? 'secciones.cuestionarios.show' : 'secciones.tareas.show', ['seccion' => $p->seccion, $quiz ? 'cuestionario' : 'tarea' => $p->ulid]),
            'extension.granted:'.$evento->prorrogaId.':'.Carbon::parse($p->updated_at)->timestamp));
    }

    /**
     * Avisa a los estudiantes matriculados y a los docentes vigentes que cambió el horario o el aula de la sección (RF08).
     */
    public function horarioCambiado(HorarioCambiado $evento): void
    {
        $s = DB::table('sections')->join('subjects', 'subjects.id', '=', 'sections.subject_id')->where('sections.id', $evento->seccionId)
            ->first(['sections.id', 'sections.ulid', 'sections.code as grupo', 'subjects.code', 'subjects.name']);
        $estudiantes = DB::table('enrollments')->where('section_id', $s->id)->where('status', 'active')->pluck('student_id');
        $docentes = DB::table('teaching_assignments')->where('section_id', $s->id)->whereNull('ended_at')->pluck('teacher_id');

        $this->enviar($estudiantes->concat($docentes)->unique()->all(), new Aviso('schedule.changed', __('Cambio de horario: :c', ['c' => $s->code.'-'.$s->grupo]),
            __(':a. :d', ['a' => $s->name, 'd' => $evento->detalle]),
            route('secciones.contenidos', ['seccion' => $s->ulid]), 'schedule.changed:section:'.$s->id.':'.$evento->cambio));
    }

    private function seccionConActa(int $seccionId): object
    {
        return DB::table('sections')->join('subjects', 'subjects.id', '=', 'sections.subject_id')->join('grade_sheets as g', 'g.section_id', '=', 'sections.id')
            ->where('sections.id', $seccionId)
            ->first(['sections.id', 'sections.ulid', 'sections.code as grupo', 'sections.subject_id', 'subjects.code', 'subjects.name', 'g.published_at', 'g.updated_at']);
    }

    private function solicitud(string $ulid): object
    {
        return DB::table('grade_review_requests as r')->join('assessments as a', 'a.id', '=', 'r.assessment_id')->join('enrollments as e', 'e.id', '=', 'r.enrollment_id')
            ->join('users as u', 'u.id', '=', 'e.student_id')->join('sections', 'sections.id', '=', 'r.section_id')->where('r.ulid', $ulid)
            ->first(['r.section_id', 'r.status', 'r.score_before', 'r.score_after', 'a.title', 'a.ulid as actividad', 'a.assessment_type', 'e.student_id',
                'u.first_name', 'u.last_name', 'sections.ulid as seccion', DB::raw('(select count(*) from grade_review_items i where i.request_id = r.id) as items')]);
    }

    /**
     * @param  array<int, int|string>  $usuarios
     */
    private function enviar(array $usuarios, Aviso $aviso): void
    {
        $this->notificaciones->enviar($usuarios, $aviso);
    }
}
