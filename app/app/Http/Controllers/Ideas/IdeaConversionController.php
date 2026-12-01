<?php

namespace App\Http\Controllers\Ideas;

use App\Enums\IdeaStatus;
use App\Enums\PlanningStatus;
use App\Enums\ProductionStatus;
use App\Http\Controllers\Controller;
use App\Models\ContentIdea;
use App\Models\SocialPlatform;
use App\Models\Video;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

/**
 * Transforme une idée en vidéo de la bibliothèque : textes, catégorie, hashtags
 * et une déclinaison « À préparer » pour chaque plateforme visée.
 */
class IdeaConversionController extends Controller
{
    public function __invoke(ContentIdea $idea): RedirectResponse
    {
        if ($idea->video()->exists()) {
            return redirect()->route('library.show', $idea->video)
                ->with('status', 'Cette idée a déjà sa vidéo dans la bibliothèque.');
        }

        $video = DB::transaction(function () use ($idea): Video {
            $video = $idea->video()->create([
                'title' => $idea->title,
                'description' => $idea->description,
                'script' => $idea->script,
                'notes' => $idea->notes,
                'production_status' => ProductionStatus::ToPrepare,
            ]);

            if ($idea->category_id !== null) {
                $video->categories()->attach($idea->category_id);
            }

            $video->hashtags()->attach(
                $idea->hashtags->mapWithKeys(fn ($hashtag): array => [$hashtag->id => ['position' => $hashtag->pivot->position]])->all()
            );

            $platformIds = SocialPlatform::query()
                ->whereIn('slug', $idea->target_platforms ?? [])
                ->orderBy('id')
                ->pluck('id');

            foreach ($platformIds as $platformId) {
                $video->platforms()->create([
                    'social_platform_id' => $platformId,
                    'status' => PlanningStatus::ToPrepare,
                ]);
            }

            $idea->update(['status' => IdeaStatus::Converted]);

            return $video;
        });

        return redirect()->route('library.show', $video)
            ->with('status', 'Idée transformée en vidéo. Ajoute le fichier quand il est prêt.');
    }
}
