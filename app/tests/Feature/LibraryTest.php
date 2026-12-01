<?php

namespace Tests\Feature;

use App\Enums\MediaRole;
use App\Enums\PlanningStatus;
use App\Enums\ProductionStatus;
use App\Models\Category;
use App\Models\Folder;
use App\Models\SocialPlatform;
use App\Models\User;
use App\Models\Video;
use App\Models\VideoPlatform;
use App\Services\Library\UploadLimits;
use Database\Seeders\SocialPlatformSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LibraryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('library');
        $this->seed(SocialPlatformSeeder::class);
        $this->actingAs(User::factory()->create());
    }

    public function test_empty_library_invites_to_add_a_video(): void
    {
        $this->get(route('library.index'))
            ->assertOk()
            ->assertSee('Ta bibliothèque est vide');
    }

    public function test_a_video_is_created_with_files_and_taxonomy(): void
    {
        $folder = Folder::factory()->create(['name' => 'Voyages']);

        $response = $this->post(route('library.store'), [
            'title' => 'Vlog Lisbonne',
            'description' => 'Trois jours à Lisbonne.',
            'script' => "Accroche : le tram 28.\nPlan 1…",
            'production_status' => ProductionStatus::Editing->value,
            'recorded_at' => '2026-11-20',
            'duration_seconds' => 482,
            'folder_id' => $folder->id,
            'categories' => 'Vlog, Voyage, vlog',
            'tags' => 'sponsor',
            'hashtags' => '#Lisbonne #voyage, portugal #lisbonne',
            'video_file' => UploadedFile::fake()->create('rush final.mp4', 2048, 'video/mp4'),
            'thumbnail' => UploadedFile::fake()->image('cover.jpg', 1280, 720),
        ]);

        $video = Video::query()->sole();
        $response->assertRedirect(route('library.show', $video));

        $this->assertSame('Vlog Lisbonne', $video->title);
        $this->assertSame(ProductionStatus::Editing, $video->production_status);
        $this->assertSame($folder->id, $video->folder_id);
        $this->assertEqualsCanonicalizing(['Vlog', 'Voyage'], $video->categories->pluck('name')->all());
        $this->assertSame(['lisbonne', 'voyage', 'portugal'], $video->hashtags->pluck('name')->all());

        $source = $video->sourceFile;
        $this->assertSame('rush final.mp4', $source->original_name);
        $this->assertStringStartsWith("videos/{$video->id}/source-", $source->path);
        Storage::disk('library')->assertExists($source->path);
        Storage::disk('library')->assertExists($video->thumbnail->path);
    }

    public function test_title_is_required_and_non_video_files_are_rejected(): void
    {
        $this->post(route('library.store'), [
            'title' => '',
            'production_status' => ProductionStatus::Idea->value,
            'video_file' => UploadedFile::fake()->create('virus.exe', 10, 'application/x-msdownload'),
        ])->assertSessionHasErrors(['title', 'video_file']);

        $this->assertDatabaseCount('videos', 0);
    }

    public function test_replacing_the_video_file_deletes_the_previous_one(): void
    {
        $video = Video::factory()->create();
        $this->put(route('library.update', $video), $this->validPayload([
            'video_file' => UploadedFile::fake()->create('v1.mp4', 100, 'video/mp4'),
        ]));
        $firstPath = $video->fresh()->sourceFile->path;

        $this->put(route('library.update', $video), $this->validPayload([
            'video_file' => UploadedFile::fake()->create('v2.mp4', 100, 'video/mp4'),
        ]));

        Storage::disk('library')->assertMissing($firstPath);
        $this->assertSame(1, $video->mediaFiles()->where('role', MediaRole::Source)->count());
        $this->assertSame('v2.mp4', $video->fresh()->sourceFile->original_name);
    }

    public function test_library_can_be_searched_and_filtered(): void
    {
        $vlog = Category::factory()->create(['name' => 'Vlog']);
        Video::factory()->create(['title' => 'Vlog Lisbonne', 'production_status' => ProductionStatus::Ready])->categories()->attach($vlog);
        Video::factory()->create(['title' => 'Tutoriel montage', 'script' => 'Parler de Lisbonne', 'production_status' => ProductionStatus::Idea]);
        Video::factory()->archived()->create(['title' => 'Ancienne vidéo Lisbonne']);

        $this->get(route('library.index', ['q' => 'Lisbonne']))
            ->assertSee('Vlog Lisbonne')
            ->assertSee('Tutoriel montage')
            ->assertDontSee('Ancienne vidéo Lisbonne');

        $this->get(route('library.index', ['category' => $vlog->id]))
            ->assertSee('Vlog Lisbonne')
            ->assertDontSee('Tutoriel montage');

        $this->get(route('library.index', ['status' => 'idea']))
            ->assertSee('Tutoriel montage')
            ->assertDontSee('Vlog Lisbonne');

        $this->get(route('library.index', ['archived' => 1]))
            ->assertSee('Ancienne vidéo Lisbonne')
            ->assertDontSee('Vlog Lisbonne');
    }

    public function test_archive_trash_restore_and_permanent_deletion(): void
    {
        $video = Video::factory()->create();
        $this->put(route('library.update', $video), $this->validPayload([
            'video_file' => UploadedFile::fake()->create('clip.mp4', 100, 'video/mp4'),
        ]));
        $path = $video->fresh()->sourceFile->path;

        $this->post(route('library.archive', $video));
        $this->assertNotNull($video->fresh()->archived_at);
        $this->delete(route('library.unarchive', $video));
        $this->assertNull($video->fresh()->archived_at);

        $this->delete(route('library.destroy', $video))->assertRedirect(route('library.index'));
        $this->assertSoftDeleted($video);
        Storage::disk('library')->assertExists($path);

        $this->post(route('library.restore', $video));
        $this->assertNotSoftDeleted($video);

        $video->delete();
        $this->delete(route('library.force-delete', $video))->assertRedirect(route('library.trash'));
        $this->assertModelMissing($video);
        Storage::disk('library')->assertMissing($path);
    }

    public function test_an_active_video_cannot_be_permanently_deleted(): void
    {
        $video = Video::factory()->create();

        $this->delete(route('library.force-delete', $video))->assertNotFound();
        $this->assertModelExists($video);
    }

    public function test_media_files_are_streamed_only_to_the_authenticated_user(): void
    {
        $video = Video::factory()->create();
        $this->put(route('library.update', $video), $this->validPayload([
            'video_file' => UploadedFile::fake()->create('clip.mp4', 100, 'video/mp4'),
        ]));
        $mediaFile = $video->fresh()->sourceFile;

        $this->get(route('library.media.show', $mediaFile))->assertOk();

        Auth::logout();
        $this->get(route('library.media.show', $mediaFile))->assertRedirect(route('login'));
    }

    public function test_a_video_gets_its_own_text_hashtags_and_date_per_platform(): void
    {
        $video = Video::factory()->create(['title' => 'Vlog Lisbonne']);
        $tiktok = SocialPlatform::query()->where('slug', 'tiktok')->sole();

        $this->post(route('library.variants.store', $video), [
            'social_platform_id' => $tiktok->id,
            'status' => PlanningStatus::Scheduled->value,
            'scheduled_at' => '2026-12-12T18:30',
            'description' => 'Version courte',
            'hashtags' => '#fyp #lisbonne',
        ])->assertRedirect();

        $variant = VideoPlatform::query()->sole();
        $this->assertSame('Version courte', $variant->description);
        $this->assertSame(['fyp', 'lisbonne'], $variant->hashtags->pluck('name')->all());
        $this->assertSame('2026-12-12 18:30', $variant->scheduled_at->format('Y-m-d H:i'));

        // Même plateforme deux fois : refusé.
        $this->post(route('library.variants.store', $video), [
            'social_platform_id' => $tiktok->id,
            'status' => PlanningStatus::Idea->value,
        ])->assertSessionHasErrors('social_platform_id');

        // Programmée sans date : refusé.
        $this->put(route('library.variants.update', $variant), [
            'status' => PlanningStatus::Scheduled->value,
            'scheduled_at' => '',
        ])->assertSessionHasErrors('scheduled_at');

        $this->put(route('library.variants.update', $variant), ['status' => PlanningStatus::Published->value]);
        $this->assertNotNull($variant->fresh()->published_at);
    }

    public function test_folders_can_be_created_renamed_and_deleted_without_losing_videos(): void
    {
        $this->post(route('library.folders.store'), ['name' => 'Shorts'])->assertRedirect();
        $folder = Folder::query()->sole();

        $this->post(route('library.folders.store'), ['name' => 'Shorts'])->assertSessionHasErrors('name');

        $this->put(route('library.folders.update', $folder), ['name' => 'Formats courts']);
        $this->assertSame('Formats courts', $folder->fresh()->name);

        $video = Video::factory()->create(['folder_id' => $folder->id]);
        $this->delete(route('library.folders.destroy', $folder));

        $this->assertModelMissing($folder);
        $this->assertNull($video->fresh()->folder_id);
    }

    public function test_show_and_edit_pages_render(): void
    {
        $video = Video::factory()->create(['title' => 'Vlog Lisbonne', 'script' => 'Mon script']);
        VideoPlatform::factory()->for($video)->scheduled()->create();

        $this->get(route('library.show', $video))->assertOk()->assertSee('Mon script')->assertSee('Programmée');
        $this->get(route('library.edit', $video))->assertOk()->assertSee('Vlog Lisbonne');
        $this->get(route('library.create'))->assertOk();
        $this->get(route('library.trash'))->assertOk()->assertSee('La corbeille est vide');
    }

    public function test_upload_limit_parses_php_ini_values(): void
    {
        $this->assertSame(2 * 1024 * 1024, UploadLimits::iniBytes('2M'));
        $this->assertSame(1024 ** 3, UploadLimits::iniBytes('1G'));
        $this->assertSame(0, UploadLimits::iniBytes('0'));
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function validPayload(array $overrides = []): array
    {
        return [
            'title' => 'Une vidéo',
            'production_status' => ProductionStatus::Idea->value,
            ...$overrides,
        ];
    }
}
