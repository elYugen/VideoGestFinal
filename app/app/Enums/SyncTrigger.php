<?php

namespace App\Enums;

enum SyncTrigger: string
{
    case Manual = 'manual';
    case Scheduled = 'scheduled';

    public function label(): string
    {
        return match ($this) {
            self::Manual => 'Manuelle',
            self::Scheduled => 'Automatique',
        };
    }
}
