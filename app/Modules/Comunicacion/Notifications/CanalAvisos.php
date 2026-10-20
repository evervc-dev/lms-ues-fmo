<?php

namespace App\Modules\Comunicacion\Notifications;

use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Notifications\Channels\DatabaseChannel;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\DB;

/**
 * Canal `database` de la bandeja (RF23) que también llena `event_code` y `dedup_key` de la tabla notifications.
 * Un mismo aviso (dedup_key) llega una sola vez a cada usuario: el índice único parcial lo garantiza.
 */
class CanalAvisos extends DatabaseChannel
{
    /**
     * Un aviso repetido (mismo dedup_key para el mismo usuario) se ignora en silencio. El insert va en su propio
     * savepoint: en PostgreSQL un INSERT fallido abortaría la transacción que lo envuelve.
     *
     * @param  mixed  $notifiable
     */
    public function send($notifiable, Notification $notification): mixed
    {
        try {
            return DB::transaction(fn () => parent::send($notifiable, $notification));
        } catch (UniqueConstraintViolationException) {
            return null;
        }
    }

    /**
     * @param  mixed  $notifiable
     * @return array<string, mixed>
     */
    protected function buildPayload($notifiable, Notification $notification): array
    {
        return parent::buildPayload($notifiable, $notification) + [
            'event_code' => $notification instanceof Aviso ? $notification->evento : null,
            'dedup_key' => $notification instanceof Aviso ? $notification->dedup : null,
        ];
    }
}
