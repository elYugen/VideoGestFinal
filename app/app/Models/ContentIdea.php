<?php

namespace App\Models;

use App\Enums\IdeaStatus;
use Database\Factories\ContentIdeaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'category_id', 'title', 'hook', 'title_options', 'description', 'script', 'notes',
    'priority', 'status', 'target_platforms', 'archived_at',
])]
class ContentIdea extends Model
{
    /** @use HasFactory<ContentIdeaFactory> */
    use HasFactory;

    /** @return BelongsTo<Category, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * Vidéo issue de cette idée, une fois transformée.
     *
     * @return HasOne<Video, $this>
     */
    public function video(): HasOne
    {
        return $this->hasOne(Video::class);
    }

    /** @return BelongsToMany<Hashtag, $this> */
    public function hashtags(): BelongsToMany
    {
        return $this->belongsToMany(Hashtag::class, 'content_idea_hashtag')->withPivot('position')->orderByPivot('position');
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'status' => IdeaStatus::class,
            'title_options' => 'array',
            'target_platforms' => 'array',
            'priority' => 'integer',
            'archived_at' => 'datetime',
        ];
    }
}
