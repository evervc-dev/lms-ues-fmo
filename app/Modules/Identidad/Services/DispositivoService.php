<?php

namespace App\Modules\Identidad\Services;

use App\Models\User;
use App\Support\Alcance;
use App\Support\DbContext;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Teléfono de asistencia (RF27, Flujo Registro y cambio de dispositivo).
 * El estudiante solicita el cambio; Soporte aprueba (revoca el anterior) o rechaza con motivo.
 */
class DispositivoService
{
    public function __construct(private Alcance $alcance) {}

    /**
     * @return Collection<int, object>
     */
    public function solicitudes(User $actor, string $estado = 'pending'): Collection
    {
        $this->alcance->exigir($actor, 'dispositivos.gestionar');

        return DB::table('device_change_requests as r')->join('users as u', 'u.id', '=', 'r.student_id')
            ->leftJoin('student_profiles as p', 'p.user_id', '=', 'u.id')
            ->leftJoin('users as s', 's.id', '=', 'r.resolved_by')
            ->when($estado === 'pending', fn ($q) => $q->where('r.status', 'pending'), fn ($q) => $q->where('r.status', '!=', 'pending'))
            ->orderBy($estado === 'pending' ? 'r.created_at' : 'r.resolved_at', $estado === 'pending' ? 'asc' : 'desc')
            ->limit(100)
            ->get(['r.id', 'r.student_id', 'r.reason', 'r.status', 'r.created_at', 'r.resolved_at', 'r.justification_path',
                'u.first_name', 'u.last_name', 'u.institutional_email', 'p.student_code',
                DB::raw("s.first_name || ' ' || s.last_name as resuelta_por")]);
    }

    /**
     * Teléfonos y cambios anteriores del estudiante.
     *
     * @return array{dispositivos: Collection<int, object>, cambioReciente: bool}
     */
    public function historial(int $estudianteId): array
    {
        $dispositivos = DB::table('student_devices')->where('student_id', $estudianteId)->orderByDesc('created_at')
            ->get(['id', 'status', 'created_at', 'last_used_at', 'revoked_at']);

        return ['dispositivos' => $dispositivos, 'cambioReciente' => $this->cambioReciente($estudianteId)];
    }

    public function aprobar(User $actor, int $solicitudId): void
    {
        $this->alcance->exigir($actor, 'dispositivos.gestionar');
        $solicitud = $this->pendiente($solicitudId);

        DbContext::run(function () use ($actor, $solicitud) {
            $activos = DB::table('student_devices')->where('student_id', $solicitud->student_id)->where('status', 'active')->pluck('id');
            DB::table('student_devices')->whereIn('id', $activos)->update(['status' => 'revoked', 'revoked_at' => now(), 'revoked_by' => $actor->id, 'updated_at' => now()]);
            foreach ($activos as $id) {
                DB::table('device_events')->insert(['device_id' => $id, 'event_type' => 'revoked', 'occurred_at' => now()]);
            }
            DB::table('device_change_requests')->where('id', $solicitud->id)->update(['status' => 'approved', 'resolved_by' => $actor->id, 'resolved_at' => now(), 'updated_at' => now()]);
        }, 'device.change_approved');
    }

    public function rechazar(User $actor, int $solicitudId, string $motivo): void
    {
        $this->alcance->exigir($actor, 'dispositivos.gestionar');
        $solicitud = $this->pendiente($solicitudId);

        DbContext::run(fn () => DB::table('device_change_requests')->where('id', $solicitud->id)
            ->update(['status' => 'rejected', 'resolved_by' => $actor->id, 'resolved_at' => now(), 'updated_at' => now()]), 'device.change_rejected', $motivo);
    }

    /**
     * El estudiante pide cambiar de teléfono. Si ya cambió en los últimos 30 días, debe adjuntar una justificación.
     */
    public function solicitarCambio(User $estudiante, string $motivo, ?string $justificacion = null): void
    {
        $this->alcance->exigir($estudiante, 'dispositivo.solicitar-cambio');

        if (DB::table('device_change_requests')->where('student_id', $estudiante->id)->where('status', 'pending')->exists()) {
            throw ValidationException::withMessages(['motivo' => __('Ya tiene una solicitud pendiente. Espere la respuesta de Soporte.')]);
        }
        if ($this->cambioReciente($estudiante->id) && $justificacion === null) {
            throw ValidationException::withMessages(['justificacion' => __('Cambió de teléfono hace menos de 30 días: adjunte una justificación.')]);
        }

        DbContext::run(fn () => DB::table('device_change_requests')->insert([
            'student_id' => $estudiante->id, 'reason' => $motivo, 'justification_path' => $justificacion, 'status' => 'pending',
            'created_at' => now(), 'updated_at' => now(),
        ]), 'device.change_requested');
    }

    private function cambioReciente(int $estudianteId): bool
    {
        return DB::table('device_change_requests')->where('student_id', $estudianteId)->where('status', 'approved')
            ->where('resolved_at', '>=', now()->subDays(30))->exists();
    }

    private function pendiente(int $solicitudId): object
    {
        $solicitud = DB::table('device_change_requests')->where('id', $solicitudId)->first();
        if ($solicitud === null || $solicitud->status !== 'pending') {
            throw ValidationException::withMessages(['solicitud' => __('La solicitud ya fue resuelta.')]);
        }

        return $solicitud;
    }
}
