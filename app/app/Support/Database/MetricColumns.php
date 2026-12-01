<?php

namespace App\Support\Database;

use Illuminate\Database\Schema\Blueprint;

/**
 * Colonnes de métriques normalisées, partagées par `statistics` et `statistic_snapshots`.
 *
 * Règle : NULL = métrique indisponible (non fournie par l'API ou permission absente).
 * 0 = métrique mesurée dont la valeur est zéro. Aucune valeur par défaut n'est donc posée.
 * Les pourcentages sont stockés en points de pourcentage (45.5 = 45,5 %).
 */
final class MetricColumns
{
    /** @var list<string> */
    public const COUNTS = ['views', 'likes', 'comments', 'shares', 'saves', 'reach', 'impressions'];

    /** @var list<string> */
    public const DURATIONS = ['watch_time_seconds', 'avg_view_duration_seconds'];

    /** @var list<string> */
    public const PERCENTAGES = ['avg_view_percentage', 'impressions_ctr', 'engagement_rate'];

    /** @var list<string> */
    public const ALL = [...self::COUNTS, ...self::DURATIONS, ...self::PERCENTAGES, 'subscribers_gained'];

    public static function add(Blueprint $table): void
    {
        foreach (self::COUNTS as $column) {
            $table->unsignedBigInteger($column)->nullable();
        }

        $table->unsignedBigInteger('watch_time_seconds')->nullable();
        $table->unsignedInteger('avg_view_duration_seconds')->nullable();
        $table->decimal('avg_view_percentage', 7, 4)->nullable();
        $table->decimal('impressions_ctr', 7, 4)->nullable();
        // Calculé par CreatorOS (ce n'est pas une donnée plateforme) : la formule sera affichée dans l'UI.
        $table->decimal('engagement_rate', 7, 4)->nullable();
        // Signé : une vidéo peut entraîner plus de désabonnements que d'abonnements.
        $table->integer('subscribers_gained')->nullable();
    }

    /** @return array<string, string> */
    public static function casts(): array
    {
        return array_fill_keys([...self::COUNTS, ...self::DURATIONS, 'subscribers_gained'], 'integer')
            + array_fill_keys(self::PERCENTAGES, 'float');
    }
}
