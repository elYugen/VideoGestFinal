<?php

namespace App\Enums;

enum IdeaStatus: string
{
    case New = 'new';
    case InProgress = 'in_progress';
    case Converted = 'converted';
    case Discarded = 'discarded';

    public function label(): string
    {
        return match ($this) {
            self::New => 'Nouvelle',
            self::InProgress => 'En réflexion',
            self::Converted => 'Transformée en vidéo',
            self::Discarded => 'Abandonnée',
        };
    }
}
