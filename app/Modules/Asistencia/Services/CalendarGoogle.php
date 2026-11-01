<?php

namespace App\Modules\Asistencia\Services;

use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Google Calendar real (RF21, ADR-018): `events.insert` en el calendario principal del docente, con enlace de Meet
 * (`conferenceDataVersion=1`, `hangoutsMeet`) e invitación a los matriculados (`sendUpdates=all`). Se llama desde
 * el job `CrearEventoDeClase`, en la cola «google»; un error de Google se lanza para que el job reintente.
 *
 * Solo se invita a correos @ues.edu.sv. Si el docente no conectó su cuenta o Google revocó el permiso, devuelve
 * null y la clase queda programada sin evento.
 */
class CalendarGoogle implements CalendarGateway
{
    private const EVENTOS = 'https://www.googleapis.com/calendar/v3/calendars/primary/events';

    public function __construct(private CalendarConexionService $conexion) {}

    public function crearClase(User $docente, string $titulo, Carbon $inicio, int $minutos, array $invitados): ?array
    {
        if (! $this->conexion->delDominio($docente->institutional_email)) {
            return null;
        }
        $token = $this->conexion->tokenDeAcceso($docente);
        if ($token === null) {
            return null;
        }

        $zona = (string) config('app.timezone');
        $asistentes = collect($invitados)->map(fn (string $correo) => mb_strtolower(trim($correo)))
            ->filter(fn (string $correo) => $this->conexion->delDominio($correo))->unique()->values()
            ->map(fn (string $correo) => ['email' => $correo])->all();

        $evento = Http::withToken($token)->timeout(20)
            ->withQueryParameters(['conferenceDataVersion' => 1, 'sendUpdates' => 'all'])
            ->post(self::EVENTOS, [
                'summary' => $titulo,
                'start' => ['dateTime' => $inicio->copy()->timezone($zona)->toIso8601String(), 'timeZone' => $zona],
                'end' => ['dateTime' => $inicio->copy()->timezone($zona)->addMinutes($minutos)->toIso8601String(), 'timeZone' => $zona],
                'attendees' => $asistentes,
                'conferenceData' => ['createRequest' => ['requestId' => (string) Str::uuid(), 'conferenceSolutionKey' => ['type' => 'hangoutsMeet']]],
                'guestsCanInviteOthers' => false,
            ])->throw()->json();

        return ['evento' => (string) $evento['id'], 'meet' => $evento['hangoutLink'] ?? null];
    }
}
