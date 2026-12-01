<?php

namespace App\Http\Controllers\Library;

use App\Enums\PlanningStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Library\VideoPlatformRequest;
use App\Models\Video;
use App\Models\VideoPlatform;
use App\Services\Library\LibraryTaxonomy;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

/**
 * Déclinaisons d'une vidéo par plateforme. Aucune action n'est envoyée aux réseaux sociaux.
 */
class VideoPlatformController extends Controller
{
    public function __construct(private readonly LibraryTaxonomy $taxonomy) {}

    public function store(VideoPlatformRequest $request, Video $video): RedirectResponse
    {
        DB::transaction(function () use ($request, $video): void {
            $variant = $video->platforms()->create($this->withPublicationDate($request->variantAttributes()));
            $this->taxonomy->syncHashtags($variant->hashtags(), $request->input('hashtags'));
        });

        return redirect()->to(route('library.show', $video).'#plateformes')->with('status', 'Plateforme ajoutée.');
    }

    public function update(VideoPlatformRequest $request, VideoPlatform $variant): RedirectResponse
    {
        DB::transaction(function () use ($request, $variant): void {
            $attributes = $request->safe()->except(['social_platform_id', 'hashtags']);
            $variant->update($this->withPublicationDate($attributes, $variant));
            $this->taxonomy->syncHashtags($variant->hashtags(), $request->input('hashtags'));
        });

        return redirect()->to(route('library.show', $variant->video_id).'#plateformes')->with('status', 'Plateforme mise à jour.');
    }

    public function destroy(VideoPlatform $variant): RedirectResponse
    {
        $variant->delete();

        return redirect()->to(route('library.show', $variant->video_id).'#plateformes')->with('status', 'Plateforme retirée.');
    }

    /**
     * Passer au statut « Publiée » date la publication (modifiable ensuite) ; la quitter efface cette date.
     *
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    private function withPublicationDate(array $attributes, ?VideoPlatform $variant = null): array
    {
        $isPublished = ($attributes['status'] ?? null) === PlanningStatus::Published->value;

        $attributes['published_at'] = match (true) {
            $isPublished => $variant?->published_at ?? now(),
            default => null,
        };

        return $attributes;
    }
}
