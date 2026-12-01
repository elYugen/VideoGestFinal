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

    public function tone(): string
    {
        return match ($this) {
            self::New => 'accent',
            self::InProgress => 'warning',
            self::Converted => 'success',
            self::Discarded => 'neutral',
        };
    }

    /**
     * Statuts que l'on peut choisir à la main ; « Transformée » est posé par la conversion en vidéo.
     *
     * @return list<self>
     */
    public static function selectable(): array
    {
        return [self::New, self::InProgress, self::Discarded];
    }
}
