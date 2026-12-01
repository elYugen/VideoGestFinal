<?php

namespace App\Enums;

enum SyncJobType: string
{
    case Profile = 'profile';
    case Publications = 'publications';
    case Metrics = 'metrics';
    case DailyMetrics = 'daily_metrics';
    case TokenRefresh = 'token_refresh';

    public function label(): string
    {
        return match ($this) {
            self::Profile => 'Profil',
            self::Publications => 'Publications',
            self::Metrics => 'Statistiques',
            self::DailyMetrics => 'Statistiques journalières',
            self::TokenRefresh => 'Renouvellement du jeton',
        };
    }
}
