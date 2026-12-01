<?php

namespace App\Models;

use App\Enums\SyncJobType;
use App\Enums\SyncStatus;
use App\Enums\SyncTrigger;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'social_account_id', 'job_type', 'trigger', 'status', 'started_at', 'finished_at',
    'items_processed', 'api_calls', 'quota_units', 'error_code', 'error_message', 'context',
])]
class SyncLog extends Model
{
    /** @return BelongsTo<SocialAccount, $this> */
    public function account(): BelongsTo
    {
        return $this->belongsTo(SocialAccount::class, 'social_account_id');
    }

    /** @return HasMany<ApiRawPayload, $this> */
    public function rawPayloads(): HasMany
    {
        return $this->hasMany(ApiRawPayload::class);
    }

    /** @return HasMany<StatisticSnapshot, $this> */
    public function snapshots(): HasMany
    {
        return $this->hasMany(StatisticSnapshot::class);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'job_type' => SyncJobType::class,
            'trigger' => SyncTrigger::class,
            'status' => SyncStatus::class,
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
            'items_processed' => 'integer',
            'api_calls' => 'integer',
            'quota_units' => 'integer',
            'context' => 'array',
        ];
    }
}
