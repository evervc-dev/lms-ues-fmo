<?php

namespace App\Modules\Comunicacion\Livewire;

use Illuminate\Contracts\View\View;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * Campana de la cabecera (RF23, ADR-010): el contador de avisos sin leer se actualiza en vivo con el canal privado
 * del usuario en Reverb. Si el WebSocket no conecta, la vista consulta cada 15 s. El conteo se relee siempre de la
 * base de datos (no se suma en el cliente), así que un aviso repetido que la bandeja ignoró no sube el número.
 */
class CampanaAvisos extends Component
{
    public int $sinLeer = 0;

    public function mount(int $sinLeer = 0): void
    {
        $this->sinLeer = $sinLeer;
    }

    /**
     * @return array<string, string>
     */
    public function getListeners(): array
    {
        return ['echo-private:App.Models.User.'.auth()->id().',.Illuminate\Notifications\Events\BroadcastNotificationCreated' => 'llegoAviso'];
    }

    /**
     * @param  array<string, mixed>  $aviso  carga del broadcast: title, body, url, event_code
     */
    public function llegoAviso(array $aviso = []): void
    {
        $this->sincronizar($aviso['title'] ?? null);
    }

    public function refrescar(): void
    {
        $this->sincronizar(null);
    }

    #[On('avisos-actualizados')]
    public function alActualizarse(): void
    {
        $this->sinLeer = $this->contar();
    }

    public function render(): View
    {
        return view('modules.comunicacion.campana-avisos');
    }

    private function sincronizar(?string $titulo): void
    {
        $anterior = $this->sinLeer;
        $this->sinLeer = $this->contar();

        if ($this->sinLeer > $anterior) {
            $this->dispatch('campana-nueva');
            $this->dispatch('aviso', tipo: 'info', mensaje: $titulo ?? __('Tiene un aviso nuevo.'));
        }
    }

    private function contar(): int
    {
        return auth()->user()->unreadNotifications()->count();
    }
}
