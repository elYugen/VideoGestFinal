<?php

namespace App\Models;

use Database\Factories\AccountDailyMetricFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Série journalière fournie par une API analytics. Une ligne par compte et par jour :
 * elle peut être complétée quand la plateforme consolide ses chiffres (données différées).
 */
#[Fillable([
    'social_account_id', 'date', 'views', 'watch_time_minutes', 'subscribers_gained',
    'subscribers_lost', 'reach', 'profile_views', 'followers_delta',
])]
class AccountDailyMetric extends Model
{
    /** @use HasFactory<AccountDailyMetricFactory> */
    use HasFactory;

    /** @return BelongsTo<SocialAccount, $this> */
    public function account(): BelongsTo
    {
        return $this->belongsTo(SocialAccount::class, 'social_account_id');
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'date' => 'date',
            'views' => 'integer',
            'watch_time_minutes' => 'integer',
            'subscribers_gained' => 'integer',
            'subscribers_lost' => 'integer',
            'reach' => 'integer',
            'profile_views' => 'integer',
            'followers_delta' => 'integer',
        ];
    }
}
