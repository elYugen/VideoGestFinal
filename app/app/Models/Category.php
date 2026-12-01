<?php

namespace App\Models;

use Database\Factories\CategoryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'slug', 'color'])]
class Category extends Model
{
    /** @use HasFactory<CategoryFactory> */
    use HasFactory;

    /** @return BelongsToMany<Video, $this> */
    public function videos(): BelongsToMany
    {
        return $this->belongsToMany(Video::class, 'video_categories');
    }

    /** @return HasMany<ContentIdea, $this> */
    public function contentIdeas(): HasMany
    {
        return $this->hasMany(ContentIdea::class);
    }
}
