<?php

namespace App\Services\Social;

use App\Enums\AccountStatus;
use App\Enums\SyncJobType;
use App\Enums\SyncStatus;
use App\Enums\SyncTrigger;
use App\Models\AccountDailyMetric;
use App\Models\AccountSnapshot;
use App\Models\Publication;
use App\Models\SocialAccount;
use App\Models\SyncLog;
use App\Models\User;
use App\Notifications\SyncAlert;
use App\Services\Social\Contracts\SocialConnector;
use App\Services\Social\Data\ProfileData;
use App\Services\Social\Data\TokenSet;
use App\Services\Social\Exceptions\ConnectorException;
use App\Services\Social\Exceptions\PermissionMissingException;
use App\Services\Social\Exceptions\TokenExpiredException;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Notification;

/**
 * Orchestre une synchronisation : renouvelle le jeton si besoin, appelle le connecteur,
 * enregistre les données, journalise (sync_logs) et met à jour l'état du compte.
 * Les erreurs définitives (jeton, permission) changent le statut du compte et déclenchent une alerte.
 */
class AccountSynchronizer
{
    public function __construct(
        private readonly ConnectorRegistry $connectors,
        private readonly PublicationMetricsRecorder $recorder,
    ) {}

    public function run(SocialAccount $account, SyncJobType $type, SyncTrigger $trigger = SyncTrigger::Scheduled): SyncLog
    {
        $log = SyncLog::query()->create([
            'social_account_id' => $account->id,
            'job_type' => $type,
            'trigger' => $trigger,
            'status' => SyncStatus::Running,
            'started_at' => now(),
        ]);

        $connector = $this->connectors->for($account->platform->slug)->withLog($log);

        try {
            $refreshed = $connector->tokenNeedsRefresh($account);

            if ($refreshed) {
                $this->applyTokens($account, $connector->refreshToken($account));
            }

            $items = match ($type) {
                SyncJobType::TokenRefresh => (int) $refreshed,
                SyncJobType::Profile => $this->syncProfile($account, $connector),
                SyncJobType::Publications => $this->syncPublications($account, $connector, $log),
                SyncJobType::Metrics => $this->syncMetrics($account, $connector, $log),
                SyncJobType::DailyMetrics => $this->syncDailyMetrics($account, $connector),
            };

            $warnings = $connector->warnings();

            $log->update([
                'status' => $warnings === [] ? SyncStatus::Success : SyncStatus::Partial,
                'finished_at' => now(),
                'items_processed' => $items,
                'api_calls' => $connector->apiCalls(),
                'context' => $warnings === [] ? null : ['warnings' => array_slice($warnings, 0, 50)],
            ]);

            $account->forceFill([
                'last_synced_at' => now(),
                'status' => $account->status === AccountStatus::Error || $account->status === AccountStatus::TokenExpired
                    ? AccountStatus::Connected
                    : $account->status,
            ])->save();
        } catch (ConnectorException $exception) {
            $log->update([
                'status' => SyncStatus::Failed,
                'finished_at' => now(),
                'api_calls' => $connector->apiCalls(),
                'error_code' => $exception->errorCode,
                'error_message' => $exception->getMessage(),
            ]);

            $this->handleFailure($account, $exception);
        }

        return $log;
    }

    public function applyTokens(SocialAccount $account, TokenSet $tokens): void
    {
        $account->forceFill(array_filter([
            'access_token' => $tokens->accessToken,
            'refresh_token' => $tokens->refreshToken,
            'token_expires_at' => $tokens->expiresAt,
            'refresh_token_expires_at' => $tokens->refreshExpiresAt,
            'granted_scopes' => $tokens->scopes === [] ? null : $tokens->scopes,
        ], fn ($value): bool => $value !== null));

        if ($account->exists) {
            $account->save();
        }
    }

    /** Met à jour le compte et ajoute un relevé du profil (abonnés…). */
    public function applyProfile(SocialAccount $account, ProfileData $profile): void
    {
        $account->forceFill([
            'username' => $profile->username ?? $account->username,
            'display_name' => $profile->displayName ?? $account->display_name,
            'avatar_url' => $profile->avatarUrl ?? $account->avatar_url,
            'profile_url' => $profile->profileUrl ?? $account->profile_url,
            'capabilities' => array_filter([...($account->capabilities ?? []), ...$profile->extra], fn ($value): bool => $value !== null),
        ])->save();

        AccountSnapshot::query()->create([
            'social_account_id' => $account->id,
            'captured_at' => now(),
            'followers_count' => $profile->followers,
            'following_count' => $profile->following,
            'media_count' => $profile->mediaCount,
            'total_views' => $profile->totalViews,
            'total_likes' => $profile->totalLikes,
        ]);
    }

    private function syncProfile(SocialAccount $account, SocialConnector $connector): int
    {
        $this->applyProfile($account, $connector->fetchProfile($account));

        return 1;
    }

    /**
     * Découverte des publications : complète la première fois, puis les 3 derniers jours seulement.
     */
    private function syncPublications(SocialAccount $account, SocialConnector $connector, SyncLog $log): int
    {
        $latest = $account->publications()->max('published_at');
        $since = $latest !== null ? CarbonImmutable::parse($latest)->subDays(3) : null;

        $publications = $connector->fetchPublications($account, $since);

        foreach ($publications as $data) {
            $publication = Publication::query()->updateOrCreate(
                ['social_account_id' => $account->id, 'external_id' => $data->externalId],
                [
                    'media_type' => $data->mediaType,
                    'title' => $data->title,
                    'caption' => $data->caption,
                    'permalink' => $data->permalink,
                    'thumbnail_url' => $data->thumbnailUrl,
                    'duration_seconds' => $data->durationSeconds,
                    'published_at' => $data->publishedAt,
                    'removed_at' => null,
                ],
            );
            $publication->setRelation('account', $account);

            if ($data->metrics !== null && ! $data->metrics->isEmpty() && $this->recorder->isDue($publication)) {
                $this->recorder->record($publication, $data->metrics, $log);
            }
        }

        return count($publications);
    }

    /** Relève les métriques des publications dont c'est le tour (fréquence selon l'âge, jalons). */
    private function syncMetrics(SocialAccount $account, SocialConnector $connector, SyncLog $log): int
    {
        $due = $account->publications()
            ->with('statistic')
            ->whereNull('removed_at')
            ->get()
            ->each(fn (Publication $publication) => $publication->setRelation('account', $account))
            ->filter(fn (Publication $publication): bool => $this->recorder->isDue($publication))
            ->keyBy('external_id');

        if ($due->isEmpty()) {
            return 0;
        }

        $metrics = $connector->fetchPublicationMetrics($account, $due->map(fn (Publication $publication) => $publication->media_type)->all());

        foreach ($metrics as $externalId => $values) {
            if ($due->has($externalId) && ! $values->isEmpty()) {
                $this->recorder->record($due[$externalId], $values, $log);
            }
        }

        return count($metrics);
    }

    /** Séries journalières, rechargées sur quelques jours car les plateformes les publient en différé. */
    private function syncDailyMetrics(SocialAccount $account, SocialConnector $connector): int
    {
        $rows = $connector->fetchAccountDailyMetrics(
            $account,
            CarbonImmutable::today()->subDays(config('creatoros.sync.daily_metrics_lookback_days')),
            CarbonImmutable::today(),
        );

        foreach ($rows as $row) {
            // whereDate : la colonne peut contenir une heure selon le moteur (SQLite), la clé reste le jour.
            $metric = AccountDailyMetric::query()->where('social_account_id', $account->id)->whereDate('date', $row->date)->first()
                ?? new AccountDailyMetric(['social_account_id' => $account->id, 'date' => $row->date]);

            $metric->fill(array_filter([
                'views' => $row->views,
                'watch_time_minutes' => $row->watchTimeMinutes,
                'subscribers_gained' => $row->subscribersGained,
                'subscribers_lost' => $row->subscribersLost,
                'reach' => $row->reach,
            ], fn ($value): bool => $value !== null))->save();
        }

        return count($rows);
    }

    private function handleFailure(SocialAccount $account, ConnectorException $exception): void
    {
        $status = match (true) {
            $exception instanceof TokenExpiredException => AccountStatus::TokenExpired,
            $exception instanceof PermissionMissingException => AccountStatus::PermissionMissing,
            $this->recentFailures($account) >= config('creatoros.sync.failures_before_error') => AccountStatus::Error,
            default => $account->status,
        };

        if ($status !== $account->status) {
            $account->forceFill(['status' => $status])->save();

            Notification::send(User::query()->get(), new SyncAlert(
                title: "{$account->platform->name} : {$status->label()}",
                message: $exception->getMessage(),
                accountId: $account->id,
            ));
        }
    }

    private function recentFailures(SocialAccount $account): int
    {
        return $account->syncLogs()
            ->latest('started_at')
            ->latest('id')
            ->limit(config('creatoros.sync.failures_before_error'))
            ->pluck('status')
            ->takeWhile(fn (SyncStatus $status): bool => $status === SyncStatus::Failed)
            ->count();
    }
}
