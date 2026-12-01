<?php

namespace App\Models;

use App\Enums\AccountStatus;
use Database\Factories\SocialAccountFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'social_platform_id', 'external_id', 'username', 'display_name', 'avatar_url', 'profile_url',
    'status', 'access_token', 'refresh_token', 'token_expires_at', 'refresh_token_expires_at',
    'granted_scopes', 'capabilities', 'last_synced_at',
])]
#[Hidden(['access_token', 'refresh_token'])]
class SocialAccount extends Model
{
    /** Préfixe d'identifiant réservé aux comptes de démonstration. */
    public const DEMO_PREFIX = 'demo-';

    /** @use HasFactory<SocialAccountFactory> */
    use HasFactory;

    /** @return BelongsTo<SocialPlatform, $this> */
    public function platform(): BelongsTo
    {
        return $this->belongsTo(SocialPlatform::class, 'social_platform_id');
    }

    /** @return HasMany<Publication, $this> */
    public function publications(): HasMany
    {
        return $this->hasMany(Publication::class);
    }

    /** @return HasMany<AccountSnapshot, $this> */
    public function snapshots(): HasMany
    {
        return $this->hasMany(AccountSnapshot::class);
    }

    /** @return HasMany<AccountDailyMetric, $this> */
    public function dailyMetrics(): HasMany
    {
        return $this->hasMany(AccountDailyMetric::class);
    }

    /** @return HasMany<SyncLog, $this> */
    public function syncLogs(): HasMany
    {
        return $this->hasMany(SyncLog::class);
    }

    /** @return HasMany<VideoPlatform, $this> */
    public function videoPlatforms(): HasMany
    {
        return $this->hasMany(VideoPlatform::class);
    }

    public function isTokenExpired(): bool
    {
        return $this->token_expires_at !== null && $this->token_expires_at->isPast();
    }

    /** @return array<string, string> */
    /**
     * Comptes de démonstration (commande creatoros:demo), jamais mélangés aux comptes réels.
     *
     * @param  Builder<SocialAccount>  $query
     */
    #[Scope]
    protected function demo(Builder $query): void
    {
        $query->where('external_id', 'like', self::DEMO_PREFIX.'%');
    }

    public function isDemo(): bool
    {
        return str_starts_with($this->external_id, self::DEMO_PREFIX);
    }

    protected function casts(): array
    {
        return [
            'status' => AccountStatus::class,
            'access_token' => 'encrypted',
            'refresh_token' => 'encrypted',
            'token_expires_at' => 'datetime',
            'refresh_token_expires_at' => 'datetime',
            'granted_scopes' => 'array',
            'capabilities' => 'array',
            'last_synced_at' => 'datetime',
        ];
    }
}
