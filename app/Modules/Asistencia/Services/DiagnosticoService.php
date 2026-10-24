<?php

namespace App\Modules\Asistencia\Services;

use App\Models\User;
use App\Support\Alcance;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Diagnóstico de asistencia (RF20, maqueta 31): intentos de marcación con su motivo y la distancia al
 * área. Solo lectura para Soporte; nunca expone coordenadas.
 */
class DiagnosticoService
{
    public const MOTIVOS = [
        'ok' => 'Registrado', 'token_expired' => 'Código vencido', 'out_of_range' => 'Fuera del área',
        'invalid_device' => 'Dispositivo inválido', 'no_location' => 'Sin ubicación', 'scan_limit' => 'Sin intentos',
        'session_closed' => 'Sesión cerrada', 'not_enrolled' => 'No matriculado', 'already_recorded' => 'Ya registrado',
    ];

    public function __construct(private Alcance $alcance) {}

    /**
     * Intentos de un estudiante (correo, carné o nombre) o, sin búsqueda, los rechazos de hoy.
     *
     * @return Collection<int, object>
     */
    public function intentos(User $actor, string $buscar = ''): Collection
    {
        $this->alcance->exigir($actor, 'asistencia.diagnostico.ver');
        $buscar = mb_strtolower(trim($buscar));

        return DB::table('attendance_scan_attempts as a')
            ->join('attendance_sessions as s', 's.id', '=', 'a.session_id')
            ->join('sections', 'sections.id', '=', 's.section_id')
            ->join('subjects', 'subjects.id', '=', 'sections.subject_id')
            ->join('users as u', 'u.id', '=', 'a.student_id')
            ->leftJoin('student_profiles as p', 'p.user_id', '=', 'u.id')
            ->when($buscar === '', fn ($q) => $q->where('a.result', '!=', 'ok')->where('a.occurred_at', '>=', now()->startOfDay()))
            ->when($buscar !== '', fn ($q) => $q->where(fn ($q) => $q->whereRaw('lower(u.institutional_email) like ?', ["%{$buscar}%"])
                ->orWhereRaw('lower(p.student_code) like ?', ["%{$buscar}%"])
                ->orWhereRaw("lower(u.first_name || ' ' || u.last_name) like ?", ["%{$buscar}%"])))
            ->orderByDesc('a.occurred_at')->limit(100)
            ->get(['a.id', 'a.result', 'a.distance_m', 'a.occurred_at', 's.session_date', 'subjects.code as materia', 'sections.code as grupo',
                'u.first_name', 'u.last_name', 'u.institutional_email', 'p.student_code']);
    }

    /**
     * @return array<string, int>
     */
    public function resumenDeHoy(User $actor): array
    {
        $this->alcance->exigir($actor, 'asistencia.diagnostico.ver');

        return DB::table('attendance_scan_attempts')->where('occurred_at', '>=', now()->startOfDay())
            ->groupBy('result')->selectRaw('result, count(*) as total')->pluck('total', 'result')->map(fn ($n) => (int) $n)->all();
    }
}
