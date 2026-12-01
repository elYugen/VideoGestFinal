<?php

namespace App\Models;

use App\Enums\MediaRole;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'video_id', 'role', 'disk', 'path', 'original_name', 'mime_type', 'size_bytes',
    'duration_seconds', 'width', 'height', 'checksum_sha256',
])]
class MediaFile extends Model
{
    /** @return BelongsTo<Video, $this> */
    public function video(): BelongsTo
    {
        return $this->belongsTo(Video::class);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'role' => MediaRole::class,
            'size_bytes' => 'integer',
            'duration_seconds' => 'integer',
            'width' => 'integer',
            'height' => 'integer',
        ];
    }
}
