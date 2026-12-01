<?php

namespace Tests\Feature;

use App\Enums\IdeaPriority;
use App\Enums\IdeaStatus;
use App\Enums\PlanningStatus;
use App\Enums\ProductionStatus;
use App\Models\Category;
use App\Models\ContentIdea;
use App\Models\User;
use App\Models\Video;
use Database\Seeders\SocialPlatformSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IdeasTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(SocialPlatformSeeder::class);
        $this->actingAs(User::factory()->create());
    }

    public function test_guests_are_redirected_to_login(): void
    {
        auth()->guard()->logout();

        $this->get(route('ideas.index'))->assertRedirect(route('login'));
    }

    public function test_empty_list_invites_to_write_an_idea(): void
    {
        $this->get(route('ideas.index'))
            ->assertOk()
            ->assertSee('Aucune idée en cours');
    }

    public function test_an_idea_is_created_with_category_platforms_and_hashtags(): void
    {
        $response = $this->post(route('ideas.store'), [
            'title' => 'Lisbonne avec 100 €',
            'hook' => 'Personne ne te dit ça sur Lisbonne.',
            'title_options' => "Lisbonne pas chère\n\n  Lisbonne pas chère \n100 € à Lisbonne",
            'script' => 'Un deux trois quatre',
            'priority' => IdeaPriority::High->value,
            'status' => IdeaStatus::InProgress->value,
            'category' => 'Voyage',
            'target_platforms' => ['tiktok', 'youtube'],
            'hashtags' => '#Lisbonne #voyage',
        ]);

        $idea = ContentIdea::query()->sole();
        $response->assertRedirect(route('ideas.show', $idea));

        $this->assertSame(IdeaPriority::High, $idea->priority);
        $this->assertSame('Voyage', $idea->category->name);
        $this->assertSame(['Lisbonne pas chère', '100 € à Lisbonne'], $idea->title_options);
        $this->assertSame(['youtube', 'tiktok'], array_map(fn ($slug) => $slug->value, $idea->targetPlatformSlugs()));
        $this->assertSame(['lisbonne', 'voyage'], $idea->hashtags->pluck('name')->all());
        $this->assertSame(4, $idea->scriptWordCount());
    }

    public function test_status_converted_and_unknown_platforms_are_rejected(): void
    {
        $this->post(route('ideas.store'), [
            'title' => 'Idée',
            'priority' => IdeaPriority::Normal->value,
            'status' => IdeaStatus::Converted->value,
            'target_platforms' => ['facebook'],
        ])->assertSessionHasErrors(['status', 'target_platforms.0']);

        $this->assertDatabaseCount('content_ideas', 0);
    }

    public function test_tabs_search_and_filters(): void
    {
        $voyage = Category::factory()->create(['name' => 'Voyage']);
        ContentIdea::factory()->create(['title' => 'Lisbonne', 'category_id' => $voyage->id, 'target_platforms' => ['tiktok']]);
        ContentIdea::factory()->create(['title' => 'Montage rapide', 'script' => 'Parler de Lisbonne', 'target_platforms' => ['youtube']]);
        ContentIdea::factory()->create(['title' => 'Idée abandonnée', 'status' => IdeaStatus::Discarded]);

        $this->get(route('ideas.index'))
            ->assertSee('Lisbonne')
            ->assertDontSee('Idée abandonnée');

        $this->get(route('ideas.index', ['view' => 'abandonnees']))
            ->assertSee('Idée abandonnée')
            ->assertDontSee('Montage rapide');

        $this->get(route('ideas.index', ['q' => 'Lisbonne']))
            ->assertSee('Montage rapide');

        $this->get(route('ideas.index', ['category' => $voyage->id]))
            ->assertSee('Lisbonne')
            ->assertDontSee('Montage rapide');

        $this->get(route('ideas.index', ['platform' => 'youtube']))
            ->assertSee('Montage rapide')
            ->assertDontSee('>Lisbonne<', false);
    }

    public function test_an_idea_becomes_a_library_video_once(): void
    {
        $category = Category::factory()->create();
        $idea = ContentIdea::factory()->create([
            'title' => 'Lisbonne',
            'script' => 'Mon script',
            'category_id' => $category->id,
            'target_platforms' => ['instagram', 'tiktok'],
        ]);
        $this->put(route('ideas.update', $idea), [
            'title' => 'Lisbonne',
            'script' => 'Mon script',
            'priority' => IdeaPriority::Normal->value,
            'status' => IdeaStatus::New->value,
            'category' => $category->name,
            'target_platforms' => ['instagram', 'tiktok'],
            'hashtags' => '#b #a',
        ]);

        $this->post(route('ideas.convert', $idea))->assertRedirect();

        $video = Video::query()->sole();
        $this->assertSame($idea->id, $video->content_idea_id);
        $this->assertSame('Mon script', $video->script);
        $this->assertSame(ProductionStatus::ToPrepare, $video->production_status);
        $this->assertSame([$category->id], $video->categories->pluck('id')->all());
        $this->assertSame(['b', 'a'], $video->hashtags->pluck('name')->all());
        $this->assertEqualsCanonicalizing(['instagram', 'tiktok'], $video->platforms->map(fn ($variant) => $variant->platform->slug->value)->all());
        $this->assertTrue($video->platforms->every(fn ($variant) => $variant->status === PlanningStatus::ToPrepare));
        $this->assertSame(IdeaStatus::Converted, $idea->fresh()->status);

        $this->post(route('ideas.convert', $idea))->assertRedirect(route('library.show', $video));
        $this->assertDatabaseCount('videos', 1);
    }

    public function test_a_converted_idea_keeps_its_status_on_edit(): void
    {
        $idea = ContentIdea::factory()->create(['status' => IdeaStatus::Converted]);

        $this->put(route('ideas.update', $idea), [
            'title' => 'Nouveau titre',
            'priority' => IdeaPriority::Low->value,
            'status' => IdeaStatus::Converted->value,
        ])->assertSessionHasNoErrors();

        $this->assertSame('Nouveau titre', $idea->fresh()->title);
    }

    public function test_deleting_an_idea_keeps_its_video(): void
    {
        $idea = ContentIdea::factory()->create();
        $this->post(route('ideas.convert', $idea));
        $video = Video::query()->sole();

        $this->delete(route('ideas.destroy', $idea))->assertRedirect(route('ideas.index'));

        $this->assertModelMissing($idea);
        $this->assertNull($video->fresh()->content_idea_id);
    }

    public function test_pages_render(): void
    {
        $idea = ContentIdea::factory()->create(['title' => 'Lisbonne', 'hook' => 'Accroche choc', 'title_options' => ['Option B']]);

        $this->get(route('ideas.show', $idea))->assertOk()->assertSee('Accroche choc')->assertSee('Option B')->assertSee('Transformer en vidéo');
        $this->get(route('ideas.edit', $idea))->assertOk()->assertSee('Lisbonne');
        $this->get(route('ideas.create'))->assertOk();
    }
}
