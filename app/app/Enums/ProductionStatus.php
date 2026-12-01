<?php

namespace App\Enums;

/** Avancement de la production d'une vidéo, indépendamment des plateformes. */
enum ProductionStatus: string
{
    case Idea = 'idea';
    case ToPrepare = 'to_prepare';
    case Editing = 'editing';
    case Ready = 'ready';

    public function label(): string
    {
        return match ($this) {
            self::Idea => 'Idée',
            self::ToPrepare => 'À préparer',
            self::Editing => 'En montage',
            self::Ready => 'Prête',
        };
    }
}
