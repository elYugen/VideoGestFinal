<?php

namespace App\Enums;

enum MediaRole: string
{
    case Source = 'source';
    case Thumbnail = 'thumbnail';
    case Export = 'export';

    public function label(): string
    {
        return match ($this) {
            self::Source => 'Fichier source',
            self::Thumbnail => 'Miniature',
            self::Export => 'Export',
        };
    }
}
