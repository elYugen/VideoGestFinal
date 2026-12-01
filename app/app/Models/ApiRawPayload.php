<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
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
