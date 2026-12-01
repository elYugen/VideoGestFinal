<?php

namespace Tests\Feature;

use App\Enums\PlanningStatus;
use App\Enums\PlatformSlug;
use App\Models\Hashtag;
use App\Models\Publication;
use App\Models\SocialAccount;
use App\Models\SocialPlatform;
use App\Models\Statistic;
use App\Models\StatisticSnapshot;
use App\Models\Video;
use App\Models\VideoPlatform;
use Database\Seeders\SocialPlatformSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use LogicException;
use Tests\TestCase;

class DatabaseSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_platform_seeder_is_idempotent(): void
    {
        $this->seed(SocialPlatformSeeder::class);
        $this->seed(SocialPlatformSeeder::class);

        $this->assertSame(3, SocialPlatform::query()->count());
        $this->assertSame(PlatformSlug::TikTok, SocialPlatform::query()->where('slug', 'tiktok')->sole()->slug);
    }

    public function test_oauth_tokens_are_encrypted_at_rest(): void
    {
        $account = SocialAccount::factory()->create(['access_token' => 'secret-access', 'refresh_token' => 'secret-refresh']);

        $raw = DB::table('social_accounts')->where('id', $account->id)->first();

        $this->assertNotSame('secret-access', $raw->access_token);
        $this->assertNotSame('secret-refresh', $raw->refresh_token);
        $this->assertSame('secret-access', $account->fresh()->access_token);
        $this->assertArrayNotHasKey('access_token', $account->toArray());
    }

    public function test_statistic_snapshots_cannot_be_modified(): void
    {
        $snapshot = StatisticSnapshot::query()->create([
            'publication_id' => Publication::factory()->create()->id,
            'captured_at' => now(),
            'age_seconds' => 3600,
            'milestone' => '1h',
            'views' => 120,
        ]);

        $this->expectException(LogicException::class);

        $snapshot->update(['views' => 999]);
    }

    public function test_a_milestone_is_recorded_once_but_periodic_snapshots_are_unlimited(): void
    {
        $publication = Publication::factory()->create();
        $base = ['publication_id' => $publication->id, 'captured_at' => now(), 'age_seconds' => 60];

        StatisticSnapshot::query()->create($base + ['milestone' => null]);
        StatisticSnapshot::query()->create($base + ['milestone' => null]);
        StatisticSnapshot::query()->create($base + ['milestone' => '24h']);

        $this->assertSame(3, $publication->snapshots()->count());

        $this->expectException(QueryException::class);
        StatisticSnapshot::query()->create($base + ['milestone' => '24h']);
    }

    public function test_unavailable_metrics_stay_null_instead_of_zero(): void
    {
        $statistic = Statistic::query()->create([
            'publication_id' => Publication::factory()->create()->id,
            'measured_at' => now(),
            'views' => 0,
        ])->fresh();

        $this->assertSame(0, $statistic->views);
        $this->assertNull($statistic->reach);
        $this->assertNull($statistic->watch_time_seconds);
    }

    public function test_a_video_can_be_planned_only_once_per_platform(): void
    {
        $plan = VideoPlatform::factory()->scheduled()->create();

        $this->assertSame(PlanningStatus::Scheduled, $plan->status);

        $this->expectException(QueryException::class);
        VideoPlatform::factory()->create([
            'video_id' => $plan->video_id,
            'social_platform_id' => $plan->social_platform_id,
        ]);
    }

    public function test_force_deleting_a_video_keeps_the_real_publication_but_unlinks_it(): void
    {
        $plan = VideoPlatform::factory()->create();
        $publication = Publication::factory()->create(['video_platform_id' => $plan->id]);

        $plan->video->forceDelete();

        $this->assertModelMissing($plan);
        $this->assertNull($publication->fresh()->video_platform_id);
    }

    public function test_soft_deleted_videos_go_to_the_trash(): void
    {
        $video = Video::factory()->create();

        $video->delete();

        $this->assertSoftDeleted($video);
    }

    public function test_hashtags_are_normalized(): void
    {
        $hashtag = Hashtag::query()->create(['name' => '  #Montage Vidéo ']);

        $this->assertSame('montagevidéo', $hashtag->name);
        $this->assertSame('montagevidéo', Hashtag::normalize('#MontageVidéo'));
    }
}
