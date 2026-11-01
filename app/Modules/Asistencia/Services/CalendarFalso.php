<?php

namespace App\Modules\Asistencia\Services;

use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * Calendar falso para las pruebas (RF21, Estrategia de pruebas): guarda lo que se le pidió y devuelve un evento con
 * un enlace de Meet de mentira, sin llamar a Google.
 */
class CalendarFalso implements CalendarGateway
{
    /** @var list<array{docente: int, titulo: string, inicio: string, minutos: int, invitados: list<string>}> */
    public array $creados = [];

    /** @var list<array{docente: int, evento: string}> */
    public array $cancelados = [];

    public function crearClase(User $docente, string $titulo, Carbon $inicio, int $minutos, array $invitados): ?array
    {
        $this->creados[] = ['docente' => $docente->id, 'titulo' => $titulo, 'inicio' => $inicio->toIso8601String(), 'minutos' => $minutos, 'invitados' => $invitados];

        return ['evento' => 'evento-'.Str::lower(Str::random(10)), 'meet' => 'https://meet.google.com/abc-defg-hij'];
    }

    public function cancelarClase(User $docente, string $eventoId): ?bool
    {
        $this->cancelados[] = ['docente' => $docente->id, 'evento' => $eventoId];

        return true;
    }
}
