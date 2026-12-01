<?php

namespace App\Models;

use App\Enums\MediaType;
use Database\Factories\PublicationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Publication réellement présente sur une plateforme, alimentée uniquement par la synchronisation.
 */
#[Fillable([
    'social_account_id', 'video_platform_id', 'external_id', 'media_type', 'title', 'caption',
    'permalink', 'thumbnail_url', 'duration_seconds', 'published_at', 'removed_at', 'last_metrics_at',
])]
class Publication extends Model
{
    /** @use HasFactory<PublicationFactory> */
    use HasFactory;

    /** @return BelongsTo<SocialAccount, $this> */
    public function account(): BelongsTo
    {
        return $this->belongsTo(SocialAccount::class, 'social_account_id');
    }

    /** @return BelongsTo<VideoPlatform, $this> */
    public function videoPlatform(): BelongsTo
    {
        return $this->belongsTo(VideoPlatform::class);
    }

    /**
     * Dernières statistiques connues.
     *
     * @return HasOne<Statistic, $this>
     */
    public function statistic(): HasOne
    {
        return $this->hasOne(Statistic::class);
    }

    /**
     * Historique complet des relevés.
     *
     * @return HasMany<StatisticSnapshot, $this>
     */
    public function snapshots(): HasMany
    {
        return $this->hasMany(StatisticSnapshot::class)->orderBy('captured_at');
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'media_type' => MediaType::class,
            'duration_seconds' => 'integer',
            'published_at' => 'datetime',
            'removed_at' => 'datetime',
            'last_metrics_at' => 'datetime',
        ];
    }
}
