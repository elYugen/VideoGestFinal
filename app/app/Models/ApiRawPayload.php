<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Réponse brute d'une API, conservée à des fins de diagnostic, séparée des données normalisées.
 * Purgée automatiquement après la durée de rétention configurée.
 */
#[Fillable(['sync_log_id', 'endpoint', 'http_status', 'payload', 'fetched_at'])]
#[WithoutTimestamps]
class ApiRawPayload extends Model
{
    use MassPrunable;

    /**
     * Réponses brutes conservées pour le diagnostic, purgées après le délai configuré (model:prune).
     *
     * @return Builder<ApiRawPayload>
     */
    public function prunable(): Builder
    {
        return static::query()->where('fetched_at', '<', now()->subDays(config('creatoros.sync.raw_payload_retention_days')));
    }

    /** @return BelongsTo<SyncLog, $this> */
    public function syncLog(): BelongsTo
    {
        return $this->belongsTo(SyncLog::class);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'http_status' => 'integer',
            'payload' => 'array',
            'fetched_at' => 'datetime',
        ];
    }
}
