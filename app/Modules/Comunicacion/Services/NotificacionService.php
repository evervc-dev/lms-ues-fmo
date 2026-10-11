<?php

namespace App\Modules\Comunicacion\Services;

use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * Notificaciones en la plataforma (RF23): lo propio de cada usuario.
 */
class NotificacionService
{
    public function listar(User $usuario, bool $soloSinLeer, int $porPagina = 20): LengthAwarePaginator
    {
        return $usuario->notifications()->when($soloSinLeer, fn ($q) => $q->whereNull('read_at'))->latest()->paginate($porPagina);
    }

    public function marcarLeida(User $usuario, string $id): void
    {
        $usuario->notifications()->whereKey($id)->whereNull('read_at')->update(['read_at' => now()]);
    }

    public function marcarTodas(User $usuario): int
    {
        return $usuario->unreadNotifications()->update(['read_at' => now()]);
    }
}
