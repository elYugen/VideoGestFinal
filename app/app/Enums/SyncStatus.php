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
}
