<?php

namespace App\Modules\Reportes\Services;

use App\Models\User;
use App\Modules\Academica\Services\PeriodoService;
use App\Modules\Asistencia\Services\AsistenciaService;
use App\Modules\Reportes\Notifications\ReporteProgramado;
use App\Support\Alcance;
use App\Support\DbContext;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Reportes (RF25): asistencia, notas, bajo rendimiento y carga docente del período en curso, siempre
 * dentro del alcance del rol (el docente, solo sus secciones). Exportación CSV y programación por correo;
 * Excel y PDF llegan con sus librerías, y el envío programado lo hace el job de la cola «reportes».
 */
class ReporteService
{
    public const TIPOS = [
        'asistencia' => 'Asistencia por sección',
        'notas' => 'Notas por sección',
        'bajo_rendimiento' => 'Estudiantes en riesgo',
        'carga_docente' => 'Carga docente',
    ];

    public function __construct(private Alcance $alcance) {}

    /**
     * @return array{columnas: array<int, string>, filas: Collection<int, array<int, mixed>>}
     */
    public function generar(User $usuario, string $tipo): array
    {
        $this->alcance->exigir($usuario, 'reportes.ver');
        abort_unless(array_key_exists($tipo, self::TIPOS), 404);
        $secciones = $this->alcance->secciones(DB::table('sections')->where('period_id', PeriodoService::activoId()), $usuario, 'reportes.ver')->pluck('sections.id');
        $base = fn () => DB::table('sections')->join('subjects', 'subjects.id', '=', 'sections.subject_id')->whereIn('sections.id', $secciones)
            ->orderBy('subjects.code')->orderBy('sections.code');

        return match ($tipo) {
            'asistencia' => [
                'columnas' => [__('Sección'), __('Asignatura'), __('Estudiantes'), __('Clases'), __('Asistencia %')],
                'filas' => $base()->get(['sections.id', 'subjects.code', 'subjects.name', 'sections.code as grupo',
                    DB::raw("(select count(*) from enrollments e where e.section_id = sections.id and e.status = 'active') as estudiantes"),
                    DB::raw('(select count(*) from attendance_sessions s where s.section_id = sections.id) as clases'),
                    DB::raw('(select '.AsistenciaService::porcentajeSql().' from attendance_records r where r.section_id = sections.id) as porcentaje')])
                    ->map(fn ($s) => [$s->code.' · '.$s->grupo, $s->name, $s->estudiantes, $s->clases, $s->porcentaje]),
            ],
            'notas' => [
                'columnas' => [__('Sección'), __('Asignatura'), __('Notas publicadas'), __('Promedio'), __('Notas < 6')],
                'filas' => $base()->get(['sections.id', 'subjects.code', 'subjects.name', 'sections.code as grupo',
                    DB::raw("(select count(*) from grades g where g.section_id = sections.id and g.status = 'published') as publicadas"),
                    DB::raw("(select round(avg(g.score), 2) from grades g where g.section_id = sections.id and g.status = 'published') as promedio"),
                    DB::raw("(select count(*) from grades g where g.section_id = sections.id and g.status = 'published' and g.score < 6) as bajas")])
                    ->map(fn ($s) => [$s->code.' · '.$s->grupo, $s->name, $s->publicadas, $s->promedio, $s->bajas]),
            ],
            'bajo_rendimiento' => [
                'columnas' => [__('Estudiante'), __('Carné'), __('Sección'), __('Alerta'), __('Desde')],
                'filas' => DB::table('academic_alerts as a')->join('enrollments as e', 'e.id', '=', 'a.enrollment_id')->join('users as u', 'u.id', '=', 'e.student_id')
                    ->leftJoin('student_profiles as p', 'p.user_id', '=', 'u.id')->join('sections', 'sections.id', '=', 'e.section_id')->join('subjects', 'subjects.id', '=', 'sections.subject_id')
                    ->whereIn('e.section_id', $secciones)->whereNull('a.closed_at')->orderBy('u.last_name')->limit(2000)
                    ->get(['u.first_name', 'u.last_name', 'p.student_code', 'subjects.code', 'sections.code as grupo', 'a.alert_type', 'a.opened_at'])
                    ->map(fn ($a) => [$a->last_name.', '.$a->first_name, $a->student_code, $a->code.' · '.$a->grupo,
                        ['attendance_85' => __('Asistencia < 85 %'), 'attendance_78' => __('Asistencia < 78 %'), 'attendance_75' => __('Asistencia < 75 %'), 'grade_risk' => __('Riesgo de reprobar')][$a->alert_type],
                        Carbon::parse($a->opened_at)->format('d/m/Y')]),
            ],
            'carga_docente' => [
                'columnas' => [__('Docente'), __('Secciones'), __('Estudiantes')],
                'filas' => DB::table('teaching_assignments as t')->join('users as u', 'u.id', '=', 't.teacher_id')->whereIn('t.section_id', $secciones)->whereNull('t.ended_at')
                    ->groupBy('u.id', 'u.first_name', 'u.last_name')->orderBy('u.last_name')
                    ->get(['u.first_name', 'u.last_name', DB::raw('count(*) as secciones'),
                        DB::raw("sum((select count(*) from enrollments e where e.section_id = t.section_id and e.status = 'active')) as estudiantes")])
                    ->map(fn ($d) => [$d->last_name.', '.$d->first_name, $d->secciones, (int) $d->estudiantes]),
            ],
        };
    }

    /**
     * @return Collection<int, object>
     */
    public function programados(User $usuario): Collection
    {
        return DB::table('scheduled_reports')->where('user_id', $usuario->id)->orderBy('next_run_at')->get();
    }

    /**
     * Programa el envío por correo. Cada usuario tiene un solo envío de cada reporte con cada frecuencia
     * (índice único `scheduled_reports_user_id_report_type_frequency_unique`): si ya lo tiene, se le avisa
     * en vez de repetirlo, porque antes se podía programar el mismo reporte tantas veces como clics
     * (revisión de QA del 27/10/2026).
     */
    public function programar(User $usuario, string $tipo, string $frecuencia): void
    {
        $this->alcance->exigir($usuario, 'reportes.programar');
        if (! array_key_exists($tipo, self::TIPOS) || ! in_array($frecuencia, ['weekly', 'monthly'], true)) {
            throw ValidationException::withMessages(['tipo' => __('Elija un reporte y una frecuencia válidos.')]);
        }
        $siguiente = $frecuencia === 'weekly' ? now()->next('Monday')->setTime(7, 0) : now()->addMonth()->startOfMonth()->setTime(7, 0);
        $repetido = ValidationException::withMessages(['tipo' => __('Ya tiene programado «:reporte» con esa frecuencia. Cancele el envío de la lista si quiere cambiarlo.', ['reporte' => __(self::TIPOS[$tipo])])]);

        DbContext::run(function () use ($usuario, $tipo, $frecuencia, $siguiente, $repetido) {
            $yaLoTiene = DB::table('scheduled_reports')->where('user_id', $usuario->id)->where('report_type', $tipo)
                ->where('frequency', $frecuencia)->lockForUpdate()->exists();
            if ($yaLoTiene) {
                throw $repetido;
            }

            try {
                DB::table('scheduled_reports')->insert(['user_id' => $usuario->id, 'report_type' => $tipo, 'filters' => json_encode([]), 'frequency' => $frecuencia,
                    'next_run_at' => $siguiente, 'created_at' => now(), 'updated_at' => now()]);
            } catch (UniqueConstraintViolationException) {
                // Dos clics a la vez: el índice único es la última palabra.
                throw $repetido;
            }
        }, 'report.scheduled');
    }

    /**
     * Contenido CSV del reporte, con BOM para que Excel abra bien los acentos.
     *
     * @param  array{columnas: array<int, string>, filas: Collection<int, array<int, mixed>>}  $reporte
     */
    public static function csv(array $reporte): string
    {
        $salida = fopen('php://temp', 'r+');
        fwrite($salida, "\xEF\xBB\xBF");
        fputcsv($salida, $reporte['columnas']);
        foreach ($reporte['filas'] as $fila) {
            fputcsv($salida, $fila);
        }
        rewind($salida);
        $contenido = (string) stream_get_contents($salida);
        fclose($salida);

        return $contenido;
    }

    /**
     * Genera los reportes programados que ya tocan y se los manda por correo a quien los programó (RF25). Lo corre
     * el job EnviarReportesProgramados en la cola «reportes».
     *
     * Idempotente: cada reporte se toma con la fila bloqueada y su próxima fecha avanza en la misma transacción,
     * así que repetir el job no lo envía dos veces. Si quien lo programó ya no tiene permiso, no se envía.
     *
     * @return int Reportes enviados.
     */
    public function enviarProgramados(): int
    {
        $enviados = 0;
        foreach (DB::table('scheduled_reports')->where('next_run_at', '<=', now())->pluck('id') as $id) {
            $envio = DbContext::system(function () use ($id) {
                $programado = DB::table('scheduled_reports')->where('id', $id)->where('next_run_at', '<=', now())->lockForUpdate()->first();
                if ($programado === null) {
                    return null;
                }
                DB::table('scheduled_reports')->where('id', $id)->update(['next_run_at' => self::siguiente($programado->frequency, Carbon::parse($programado->next_run_at)), 'updated_at' => now()]);

                return $programado;
            }, 'report.scheduled_run');
            $usuario = $envio ? User::query()->where('is_active', true)->find($envio->user_id) : null;
            if ($usuario === null || ! array_key_exists($envio->report_type, self::TIPOS)) {
                continue;
            }

            try {
                $reporte = $this->generar($usuario, $envio->report_type);
            } catch (AuthorizationException) {
                continue;
            }
            $usuario->notify(new ReporteProgramado($envio->report_type, self::csv($reporte), count($reporte['filas'])));
            $enviados++;
        }

        return $enviados;
    }

    /**
     * Próxima fecha de un reporte programado: el lunes siguiente o el primer día del mes siguiente, a las 7:00, y
     * siempre en el futuro aunque el programador haya estado detenido.
     */
    private static function siguiente(string $frecuencia, Carbon $desde): Carbon
    {
        $proxima = $desde->copy();
        do {
            $proxima = $frecuencia === 'weekly' ? $proxima->next('Monday')->setTime(7, 0) : $proxima->addMonthNoOverflow()->startOfMonth()->setTime(7, 0);
        } while ($proxima->lte(now()));

        return $proxima;
    }

    public function cancelarProgramado(User $usuario, int $id): void
    {
        DbContext::run(fn () => DB::table('scheduled_reports')->where('id', $id)->where('user_id', $usuario->id)->delete(), 'report.unscheduled');
    }
}
