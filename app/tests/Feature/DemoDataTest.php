<?php

namespace Tests\Feature;

use App\Enums\PlatformSlug;
use App\Models\AccountSnapshot;
use App\Models\Publication;
use App\Models\SocialAccount;
use App\Models\StatisticSnapshot;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemoDataTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_data_is_installed_flagged_and_removable(): void
    {
        $this->artisan('creatoros:demo')->assertSuccessful();

        $this->assertSame(3, SocialAccount::query()->demo()->count());
        $this->assertTrue(Publication::query()->exists());
        $this->assertTrue(StatisticSnapshot::query()->where('milestone', '24h')->exists());

        $this->actingAs(User::factory()->create())
            ->get(route('analytics.index'))
            ->assertOk()
            ->assertSee('Données de démonstration');

        $this->get(route('dashboard'))->assertOk()->assertSee('Démo · ');
        $this->get(route('analytics.publication', Publication::query()->first()))->assertOk();

        $this->artisan('creatoros:demo --remove')->assertSuccessful();

        $this->assertSame(0, SocialAccount::query()->count());
        $this->assertSame(0, Publication::query()->count());
        $this->assertSame(0, AccountSnapshot::query()->count());

        $this->get(route('analytics.index'))->assertDontSee('Données de démonstration');
    }

    public function test_demo_data_is_never_mixed_with_real_accounts(): void
    {
        SocialAccount::factory()->forPlatform(PlatformSlug::YouTube)->create();

        $this->artisan('creatoros:demo')->assertFailed();

        $this->assertSame(0, SocialAccount::query()->demo()->count());
    }
}
