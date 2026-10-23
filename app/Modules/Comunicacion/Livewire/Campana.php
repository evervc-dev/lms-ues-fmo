<?php

namespace App\Modules\Comunicacion\Livewire;

use App\Modules\Comunicacion\Services\NotificacionService;
use Illuminate\Contracts\View\View;
use Livewire\Component;

/**
 * Campana de la cabecera (RF23, docs/13 Layout/Layout base.md): el contador de avisos sin leer y un panel con
 * los últimos 10. Llega en vivo por Reverb y, si el WebSocket no conecta, consulta cada 15 s (ADR-010, ADR-043).
 *
 * Es lo propio de cada usuario (alcance P): solo lee y marca los avisos del usuario autenticado.
 */
class Campana extends Component
{
    /**
     * Un aviso nuevo llega por el evento de Laravel (`BroadcastNotificationCreated`); uno que se sumó a otro
     * reciente, por `avisos.actualizados`. Los dos solo piden volver a leer. El prefijo «.» le dice a Echo
     * que el nombre del evento es el completo y no debe anteponerle el espacio de nombres de la aplicación.
     *
     * @return array<string, string>
     */
    public function getListeners(): array
    {
        $canal = 'echo-private:App.Models.User.'.auth()->id();

        return [
            $canal.',.Illuminate\\Notifications\\Events\\BroadcastNotificationCreated' => 'refrescar',
            $canal.',.avisos.actualizados' => 'refrescar',
        ];
    }

    public function refrescar(): void
    {
        // Volver a pintar basta: render() lee de la base.
    }

    public function abrir(string $id, NotificacionService $notificaciones): void
    {
        $aviso = auth()->user()->notifications()->whereKey($id)->first();
        $notificaciones->marcarLeida(auth()->user(), $id);

        $url = $aviso?->data['url'] ?? null;
        if ($url !== null) {
            $this->redirect($url, navigate: str_starts_with($url, url('/')));
        }
    }

    public function marcarTodas(NotificacionService $notificaciones): void
    {
        $notificaciones->marcarTodas(auth()->user());
    }

    public function render(NotificacionService $notificaciones): View
    {
        return view('modules.comunicacion.campana', [
            'sinLeer' => $notificaciones->contarSinLeer(auth()->user()),
            'recientes' => $notificaciones->recientes(auth()->user()),
        ]);
    }
}
