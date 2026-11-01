<?php

namespace App\Modules\Asistencia\Services;

use App\Models\User;
use Illuminate\Support\Carbon;

/**
 * Google Calendar detrás de una interfaz (RF21, ADR-018, docs/06 Arquitectura/Integraciones con Google.md): crea
 * el evento de una clase virtual en el calendario del docente, con su enlace de Meet, e invita a los matriculados.
 *
 * Mientras TI no entregue el cliente OAuth, la implementación registrada es `CalendarDesactivado`, que no hace nada;
 * las pruebas usan `CalendarFalso`. La de Google irá con el permiso `calendar.events` del docente.
 */
interface CalendarGateway
{
    /**
     * @param  list<string>  $invitados  Correos institucionales de los matriculados.
     * @return array{evento: string, meet: string}|null El evento y su enlace de Meet, o null si la integración no está disponible.
     */
    public function crearClase(User $docente, string $titulo, Carbon $inicio, int $minutos, array $invitados): ?array;
}
