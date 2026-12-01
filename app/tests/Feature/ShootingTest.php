<?php

namespace Tests\Feature;

use App\Enums\IdeaStatus;
use App\Enums\ProductionStatus;
use App\Models\ContentIdea;
use App\Models\User;
use App\Models\Video;
use App\Support\ScriptBlocks;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShootingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());
    }

    public function test_shooting_space_lists_only_scripts_still_to_shoot(): void
    {
        Video::factory()->create(['title' => 'À tourner', 'script' => 'Texte', 'production_status' => ProductionStatus::ToPrepare]);
        Video::factory()->create(['title' => 'Sans script', 'script' => null, 'production_status' => ProductionStatus::Idea]);
        Video::factory()->archived()->create(['title' => 'Archivée', 'script' => 'Texte', 'production_status' => ProductionStatus::Idea]);
        Video::factory()->create(['title' => 'Déjà en montage', 'script' => 'Texte', 'production_status' => ProductionStatus::Editing]);
        ContentIdea::factory()->create(['title' => 'Idée scriptée', 'script' => 'Texte']);
        ContentIdea::factory()->create(['title' => 'Idée abandonnée', 'script' => 'Texte', 'status' => IdeaStatus::Discarded]);

        $response = $this->get(route('shooting.index'))->assertOk();

        $this->assertSame(['À tourner'], $response->viewData('videos')->pluck('title')->all());
        $this->assertSame(['Idée scriptée'], $response->viewData('ideas')->pluck('title')->all());
        $this->assertSame(['Déjà en montage'], $response->viewData('recentlyShot')->pluck('title')->all());
    }

    public function test_prompter_renders_sections_directions_and_text(): void
    {
        $video = Video::factory()->create(['script' => "# Intro\nBonjour à tous\n\n[plan serré]\nOn part à Lisbonne"]);

        $this->get(route('shooting.video', $video))
            ->assertOk()
            ->assertSeeInOrder(['Intro', 'Bonjour à tous', 'plan serré', 'On part à Lisbonne'])
            ->assertSee('Tournage terminé');

        $idea = ContentIdea::factory()->create(['hook' => 'Accroche choc', 'script' => 'Texte']);
        $this->get(route('shooting.idea', $idea))
            ->assertOk()
            ->assertSee('Accroche choc')
            ->assertDontSee('Tournage terminé');
    }

    public function test_empty_script_shows_a_message(): void
    {
        $video = Video::factory()->create(['script' => null]);

        $this->get(route('shooting.video', $video))->assertOk()->assertSee('Ce script est vide.');
    }

    public function test_marking_a_video_as_shot_moves_it_to_editing(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 3));
        $video = Video::factory()->create(['production_status' => ProductionStatus::ToPrepare, 'recorded_at' => null]);

        $this->post(route('shooting.shot', $video))->assertRedirect(route('library.show', $video));

        $video->refresh();
        $this->assertSame(ProductionStatus::Editing, $video->production_status);
        $this->assertSame('2026-12-03', $video->recorded_at->toDateString());
    }

    public function test_marking_a_ready_video_as_shot_keeps_its_status(): void
    {
        $video = Video::factory()->create(['production_status' => ProductionStatus::Ready]);

        $this->post(route('shooting.shot', $video));

        $this->assertSame(ProductionStatus::Ready, $video->fresh()->production_status);
    }

    public function test_script_blocks_parsing_and_spoken_word_count(): void
    {
        $script = "# Intro\nBonjour à tous\nça va ?\n\n[plan serré]\n\nOn part";

        $this->assertSame([
            ['type' => ScriptBlocks::SECTION, 'text' => 'Intro'],
            ['type' => ScriptBlocks::TEXT, 'text' => "Bonjour à tous\nça va ?"],
            ['type' => ScriptBlocks::DIRECTION, 'text' => 'plan serré'],
            ['type' => ScriptBlocks::TEXT, 'text' => 'On part'],
        ], ScriptBlocks::parse($script));

        $this->assertSame(8, ScriptBlocks::spokenWordCount($script));
        $this->assertSame([], ScriptBlocks::parse(null));
    }
}
