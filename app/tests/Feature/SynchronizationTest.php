<?php

namespace Tests\Feature;

use App\Enums\AccountStatus;
use App\Enums\MediaType;
use App\Enums\PlatformSlug;
use App\Enums\SyncJobType;
use App\Enums\SyncStatus;
use App\Jobs\SyncAccountJob;
use App\Models\Publication;
use App\Models\SocialAccount;
use App\Models\Statistic;
use App\Models\StatisticSnapshot;
use App\Models\SyncLog;
use App\Models\User;
use App\Notifications\SyncAlert;
use App\Services\Social\AccountSynchronizer;
use App\Services\Social\Connectors\TikTokConnector;
use App\Services\Social\Data\AccountDailyMetricsData;
use App\Services\Social\Data\ProfileData;
use App\Services\Social\Data\PublicationData;
use App\Services\Social\Data\PublicationMetricsData;
use App\Services\Social\Data\TokenSet;
use App\Services\Social\Exceptions\TokenExpiredException;
use App\Services\Social\Exceptions\TransientApiException;
use Carbon\CarbonImmutable;
use Database\Seeders\SocialPlatformSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class SynchronizationTest extends TestCase
{
    use RefreshDatabase;

    private SocialAccount $account;

    private FakeTikTokConnector $connector;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(CarbonImmutable::parse('2026-12-01 12:00'));
        config(['services.tiktok.client_id' => 'key', 'services.tiktok.client_secret' => 'secret']);
        $this->seed(SocialPlatformSeeder::class);
        User::factory()->create();
        $this->account = SocialAccount::factory()->forPlatform(PlatformSlug::TikTok)->create([
            'access_token' => 'old-access',
            'refresh_token' => 'old-refresh',
            'token_expires_at' => now()->addHour(),
        ]);
        $this->connector = new FakeTikTokConnector;
        $this->app->instance(TikTokConnector::class, $this->connector);
    }

    public function test_profile_sync_updates_the_account_and_appends_a_snapshot(): void
    {
        $log = $this->sync(SyncJobType::Profile);

        $this->assertSame(SyncStatus::Success, $log->status);
        $this->assertSame('moi', $this->account->fresh()->username);
        $this->assertSame(15230, $this->account->snapshots()->sole()->followers_count);
        $this->assertNotNull($this->account->fresh()->last_synced_at);
    }

    public function test_expiring_token_is_refreshed_before_syncing(): void
    {
        $this->account->update(['token_expires_at' => now()->addMinutes(5)]);

        $this->sync(SyncJobType::Profile);

        $account = $this->account->fresh();
        $this->assertSame('new-access', $account->access_token);
        $this->assertSame('new-refresh', $account->refresh_token, 'Le refresh token TikTok tourne : le nouveau doit remplacer l\'ancien.');
    }

    public function test_publications_are_upserted_with_their_first_metrics(): void
    {
        $this->connector->publications = [
            new PublicationData('v1', MediaType::Video, CarbonImmutable::parse('2026-11-30 18:00'), title: 'Lisbonne', metrics: new PublicationMetricsData(['views' => 1000, 'likes' => 80, 'comments' => 10, 'shares' => 10])),
        ];

        $this->sync(SyncJobType::Publications);
        $this->sync(SyncJobType::Publications);

        $publication = Publication::query()->sole();
        $this->assertSame('Lisbonne', $publication->title);
        $this->assertSame(1000, $publication->statistic->views);
        $this->assertSame(10.0, $publication->statistic->engagement_rate, '(80 + 10 + 10) / 1000 = 10 %');
        $this->assertNull($publication->statistic->saves);
    }

    public function test_milestones_are_recorded_once_with_their_real_age(): void
    {
        $publication = Publication::factory()->for($this->account, 'account')->create(['external_id' => 'v1', 'published_at' => now()->subHours(25)]);
        $this->connector->metrics = ['v1' => new PublicationMetricsData(['views' => 5000])];

        $this->sync(SyncJobType::Metrics);

        $snapshot = StatisticSnapshot::query()->sole();
        $this->assertSame('24h', $snapshot->milestone);
        $this->assertSame(25 * 3600, $snapshot->age_seconds);

        $this->travel(20)->minutes();
        $this->sync(SyncJobType::Metrics);
        $this->assertSame(1, StatisticSnapshot::query()->count(), 'Relevé trop rapproché : la publication n\'est pas encore due.');

        $this->travel(2)->hours();
        $this->sync(SyncJobType::Metrics);
        $this->assertSame(1, StatisticSnapshot::query()->where('milestone', '24h')->count());
        $this->assertSame(2, StatisticSnapshot::query()->count());
    }

    public function test_a_missed_milestone_is_not_faked_later(): void
    {
        Publication::factory()->for($this->account, 'account')->create(['external_id' => 'v1', 'published_at' => now()->subHours(40)]);
        $this->connector->metrics = ['v1' => new PublicationMetricsData(['views' => 5000])];

        $this->sync(SyncJobType::Metrics);

        $this->assertNull(StatisticSnapshot::query()->sole()->milestone);
    }

    public function test_a_metric_missing_from_a_response_keeps_its_last_known_value(): void
    {
        $publication = Publication::factory()->for($this->account, 'account')->create(['external_id' => 'v1', 'published_at' => now()->subDays(3)]);
        Statistic::factory()->for($publication)->create(['views' => 900, 'shares' => 40, 'measured_at' => now()->subDays(2)]);
        $publication->update(['last_metrics_at' => now()->subDays(2)]);
        $this->connector->metrics = ['v1' => new PublicationMetricsData(['views' => 1200])];

        $this->sync(SyncJobType::Metrics);

        $statistic = $publication->statistic()->sole();
        $this->assertSame(1200, $statistic->views);
        $this->assertSame(40, $statistic->shares);
    }

    public function test_daily_metrics_are_upserted(): void
    {
        $this->connector->daily = [new AccountDailyMetricsData('2026-11-29', views: 300), new AccountDailyMetricsData('2026-11-30', views: 450)];

        $this->sync(SyncJobType::DailyMetrics);
        $this->connector->daily = [new AccountDailyMetricsData('2026-11-30', views: 470)];
        $this->sync(SyncJobType::DailyMetrics);

        $this->assertSame([300, 470], $this->account->dailyMetrics()->orderBy('date')->pluck('views')->all());
    }

    public function test_an_expired_token_flags_the_account_and_alerts_once(): void
    {
        Notification::fake();
        $this->connector->failure = new TokenExpiredException('TikTok : jeton invalide', 'access_token_invalid');

        $log = $this->sync(SyncJobType::Profile);
        $this->sync(SyncJobType::Profile);

        $this->assertSame(SyncStatus::Failed, $log->status);
        $this->assertSame('access_token_invalid', $log->error_code);
        $this->assertSame(AccountStatus::TokenExpired, $this->account->fresh()->status);
        Notification::assertSentTimes(SyncAlert::class, 1);
    }

    public function test_repeated_transient_failures_end_in_error_state(): void
    {
        Notification::fake();
        $this->connector->failure = new TransientApiException('TikTok : erreur interne', 'internal_error');

        $this->sync(SyncJobType::Profile);
        $this->sync(SyncJobType::Profile);
        $this->assertSame(AccountStatus::Connected, $this->account->fresh()->status);

        $this->sync(SyncJobType::Profile);
        $this->assertSame(AccountStatus::Error, $this->account->fresh()->status);

        $this->connector->failure = null;
        $this->sync(SyncJobType::Profile);
        $this->assertSame(AccountStatus::Connected, $this->account->fresh()->status);
    }

    public function test_sync_command_dispatches_jobs_for_real_connected_accounts_only(): void
    {
        Bus::fake();
        SocialAccount::factory()->forPlatform(PlatformSlug::TikTok)->create(['external_id' => SocialAccount::DEMO_PREFIX.'tiktok']);
        SocialAccount::factory()->forPlatform(PlatformSlug::TikTok)->create(['status' => AccountStatus::Disconnected]);
        SocialAccount::factory()->forPlatform(PlatformSlug::YouTube)->create();

        $this->artisan('creatoros:sync all')->assertSuccessful();

        Bus::assertDispatchedTimes(SyncAccountJob::class, 4);
        Bus::assertDispatched(SyncAccountJob::class, fn (SyncAccountJob $job): bool => $job->accountId === $this->account->id && $job->type === SyncJobType::Metrics);
    }

    public function test_token_refresh_command_only_targets_expiring_tokens(): void
    {
        Bus::fake();

        $this->artisan('creatoros:sync token_refresh')->assertSuccessful();
        Bus::assertNotDispatched(SyncAccountJob::class);

        $this->account->update(['token_expires_at' => now()->addMinutes(5)]);
        $this->artisan('creatoros:sync token_refresh')->assertSuccessful();
        Bus::assertDispatchedTimes(SyncAccountJob::class, 1);
    }

    public function test_health_check_alerts_on_stale_accounts_once_a_day(): void
    {
        $this->account->forceFill(['created_at' => now()->subDays(3)])->save();

        $this->artisan('creatoros:health')->assertSuccessful();
        $this->artisan('creatoros:health')->assertSuccessful();

        $this->assertSame(1, User::query()->sole()->notifications()->count());

        $this->sync(SyncJobType::Profile);
        $this->travel(1)->days();
        $this->artisan('creatoros:health')->assertSuccessful();
        $this->assertSame(1, User::query()->sole()->notifications()->count());
    }

    private function sync(SyncJobType $type): SyncLog
    {
        return app(AccountSynchronizer::class)->run($this->account->fresh()->load('platform'), $type);
    }
}

/**
 * Connecteur TikTok simulé : renvoie les données préparées par le test, sans appel réseau.
 */
class FakeTikTokConnector extends TikTokConnector
{
    /** @var list<PublicationData> */
    public array $publications = [];

    /** @var array<string, PublicationMetricsData> */
    public array $metrics = [];

    /** @var list<AccountDailyMetricsData> */
    public array $daily = [];

    public ?\Throwable $failure = null;

    public function refreshToken(SocialAccount $account): TokenSet
    {
        return new TokenSet('new-access', 'new-refresh', now()->addHours(2)->toImmutable(), scopes: ['user.info.basic']);
    }

    public function fetchProfile(SocialAccount $account): ProfileData
    {
        if ($this->failure) {
            throw $this->failure;
        }

        return new ProfileData('open-1', username: 'moi', displayName: 'Moi', followers: 15230);
    }

    public function fetchPublications(SocialAccount $account, ?CarbonImmutable $since = null): array
    {
        return $this->publications;
    }

    public function fetchPublicationMetrics(SocialAccount $account, array $publications): array
    {
        return array_intersect_key($this->metrics, $publications);
    }

    public function fetchAccountDailyMetrics(SocialAccount $account, CarbonImmutable $from, CarbonImmutable $to): array
    {
        return $this->daily;
    }
}
