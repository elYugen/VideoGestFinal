<?php

namespace Tests\Feature;

use App\Enums\AccountStatus;
use App\Enums\PlanningStatus;
use App\Enums\PlatformSlug;
use App\Jobs\SyncAccountJob;
use App\Models\Publication;
use App\Models\SocialAccount;
use App\Models\User;
use App\Models\VideoPlatform;
use App\Notifications\SyncAlert;
use Database\Seeders\SocialPlatformSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SocialConnectionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.tiktok.client_id' => 'client-key',
            'services.tiktok.client_secret' => 'client-secret',
            'services.tiktok.redirect' => null,
        ]);
        $this->seed(SocialPlatformSeeder::class);
        $this->actingAs(User::factory()->create());
        Http::preventStrayRequests();
    }

    public function test_connect_redirects_to_the_platform_with_a_session_state(): void
    {
        $response = $this->get(route('accounts.connect', PlatformSlug::TikTok));

        $state = session('oauth_state.tiktok');
        $this->assertNotEmpty($state);
        $response->assertRedirectContains('https://www.tiktok.com/v2/auth/authorize/');
        $response->assertRedirectContains('state='.$state);
        $response->assertRedirectContains(urlencode(route('accounts.callback', 'tiktok')));
    }

    public function test_connect_is_refused_when_credentials_are_missing_or_demo_data_exists(): void
    {
        $this->get(route('accounts.connect', PlatformSlug::YouTube))
            ->assertRedirect(route('accounts.index'))
            ->assertSessionHas('error');

        SocialAccount::factory()->forPlatform(PlatformSlug::TikTok)->create(['external_id' => SocialAccount::DEMO_PREFIX.'tiktok']);
        $this->get(route('accounts.connect', PlatformSlug::TikTok))->assertSessionHas('error');
    }

    public function test_callback_with_a_forged_state_is_rejected(): void
    {
        $this->withSession(['oauth_state.tiktok' => 'expected'])
            ->get(route('accounts.callback', ['platform' => 'tiktok', 'state' => 'forged', 'code' => 'abc']))
            ->assertRedirect(route('accounts.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseCount('social_accounts', 0);
        Http::assertNothingSent();
    }

    public function test_successful_callback_creates_the_account_and_starts_the_first_sync(): void
    {
        Bus::fake();
        Http::fake([
            'open.tiktokapis.com/v2/oauth/token/' => Http::response([
                'access_token' => 'act.1', 'expires_in' => 7200, 'refresh_token' => 'rft.1', 'refresh_expires_in' => 15552000,
                'open_id' => 'open-1', 'scope' => 'user.info.basic,user.info.profile,user.info.stats,video.list', 'token_type' => 'Bearer',
            ]),
            'open.tiktokapis.com/v2/user/info/*' => Http::response([
                'data' => ['user' => ['open_id' => 'open-1', 'username' => 'moi', 'display_name' => 'Moi', 'follower_count' => 15230]],
                'error' => ['code' => 'ok'],
            ]),
        ]);

        $this->withSession(['oauth_state.tiktok' => 'state-ok'])
            ->get(route('accounts.callback', ['platform' => 'tiktok', 'state' => 'state-ok', 'code' => 'abc']))
            ->assertRedirect(route('accounts.index'))
            ->assertSessionHas('status');

        $account = SocialAccount::query()->sole();
        $this->assertSame('open-1', $account->external_id);
        $this->assertSame(AccountStatus::Connected, $account->status);
        $this->assertSame('act.1', $account->access_token);
        $this->assertSame(15230, $account->snapshots()->sole()->followers_count);
        Bus::assertDispatchedAfterResponse(SyncAccountJob::class, 3);
    }

    public function test_refused_scopes_flag_the_account(): void
    {
        Bus::fake();
        Http::fake([
            'open.tiktokapis.com/v2/oauth/token/' => Http::response([
                'access_token' => 'act.1', 'expires_in' => 7200, 'refresh_token' => 'rft.1', 'open_id' => 'open-1', 'scope' => 'user.info.basic,video.list',
            ]),
            'open.tiktokapis.com/v2/user/info/*' => Http::response(['data' => ['user' => ['open_id' => 'open-1']], 'error' => ['code' => 'ok']]),
        ]);

        $this->withSession(['oauth_state.tiktok' => 's'])
            ->get(route('accounts.callback', ['platform' => 'tiktok', 'state' => 's', 'code' => 'abc']))
            ->assertSessionHas('error');

        $this->assertSame(AccountStatus::PermissionMissing, SocialAccount::query()->sole()->status);
    }

    public function test_manual_sync_and_disconnect_with_revocation(): void
    {
        Bus::fake();
        Http::fake(['open.tiktokapis.com/v2/oauth/revoke/' => Http::response([])]);
        $account = SocialAccount::factory()->forPlatform(PlatformSlug::TikTok)->create(['access_token' => 'act.1']);

        $this->post(route('accounts.sync', $account))->assertSessionHas('status');
        Bus::assertDispatchedAfterResponse(SyncAccountJob::class, 4);

        $this->post(route('accounts.disconnect', $account));
        Http::assertSent(fn ($request): bool => str_contains($request->url(), '/oauth/revoke/') && $request['token'] === 'act.1');
        $this->assertNull($account->fresh()->access_token);
        $this->assertSame(AccountStatus::Disconnected, $account->fresh()->status);
    }

    public function test_a_publication_can_be_linked_to_its_planned_video(): void
    {
        $account = SocialAccount::factory()->forPlatform(PlatformSlug::TikTok)->create();
        $publication = Publication::factory()->for($account, 'account')->create(['published_at' => '2026-11-30 18:04:00']);
        $variant = VideoPlatform::factory()->create(['social_platform_id' => $account->social_platform_id, 'status' => PlanningStatus::Scheduled]);
        $otherPlatform = VideoPlatform::factory()->create();

        $this->get(route('analytics.publication', $publication))->assertOk()->assertSee($variant->video->title);

        $this->post(route('analytics.publication.link', $publication), ['video_platform_id' => $otherPlatform->id])->assertSessionHasErrors('video_platform_id');

        $this->post(route('analytics.publication.link', $publication), ['video_platform_id' => $variant->id])->assertSessionHasNoErrors();
        $variant->refresh();
        $this->assertSame($variant->id, $publication->fresh()->video_platform_id);
        $this->assertSame(PlanningStatus::Published, $variant->status);
        $this->assertSame('2026-11-30 18:04', $variant->published_at->format('Y-m-d H:i'));
    }

    public function test_backup_failure_raises_an_alert(): void
    {
        Notification::fake();
        Storage::fake('local');

        $this->artisan('creatoros:backup')->assertFailed();

        Notification::assertSentTo(User::query()->first(), SyncAlert::class, fn (SyncAlert $alert): bool => $alert->kind === 'backup');
    }

    public function test_backup_is_compressed_and_rotated(): void
    {
        Storage::fake('backups');
        config(['creatoros.backups.keep' => 2]);
        $originalConnection = config('database.default');
        $database = tempnam(sys_get_temp_dir(), 'creatoros');
        file_put_contents($database, 'SQLite format 3');
        config(['database.connections.backup_test' => ['driver' => 'sqlite', 'database' => $database], 'database.default' => 'backup_test']);

        foreach (['2026-11-28', '2026-11-29', '2026-11-30'] as $day) {
            $this->travelTo(now()->setDateFrom($day));
            $this->artisan('creatoros:backup')->assertSuccessful();
        }

        $files = Storage::disk('backups')->files();
        $this->assertSame(['creatoros-2026-11-29', 'creatoros-2026-11-30'], array_map(fn (string $file): string => substr($file, 0, 20), $files));
        $this->assertSame('SQLite format 3', gzdecode(Storage::disk('backups')->get($files[1])));

        config(['database.default' => $originalConnection]);
        @unlink($database);
    }

    public function test_dashboard_shows_unread_alerts_until_read(): void
    {
        $user = User::query()->first();
        $user->notify(new SyncAlert('TikTok : jeton expiré', 'Reconnecte le compte.'));

        $this->get(route('dashboard'))->assertSee('TikTok : jeton expiré');

        $this->post(route('alerts.read'))->assertRedirect(route('dashboard'));
        $this->get(route('dashboard'))->assertDontSee('TikTok : jeton expiré');
    }
}
