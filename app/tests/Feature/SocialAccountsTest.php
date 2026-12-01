<?php

namespace Tests\Feature;

use App\Enums\AccountStatus;
use App\Enums\PlatformSlug;
use App\Enums\SyncJobType;
use App\Enums\SyncStatus;
use App\Enums\SyncTrigger;
use App\Models\Publication;
use App\Models\SocialAccount;
use App\Models\SyncLog;
use App\Models\User;
use Database\Seeders\SocialPlatformSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class SocialAccountsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(SocialPlatformSeeder::class);
        $this->actingAs(User::factory()->create());
    }

    public function test_accounts_page_lists_every_platform_with_missing_credentials(): void
    {
        config(['services.youtube.client_id' => null, 'services.youtube.client_secret' => null]);

        $this->get(route('accounts.index'))
            ->assertOk()
            ->assertSeeInOrder(['YouTube', 'TikTok', 'Instagram'])
            ->assertSee('YOUTUBE_CLIENT_ID')
            ->assertSee('Compte Instagram Créateur ou Professionnel obligatoire', false)
            ->assertSee('Aucune synchronisation');
    }

    public function test_configured_credentials_are_acknowledged_without_being_displayed(): void
    {
        config(['services.tiktok.client_id' => 'cle-publique', 'services.tiktok.client_secret' => 'secret-tres-prive']);

        $this->get(route('accounts.index'))
            ->assertOk()
            ->assertSee('Identifiants OAuth renseignés')
            ->assertDontSee('secret-tres-prive');
    }

    public function test_connected_account_is_displayed_without_leaking_tokens(): void
    {
        SocialAccount::factory()->forPlatform(PlatformSlug::TikTok)->create([
            'display_name' => 'Léo Crée',
            'username' => 'leocree',
            'access_token' => 'jeton-secret',
        ]);

        $this->get(route('accounts.index'))
            ->assertOk()
            ->assertSee('Léo Crée')
            ->assertSee('@leocree')
            ->assertSee('Connecté')
            ->assertDontSee('jeton-secret');
    }

    public function test_disconnecting_removes_tokens_but_keeps_history(): void
    {
        $account = SocialAccount::factory()->create();
        $publication = Publication::factory()->for($account, 'account')->create();

        $this->post(route('accounts.disconnect', $account))
            ->assertRedirect(route('accounts.index'))
            ->assertSessionHas('status');

        $account->refresh();
        $this->assertSame(AccountStatus::Disconnected, $account->status);
        $this->assertNull($account->access_token);
        $this->assertNull($account->refresh_token);
        $this->assertModelExists($publication);
    }

    public function test_dashboard_alerts_on_accounts_needing_attention(): void
    {
        SocialAccount::factory()->tokenExpired()->create(['display_name' => 'Chaîne expirée']);

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Chaîne expirée')
            ->assertSee('Connexion expirée');
    }

    public function test_sync_history_can_be_filtered_by_status(): void
    {
        $account = SocialAccount::factory()->create();
        $this->createLog($account, SyncStatus::Success, null);
        $this->createLog($account, SyncStatus::Failed, 'Quota YouTube dépassé');

        $this->get(route('accounts.sync-logs', ['status' => 'failed']))
            ->assertOk()
            ->assertSee('Quota YouTube dépassé')
            ->assertViewHas('logs', fn ($logs): bool => $logs->count() === 1 && $logs->first()->status === SyncStatus::Failed);
    }

    public function test_sync_history_rejects_invalid_filters(): void
    {
        $this->from(route('accounts.sync-logs'))
            ->get(route('accounts.sync-logs', ['status' => 'inconnu', 'account' => 999]))
            ->assertSessionHasErrors(['status', 'account']);
    }

    public function test_accounts_pages_require_authentication(): void
    {
        Auth::logout();

        $this->get(route('accounts.index'))->assertRedirect(route('login'));
        $this->get(route('accounts.sync-logs'))->assertRedirect(route('login'));
    }

    private function createLog(SocialAccount $account, SyncStatus $status, ?string $error): SyncLog
    {
        return SyncLog::query()->create([
            'social_account_id' => $account->id,
            'job_type' => SyncJobType::Metrics,
            'trigger' => SyncTrigger::Scheduled,
            'status' => $status,
            'started_at' => now()->subMinutes(5),
            'finished_at' => now()->subMinutes(4),
            'items_processed' => 12,
            'error_message' => $error,
        ]);
    }
}
