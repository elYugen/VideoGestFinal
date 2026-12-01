<?php

namespace App\Models;

use App\Models\Concerns\AppendOnly;
use Database\Factories\AccountSnapshotFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['social_account_id', 'captured_at', 'followers_count', 'following_count', 'media_count', 'total_views', 'total_likes'])]
class AccountSnapshot extends Model
{
    /** @use HasFactory<AccountSnapshotFactory> */
    use AppendOnly, HasFactory;

    public const UPDATED_AT = null;

    /** @return BelongsTo<SocialAccount, $this> */
    public function account(): BelongsTo
    {
        return $this->belongsTo(SocialAccount::class, 'social_account_id');
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'captured_at' => 'datetime',
            'followers_count' => 'integer',
            'following_count' => 'integer',
            'media_count' => 'integer',
            'total_views' => 'integer',
            'total_likes' => 'integer',
        ];
    }
}
