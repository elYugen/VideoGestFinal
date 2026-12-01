<?php

namespace Tests\Feature;

use App\Enums\PlatformSlug;
use App\Models\AccountDailyMetric;
use App\Models\AccountSnapshot;
use App\Models\Publication;
use App\Models\SocialAccount;
use App\Models\Statistic;
use App\Models\StatisticSnapshot;
use App\Models\User;
use App\Services\Analytics\AnalyticsPeriod;
use App\Services\Analytics\AnalyticsReport;
use Database\Seeders\SocialPlatformSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AnalyticsTest extends TestCase
{
    use RefreshDatabase;

    private SocialAccount $youtube;

    private SocialAccount $tiktok;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(now()->setDate(2026, 12, 1)->setTime(12, 0));
        $this->seed(SocialPlatformSeeder::class);
        $this->actingAs(User::factory()->create());
        $this->youtube = SocialAccount::factory()->forPlatform(PlatformSlug::YouTube)->create();
        $this->tiktok = SocialAccount::factory()->forPlatform(PlatformSlug::TikTok)->create();
    }

    public function test_without_any_data_every_metric_is_unavailable_not_zero(): void
    {
        $report = new AnalyticsReport(AnalyticsPeriod::preset('30d'));

        $this->assertSame(['publications' => 0, 'views' => null, 'likes' => null, 'comments' => null, 'shares' => null, 'saves' => null], $report->totals());
        $this->assertSame(['current' => null, 'delta' => null], $report->followers());
        $this->assertSame([], $report->followersSeries()['datasets']);
        $this->assertNull($report->timing());

        $this->get(route('analytics.index'))->assertOk()->assertSee('Aucune donnée synchronisée');
    }

    public function test_totals_only_sum_measured_values_of_the_period(): void
    {
        $this->publication($this->youtube, '2026-11-20 18:00', ['views' => 1000, 'likes' => 100, 'shares' => null]);
        $this->publication($this->tiktok, '2026-11-25 12:00', ['views' => 5000, 'likes' => 400, 'shares' => null]);
        $this->publication($this->tiktok, '2026-09-01 12:00', ['views' => 99999, 'likes' => 9999]);
        AccountDailyMetric::factory()->for($this->youtube, 'account')->create(['date' => '2026-11-28', 'views' => 700]);
        AccountDailyMetric::factory()->for($this->tiktok, 'account')->create(['date' => '2026-11-29', 'views' => 300]);

        $totals = (new AnalyticsReport(AnalyticsPeriod::preset('30d')))->totals();

        $this->assertSame(2, $totals['publications']);
        $this->assertSame(1000, $totals['views']);
        $this->assertSame(500, $totals['likes']);
        $this->assertNull($totals['shares']);

        $tiktokOnly = (new AnalyticsReport(AnalyticsPeriod::preset('30d'), PlatformSlug::TikTok))->totals();
        $this->assertSame(1, $tiktokOnly['publications']);
        $this->assertSame(300, $tiktokOnly['views']);
    }

    public function test_followers_carry_the_last_known_value_forward(): void
    {
        AccountSnapshot::factory()->for($this->youtube, 'account')->create(['captured_at' => '2026-11-20 08:00', 'followers_count' => 1000]);
        AccountSnapshot::factory()->for($this->youtube, 'account')->create(['captured_at' => '2026-11-28 08:00', 'followers_count' => 1100]);
        AccountSnapshot::factory()->for($this->youtube, 'account')->create(['captured_at' => '2026-11-30 08:00', 'followers_count' => 1150]);

        $report = new AnalyticsReport(AnalyticsPeriod::preset('7d'));

        $this->assertSame(['current' => 1150, 'delta' => 150], $report->followers());

        $series = $report->followersSeries();
        $this->assertSame('2026-11-25', $series['labels'][0]);
        $this->assertSame([1000, 1000, 1000, 1100, 1100, 1150, 1150], $series['datasets'][0]['data']);
        $this->assertSame('YouTube', $series['datasets'][0]['label']);
    }

    public function test_ranking_timing_and_platform_comparison(): void
    {
        $first = $this->publication($this->youtube, '2026-11-23 18:30', ['views' => 1000, 'engagement_rate' => 4.5]);
        $second = $this->publication($this->tiktok, '2026-11-24 19:00', ['views' => 8000, 'engagement_rate' => 9.0]);
        $this->publication($this->tiktok, '2026-11-26 07:00', ['views' => null]);
        StatisticSnapshot::factory()->milestone($first, '24h')->create(['views' => 800]);
        StatisticSnapshot::factory()->milestone($second, '24h')->create(['views' => 6000]);

        $report = new AnalyticsReport(AnalyticsPeriod::preset('30d'));

        $this->assertSame([$second->id, $first->id], $report->topPublications('views')->modelKeys());

        $timing = $report->timing();
        $this->assertSame(2, $timing['sample']);
        $this->assertSame(['count' => 1, 'average' => 800], $timing['cells'][1][6]);
        $this->assertSame(['count' => 1, 'average' => 6000], $timing['cells'][2][6]);

        $tiktok = $report->platformComparison()->firstWhere('platform.slug', PlatformSlug::TikTok);
        $this->assertSame(2, $tiktok['publications']);
        $this->assertSame(8000, $tiktok['average_views']);
        $this->assertSame(6000, $tiktok['average_milestone_views']);

        $this->get(route('analytics.index', ['ranking' => 'engagement_rate']))->assertOk()->assertSee('9,0 %');
    }

    public function test_custom_period_and_invalid_filters(): void
    {
        $this->get(route('analytics.index', ['period' => 'custom', 'from' => '2026-11-01', 'to' => '2026-11-15']))
            ->assertOk()
            ->assertViewHas('period', fn (AnalyticsPeriod $period): bool => $period->days() === 15);

        $this->get(route('analytics.index', ['period' => 'custom', 'from' => '2026-11-15', 'to' => '2026-11-01']))
            ->assertSessionHasErrors('to');
    }

    public function test_publication_page_shows_milestones_and_history(): void
    {
        $publication = $this->publication($this->youtube, '2026-11-20 18:00', ['views' => 2500]);
        StatisticSnapshot::factory()->milestone($publication, '24h')->create(['views' => 1200]);

        $this->get(route('analytics.publication', $publication))
            ->assertOk()
            ->assertSee("2\u{202F}500", false)
            ->assertSee("1\u{202F}200", false)
            ->assertSee('À 7 j')
            ->assertViewHas('chart', fn (array $chart): bool => $chart['labels'] === [24.0] && $chart['datasets'][0]['data'] === [1200]);
    }

    public function test_dashboard_shows_real_totals(): void
    {
        $this->publication($this->youtube, '2026-11-20 18:00', ['views' => 1000, 'likes' => 123]);

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertViewHas('totals', fn (array $totals): bool => $totals['likes'] === 123)
            ->assertSee('Dernières publications');
    }

    /**
     * @param  array<string, mixed>  $statistics
     */
    private function publication(SocialAccount $account, string $publishedAt, array $statistics): Publication
    {
        $publication = Publication::factory()->for($account, 'account')->create(['published_at' => $publishedAt]);
        Statistic::factory()->for($publication)->create($statistics);

        return $publication;
    }
}
