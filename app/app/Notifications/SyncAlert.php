<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/**
 * Alerte enregistrée en base et affichée sur le tableau de bord : jeton expiré, permission manquante,
 * échecs répétés, synchronisation à l'arrêt, sauvegarde ratée.
 */
class SyncAlert extends Notification
{
    use Queueable;

    public function __construct(
        public readonly string $title,
        public readonly string $message,
        public readonly ?int $accountId = null,
        public readonly string $kind = 'sync',
    ) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'title' => $this->title,
            'message' => $this->message,
            'account_id' => $this->accountId,
            'kind' => $this->kind,
        ];
    }
}
