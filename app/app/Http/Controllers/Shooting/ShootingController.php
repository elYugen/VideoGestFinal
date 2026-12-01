<?php

namespace App\Http\Controllers\Shooting;

use App\Enums\IdeaStatus;
use App\Enums\ProductionStatus;
use App\Http\Controllers\Controller;
use App\Models\ContentIdea;
use App\Models\Video;
use Illuminate\View\View;

/**
 * Espace tournage : les scripts prêts à être lus au prompteur.
 */
class ShootingController extends Controller
{
    public function __invoke(): View
    {
        return view('shooting.index', [
            'videos' => Video::query()
                ->with('thumbnail')
                ->whereNull('archived_at')
                ->whereIn('production_status', [ProductionStatus::Idea, ProductionStatus::ToPrepare])
                ->whereNotNull('script')
                ->where('script', '!=', '')
                ->latest('updated_at')
                ->get(),
            'ideas' => ContentIdea::query()
                ->whereIn('status', [IdeaStatus::New, IdeaStatus::InProgress])
                ->whereNotNull('script')
                ->where('script', '!=', '')
                ->orderBy('priority')
                ->latest('updated_at')
                ->get(),
            'recentlyShot' => Video::query()
                ->whereNull('archived_at')
                ->whereNotNull('script')
                ->where('script', '!=', '')
                ->whereNotIn('production_status', [ProductionStatus::Idea, ProductionStatus::ToPrepare])
                ->latest('updated_at')
                ->limit(6)
                ->get(),
            'wordsPerMinute' => config('creatoros.ideas.words_per_minute'),
        ]);
    }
}
