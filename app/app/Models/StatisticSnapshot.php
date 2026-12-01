<?php

namespace App\Models;

use App\Models\Concerns\AppendOnly;
use App\Support\Database\MetricColumns;
use Database\Factories\StatisticSnapshotFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Relevé historique immuable des métriques d'une publication.
 * `milestone` vaut « 1h », « 24h », « 7d »… pour un jalon d'âge, ou NULL pour un relevé périodique.
 */
#[Fillable([
    'publication_id', 'sync_log_id', 'captured_at', 'age_seconds', 'milestone',
    'views', 'likes', 'comments', 'shares', 'saves', 'reach', 'impressions',
    'watch_time_seconds', 'avg_view_duration_seconds', 'avg_view_percentage',
    'impressions_ctr', 'engagement_rate', 'subscribers_gained',
])]
class StatisticSnapshot extends Model
{
    /** @use HasFactory<StatisticSnapshotFactory> */
    use AppendOnly, HasFactory;

    public const UPDATED_AT = null;

    /** @return BelongsTo<Publication, $this> */
    public function publication(): BelongsTo
    {
        return $this->belongsTo(Publication::class);
    }

    /** @return BelongsTo<SyncLog, $this> */
    public function syncLog(): BelongsTo
    {
        return $this->belongsTo(SyncLog::class);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['captured_at' => 'datetime', 'age_seconds' => 'integer'] + MetricColumns::casts();
    }
}
