<?php

namespace App\Models;

use App\Support\Database\MetricColumns;
use Database\Factories\StatisticFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Dernière valeur connue des métriques d'une publication (une ligne par publication).
 * NULL = métrique indisponible ; l'historique est dans StatisticSnapshot.
 */
#[Fillable([
    'publication_id', 'measured_at',
    'views', 'likes', 'comments', 'shares', 'saves', 'reach', 'impressions',
    'watch_time_seconds', 'avg_view_duration_seconds', 'avg_view_percentage',
    'impressions_ctr', 'engagement_rate', 'subscribers_gained',
])]
class Statistic extends Model
{
    /** @use HasFactory<StatisticFactory> */
    use HasFactory;

    /** @return BelongsTo<Publication, $this> */
    public function publication(): BelongsTo
    {
        return $this->belongsTo(Publication::class);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['measured_at' => 'datetime'] + MetricColumns::casts();
    }
}
