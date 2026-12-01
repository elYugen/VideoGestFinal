<?php

namespace App\Http\Controllers\Shooting;

use App\Enums\ProductionStatus;
use App\Http\Controllers\Controller;
use App\Models\Video;
use Illuminate\Http\RedirectResponse;

/**
 * « Tournage terminé » : date de tournage = aujourd'hui, la vidéo passe en montage.
 */
class VideoShotController extends Controller
{
    public function __invoke(Video $video): RedirectResponse
    {
        $video->update([
            'recorded_at' => today(),
            'production_status' => in_array($video->production_status, [ProductionStatus::Idea, ProductionStatus::ToPrepare], true)
                ? ProductionStatus::Editing
                : $video->production_status,
        ]);

        return redirect()->route('library.show', $video)
            ->with('status', 'Tournage enregistré. Ajoute les rushes ou le montage quand ils sont prêts.');
    }
}
