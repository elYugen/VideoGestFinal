<?php

namespace App\Enums;

enum SyncStatus: string
{
    case Running = 'running';
    case Success = 'success';
    case Partial = 'partial';
    case Failed = 'failed';

    public function label(): string
    {
        return match ($this) {
            self::Running => 'En cours',
            self::Success => 'Réussie',
            self::Partial => 'Partielle',
            self::Failed => 'Échec',
        };
    }

    /** Ton visuel du badge : accent, success, warning ou danger. */
    public function tone(): string
    {
        return match ($this) {
            self::Running => 'accent',
            self::Success => 'success',
            self::Partial => 'warning',
            self::Failed => 'danger',
        };
    }
}
