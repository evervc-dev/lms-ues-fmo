<?php

namespace App\Modules\Comunicacion\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\BroadcastMessage;
use Illuminate\Notifications\Notification;

/**
 * Aviso en la bandeja de la plataforma (RF23), en la cola `notificaciones`. Va por `database` (la bandeja) y por
 * `broadcast` (Reverb, canal privado del usuario, ADR-010). El envío por correo queda para RF23.
 */
class Aviso extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public string $evento,
        public string $titulo,
        public string $cuerpo,
        public ?string $url = null,
        public ?string $dedup = null,
    ) {
        $this->onQueue('notificaciones');
    }

    /**
     * @return array<int, class-string>
     */
    public function via(object $notifiable): array
    {
        return [CanalAvisos::class, 'broadcast'];
    }

    /**
     * @return array{title: string, body: string, url: string|null}
     */
    public function toDatabase(object $notifiable): array
    {
        return ['title' => $this->titulo, 'body' => $this->cuerpo, 'url' => $this->url];
    }

    public function toBroadcast(object $notifiable): BroadcastMessage
    {
        return (new BroadcastMessage($this->toDatabase($notifiable) + ['event_code' => $this->evento]))->onQueue('notificaciones');
    }
}
