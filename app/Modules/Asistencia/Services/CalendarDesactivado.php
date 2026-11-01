<?php

namespace App\Modules\Asistencia\Services;

use App\Models\User;
use Illuminate\Support\Carbon;

/**
 * Calendar sin integración (RF21): no crea eventos. Es la implementación mientras no exista el cliente OAuth de
 * Google; la clase virtual sigue funcionando con el enlace de Meet que escribe el docente.
 */
class CalendarDesactivado implements CalendarGateway
{
    public function crearClase(User $docente, string $titulo, Carbon $inicio, int $minutos, array $invitados): ?array
    {
        return null;
    }
}
