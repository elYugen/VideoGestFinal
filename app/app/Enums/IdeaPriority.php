<?php

namespace App\Enums;

/** Priorité d'une idée : 1 = à traiter en premier. */
enum IdeaPriority: int
{
    case High = 1;
    case Normal = 2;
    case Low = 3;

    public function label(): string
    {
        return match ($this) {
            self::High => 'Haute',
            self::Normal => 'Normale',
            self::Low => 'Basse',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::High => 'danger',
            self::Normal => 'neutral',
            self::Low => 'neutral',
        };
    }
}
