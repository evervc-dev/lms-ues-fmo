<?php

namespace App\Modules\Academica\Services;

use App\Models\User;
use App\Modules\Academica\Jobs\BorrarEventoDePeriodo;
use App\Modules\Academica\Jobs\SincronizarEventoDePeriodo;
use App\Modules\Asistencia\Services\CalendarConexionService;
use App\Support\Alcance;
use App\Support\DbContext;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use stdClass;

/**
 * Calendario de evaluaciones del período (RF06, CP-RF06-04): el Administrador define las fechas
 * (`period_calendar_events`) y las sincroniza con Google Calendar. Cada fecha es un evento en el calendario del
 * Administrador que sincroniza, con el mismo OAuth de ADR-018, al que se invita a los docentes y estudiantes
 * involucrados en el período. `google_sync_refs` guarda el id del evento y el estado de cada fecha.
 */
class CalendarioPeriodoService
{
    public const ENTIDAD = 'period_calendar_event';

    public function __construct(private Alcance $alcance, private CalendarConexionService $conexion) {}

    /**
     * Fechas del período con su estado en Google Calendar (`sync_status`: pending, synced, failed, o null si nunca se
     * sincronizó).
     *
     * @return Collection<int, stdClass>
     */
    public function eventos(User $admin, int $periodoId): Collection
    {
        $this->alcance->exigir($admin, 'periodos.gestionar');

        return DB::table('period_calendar_events as e')
            ->leftJoin('google_sync_refs as g', fn ($j) => $j->on('g.entity_id', '=', 'e.id')->where('g.entity_type', self::ENTIDAD)->where('g.provider', 'google_calendar'))
            ->where('e.period_id', $periodoId)->orderBy('e.starts_at')
            ->get(['e.id', 'e.title', 'e.starts_at', 'e.ends_at', 'g.sync_status', 'g.last_error']);
    }

    /**
     * @throws ValidationException si la fecha queda fuera del período, el fin no es posterior al inicio o el período está cerrado.
     */
    public function agregar(User $admin, int $periodoId, string $titulo, string $inicio, ?string $fin): int
    {
        $this->alcance->exigir($admin, 'periodos.gestionar');
        $periodo = $this->periodoAbierto($periodoId);
        $desde = Carbon::parse($inicio);
        $hasta = $fin === null ? null : Carbon::parse($fin);

        if ($desde->toDateString() < $periodo->start_date || $desde->toDateString() > $periodo->end_date) {
            throw ValidationException::withMessages(['inicio' => __('La fecha debe estar dentro del período (del :ini al :fin).', [
                'ini' => Carbon::parse($periodo->start_date)->format('d/m/Y'), 'fin' => Carbon::parse($periodo->end_date)->format('d/m/Y')])]);
        }
        if ($hasta !== null && $hasta->lessThanOrEqualTo($desde)) {
            throw ValidationException::withMessages(['fin' => __('El fin debe ser posterior al inicio.')]);
        }

        return DbContext::run(fn () => DB::table('period_calendar_events')->insertGetId([
            'period_id' => $periodoId, 'title' => $titulo, 'starts_at' => $desde, 'ends_at' => $hasta, 'created_at' => now(), 'updated_at' => now(),
        ]), 'period_calendar_event.created');
    }

    /**
     * Quita la fecha. Si ya estaba en Google Calendar, el evento se borra en la cola «google» y Google avisa a los
     * invitados.
     */
    public function eliminar(User $admin, int $eventoId): void
    {
        $this->alcance->exigir($admin, 'periodos.gestionar');
        $evento = DB::table('period_calendar_events')->where('id', $eventoId)->first() ?? abort(404);
        $this->periodoAbierto((int) $evento->period_id);
        $externo = DB::table('google_sync_refs')->where('entity_type', self::ENTIDAD)->where('entity_id', $eventoId)->where('provider', 'google_calendar')->value('external_id');

        DbContext::run(function () use ($eventoId) {
            DB::table('google_sync_refs')->where('entity_type', self::ENTIDAD)->where('entity_id', $eventoId)->delete();
            DB::table('period_calendar_events')->where('id', $eventoId)->delete();
        }, 'period_calendar_event.deleted');

        if ($externo !== null) {
            BorrarEventoDePeriodo::dispatch((string) $externo, $admin->id)->afterCommit();
        }
    }

    /**
     * Envía todas las fechas del período a Google Calendar del Administrador, en la cola «google». Las fechas ya
     * sincronizadas se actualizan (título, horario e invitados) en vez de duplicarse.
     *
     * @return int Cantidad de fechas enviadas.
     *
     * @throws ValidationException si Calendar no está habilitado, el Administrador no lo conectó o no hay fechas.
     */
    public function sincronizar(User $admin, int $periodoId): int
    {
        $this->alcance->exigir($admin, 'periodos.gestionar');
        $this->periodoAbierto($periodoId);
        if (! $this->conexion->habilitada()) {
            throw ValidationException::withMessages(['calendario' => __('La conexión con Google Calendar no está habilitada en la plataforma.')]);
        }
        if (! $this->conexion->conectado($admin)) {
            throw ValidationException::withMessages(['calendario' => __('Conecte su Google Calendar en Mi perfil › Google Calendar para sincronizar.')]);
        }

        $ids = DB::table('period_calendar_events')->where('period_id', $periodoId)->pluck('id')->map(fn ($id) => (int) $id);
        if ($ids->isEmpty()) {
            throw ValidationException::withMessages(['calendario' => __('Agregue al menos una fecha al calendario de evaluaciones.')]);
        }

        DbContext::run(fn () => $ids->each(fn (int $id) => DB::table('google_sync_refs')->updateOrInsert(
            ['entity_type' => self::ENTIDAD, 'entity_id' => $id, 'provider' => 'google_calendar'],
            ['sync_status' => 'pending', 'last_error' => null, 'updated_at' => now(), 'created_at' => now()],
        )), 'period_calendar.sync_requested');
        $ids->each(fn (int $id) => SincronizarEventoDePeriodo::dispatch($id, $admin->id)->afterCommit());

        return $ids->count();
    }

    /**
     * Correos institucionales de los involucrados en el período: los docentes con una asignación vigente en sus
     * secciones y los estudiantes con una matrícula activa. Solo cuentas activas.
     *
     * @return list<string>
     */
    public static function involucrados(int $periodoId): array
    {
        $docentes = DB::table('teaching_assignments as t')->join('sections as s', 's.id', '=', 't.section_id')
            ->where('s.period_id', $periodoId)->whereNull('t.ended_at')->select('t.teacher_id as user_id');
        $estudiantes = DB::table('enrollments')->where('period_id', $periodoId)->where('status', 'active')->select('student_id as user_id');

        return DB::table('users')->where('is_active', true)->whereIn('id', $docentes->union($estudiantes))
            ->orderBy('institutional_email')->pluck('institutional_email')->map(fn ($c) => (string) $c)->values()->all();
    }

    private function periodoAbierto(int $periodoId): object
    {
        $periodo = DB::table('academic_periods')->where('id', $periodoId)->first() ?? abort(404);
        if ($periodo->status === 'closed') {
            throw ValidationException::withMessages(['calendario' => __('El período está cerrado: su calendario ya no se modifica.')]);
        }

        return $periodo;
    }
}
