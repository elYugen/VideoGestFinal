<?php

namespace App\Models;

use App\Enums\PlanningStatus;
use Database\Factories\VideoPlatformFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Ce que je prévois de publier sur une plateforme (texte, hashtags, statut, date).
 * `scheduled_at` est une simple date de rappel : CreatorOS ne publie jamais rien.
 */
#[Fillable([
    'video_id', 'social_platform_id', 'social_account_id', 'title', 'description',
    'status', 'scheduled_at', 'published_at', 'notes',
])]
class VideoPlatform extends Model
{
    /** @use HasFactory<VideoPlatformFactory> */
    use HasFactory;

    /** @return BelongsTo<Video, $this> */
    public function video(): BelongsTo
    {
        return $this->belongsTo(Video::class);
    }

    /** @return BelongsTo<SocialPlatform, $this> */
    public function platform(): BelongsTo
    {
        return $this->belongsTo(SocialPlatform::class, 'social_platform_id');
    }

    /** @return BelongsTo<SocialAccount, $this> */
    public function account(): BelongsTo
    {
        return $this->belongsTo(SocialAccount::class, 'social_account_id');
    }

    /**
     * Publication réelle rattachée, une fois détectée par la synchronisation.
     *
     * @return HasOne<Publication, $this>
     */
    public function publication(): HasOne
    {
        return $this->hasOne(Publication::class);
    }

    /** @return BelongsToMany<Hashtag, $this> */
    public function hashtags(): BelongsToMany
    {
        return $this->belongsToMany(Hashtag::class, 'video_platform_hashtag')->withPivot('position')->orderByPivot('position');
    }

    /** Titre propre à la plateforme, sinon celui de la vidéo. */
    public function effectiveTitle(): string
    {
        return $this->title ?? $this->video->title;
    }

    /** Description propre à la plateforme, sinon celle de la vidéo. */
    public function effectiveDescription(): ?string
    {
        return $this->description ?? $this->video->description;
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'status' => PlanningStatus::class,
            'scheduled_at' => 'datetime',
            'published_at' => 'datetime',
        ];
    }
}
