<?php

namespace Tests\Feature;

use App\Enums\PlanningStatus;
use App\Models\SocialPlatform;
use App\Models\User;
use App\Models\Video;
use App\Models\VideoPlatform;
use Database\Seeders\SocialPlatformSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CalendarTest extends TestCase
{
    use RefreshDatabase;

    private SocialPlatform $tiktok;

    private SocialPlatform $youtube;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(SocialPlatformSeeder::class);
        $this->actingAs(User::factory()->create());
        $this->tiktok = SocialPlatform::query()->where('slug', 'tiktok')->sole();
        $this->youtube = SocialPlatform::query()->where('slug', 'youtube')->sole();
    }

    public function test_page_lists_variants_waiting_for_a_date(): void
    {
        $video = Video::factory()->create(['title' => 'Vlog Lisbonne']);
        VideoPlatform::factory()->for($video)->create(['social_platform_id' => $this->tiktok->id, 'status' => PlanningStatus::Ready, 'scheduled_at' => null]);
        VideoPlatform::factory()->for(Video::factory()->create(['title' => 'Annulée']))->create(['social_platform_id' => $this->tiktok->id, 'status' => PlanningStatus::Cancelled, 'scheduled_at' => null]);

        $response = $this->get(route('calendar.index'))->assertOk();

        $this->assertSame(['Vlog Lisbonne'], $response->viewData('unscheduled')->map(fn ($variant) => $variant->video->title)->all());
    }

    public function test_events_cover_the_requested_range_with_filters(): void
    {
        $inRange = VideoPlatform::factory()->create(['social_platform_id' => $this->tiktok->id, 'status' => PlanningStatus::Scheduled, 'scheduled_at' => '2026-12-12 18:30:00']);
        VideoPlatform::factory()->create(['social_platform_id' => $this->youtube->id, 'status' => PlanningStatus::Ready, 'scheduled_at' => '2026-12-20 10:00:00']);
        VideoPlatform::factory()->create(['social_platform_id' => $this->tiktok->id, 'status' => PlanningStatus::Scheduled, 'scheduled_at' => '2027-02-01 10:00:00']);
        VideoPlatform::factory()->create(['social_platform_id' => $this->youtube->id, 'status' => PlanningStatus::Published, 'scheduled_at' => '2026-11-28 10:00:00', 'published_at' => '2026-12-02 09:00:00']);
        $trashed = VideoPlatform::factory()->create(['social_platform_id' => $this->tiktok->id, 'status' => PlanningStatus::Scheduled, 'scheduled_at' => '2026-12-05 10:00:00']);
        $trashed->video->delete();

        $range = ['start' => '2026-11-30T00:00:00+01:00', 'end' => '2027-01-11T00:00:00+01:00'];

        $events = $this->getJson(route('calendar.events', $range))->assertOk()->json();
        $this->assertCount(3, $events);

        $event = collect($events)->firstWhere('id', (string) $inRange->id);
        $this->assertSame('2026-12-12T18:30:00', $event['start']);
        $this->assertTrue($event['editable']);
        $this->assertSame('TikTok', $event['extendedProps']['platform']);

        $published = collect($events)->firstWhere('extendedProps.status', 'published');
        $this->assertSame('2026-12-02T09:00:00', $published['start']);
        $this->assertFalse($published['editable']);

        $this->assertCount(1, $this->getJson(route('calendar.events', [...$range, 'platforms' => ['tiktok']]))->json());
        $this->assertCount(1, $this->getJson(route('calendar.events', [...$range, 'statuses' => ['ready']]))->json());
    }

    public function test_quick_create_with_an_existing_or_new_video(): void
    {
        $video = Video::factory()->create();

        $this->postJson(route('calendar.store'), [
            'video_id' => $video->id,
            'social_platform_id' => $this->tiktok->id,
            'status' => PlanningStatus::Scheduled->value,
            'scheduled_at' => '2026-12-24T18:00',
        ])->assertCreated()->assertJsonPath('start', '2026-12-24T18:00:00');

        $this->postJson(route('calendar.store'), [
            'video_id' => $video->id,
            'social_platform_id' => $this->tiktok->id,
            'status' => PlanningStatus::Scheduled->value,
            'scheduled_at' => '2026-12-25T18:00',
        ])->assertUnprocessable()->assertJsonValidationErrors('social_platform_id');

        $this->postJson(route('calendar.store'), [
            'new_video_title' => '  Bêtisier   de Noël ',
            'social_platform_id' => $this->youtube->id,
            'status' => PlanningStatus::Idea->value,
            'scheduled_at' => '2026-12-26T12:00',
        ])->assertCreated()->assertJsonPath('title', 'Bêtisier de Noël');

        $this->postJson(route('calendar.store'), [
            'social_platform_id' => $this->youtube->id,
            'status' => PlanningStatus::Published->value,
            'scheduled_at' => '2026-12-26T12:00',
        ])->assertUnprocessable()->assertJsonValidationErrors(['video_id', 'status']);

        $this->assertDatabaseCount('video_platforms', 2);
    }

    public function test_drag_and_drop_reschedules_but_never_moves_published_items(): void
    {
        $variant = VideoPlatform::factory()->create(['social_platform_id' => $this->tiktok->id, 'status' => PlanningStatus::Ready, 'scheduled_at' => null]);

        $this->patchJson(route('calendar.reschedule', $variant), ['scheduled_at' => '2026-12-15T18:00:00'])
            ->assertOk()
            ->assertJsonPath('start', '2026-12-15T18:00:00');
        $this->assertSame(PlanningStatus::Ready, $variant->fresh()->status);

        $published = VideoPlatform::factory()->create(['social_platform_id' => $this->youtube->id, 'status' => PlanningStatus::Published, 'scheduled_at' => '2026-12-01 10:00:00']);
        $this->patchJson(route('calendar.reschedule', $published), ['scheduled_at' => '2026-12-15T18:00:00'])->assertUnprocessable();
        $this->assertSame('2026-12-01 10:00', $published->fresh()->scheduled_at->format('Y-m-d H:i'));
    }
}
