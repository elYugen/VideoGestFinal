<?php

namespace App\Enums;

/**
 * Statut d'une vidéo sur une plateforme donnée (calendrier éditorial).
 *
 * « Programmée » signifie uniquement qu'une date est enregistrée dans CreatorOS :
 * aucune publication automatique n'est jamais effectuée.
 */
enum PlanningStatus: string
{
    case Idea = 'idea';
    case ToPrepare = 'to_prepare';
    case Editing = 'editing';
    case Ready = 'ready';
    case Scheduled = 'scheduled';
    case Published = 'published';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Idea => 'Idée',
            self::ToPrepare => 'À préparer',
            self::Editing => 'En montage',
            self::Ready => 'Prête',
            self::Scheduled => 'Programmée',
            self::Published => 'Publiée',
            self::Cancelled => 'Annulée',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Idea, self::ToPrepare => 'neutral',
            self::Editing => 'warning',
            self::Ready, self::Scheduled => 'accent',
            self::Published => 'success',
            self::Cancelled => 'danger',
        };
    }
}
