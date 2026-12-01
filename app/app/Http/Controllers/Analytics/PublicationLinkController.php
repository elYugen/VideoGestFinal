<?php

namespace App\Http\Controllers\Analytics;

use App\Enums\PlanningStatus;
use App\Http\Controllers\Controller;
use App\Models\Publication;
use App\Models\VideoPlatform;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Relie une publication réelle (synchronisée) à la vidéo prévue dans la bibliothèque :
 * la déclinaison passe en « Publiée » avec la vraie date, et ses statistiques remontent sur la fiche.
 */
class PublicationLinkController extends Controller
{
    public function __invoke(Request $request, Publication $publication): RedirectResponse
    {
        $platformId = $publication->account->social_platform_id;

        $validated = $request->validate([
            'video_platform_id' => [
                'nullable',
                'integer',
                Rule::exists('video_platforms', 'id')->where('social_platform_id', $platformId),
                Rule::unique('publications', 'video_platform_id')->ignore($publication),
            ],
        ], ['video_platform_id.unique' => 'Cette vidéo est déjà reliée à une autre publication.']);

        $variant = isset($validated['video_platform_id']) ? VideoPlatform::query()->find($validated['video_platform_id']) : null;

        $publication->update(['video_platform_id' => $variant?->id]);

        $variant?->update([
            'status' => PlanningStatus::Published,
            'published_at' => $publication->published_at,
        ]);

        return redirect()->route('analytics.publication', $publication)
            ->with('status', $variant ? 'Publication reliée à la vidéo de la bibliothèque.' : 'Lien retiré.');
    }
}
