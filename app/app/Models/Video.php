<?php

namespace App\Models;

use App\Enums\MediaRole;
use App\Enums\ProductionStatus;
use Database\Factories\VideoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'folder_id', 'content_idea_id', 'title', 'description', 'script', 'notes',
    'duration_seconds', 'production_status', 'recorded_at', 'archived_at',
])]
class Video extends Model
{
    /** @use HasFactory<VideoFactory> */
    use HasFactory, SoftDeletes;

    /** @return BelongsTo<Folder, $this> */
    public function folder(): BelongsTo
    {
        return $this->belongsTo(Folder::class);
    }

    /** @return BelongsTo<ContentIdea, $this> */
    public function contentIdea(): BelongsTo
    {
        return $this->belongsTo(ContentIdea::class);
    }

    /** @return HasMany<MediaFile, $this> */
    public function mediaFiles(): HasMany
    {
        return $this->hasMany(MediaFile::class);
    }

    /** @return HasOne<MediaFile, $this> */
    public function sourceFile(): HasOne
    {
        return $this->hasOne(MediaFile::class)->ofMany(['id' => 'max'], fn ($query) => $query->where('role', MediaRole::Source));
    }

    /** @return HasOne<MediaFile, $this> */
    public function thumbnail(): HasOne
    {
        return $this->hasOne(MediaFile::class)->ofMany(['id' => 'max'], fn ($query) => $query->where('role', MediaRole::Thumbnail));
    }

    /**
     * Déclinaisons par plateforme (description, hashtags, statut, date planifiée).
     *
     * @return HasMany<VideoPlatform, $this>
     */
    public function platforms(): HasMany
    {
        return $this->hasMany(VideoPlatform::class);
    }

    /** @return BelongsToMany<Category, $this> */
    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class, 'video_categories');
    }

    /** @return BelongsToMany<Tag, $this> */
    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class, 'video_tag');
    }

    /** @return BelongsToMany<Hashtag, $this> */
    public function hashtags(): BelongsToMany
    {
        return $this->belongsToMany(Hashtag::class, 'video_hashtag')->withPivot('position')->orderByPivot('position');
    }

    public function isArchived(): bool
    {
        return $this->archived_at !== null;
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'production_status' => ProductionStatus::class,
            'duration_seconds' => 'integer',
            'recorded_at' => 'date',
            'archived_at' => 'datetime',
        ];
    }
}
