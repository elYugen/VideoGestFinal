<?php

namespace App\Http\Controllers\Library;

use App\Http\Controllers\Controller;
use App\Models\Video;
use App\Services\Library\MediaStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Corbeille : restauration ou suppression définitive (fichiers compris).
 */
class TrashController extends Controller
{
    public function index(): View
    {
        return view('library.trash', [
            'videos' => Video::onlyTrashed()->with('thumbnail')->latest('deleted_at')->paginate(24),
        ]);
    }

    public function restore(Video $video): RedirectResponse
    {
        abort_unless($video->trashed(), 404);

        $video->restore();

        return redirect()->route('library.show', $video)->with('status', 'Vidéo restaurée.');
    }

    public function destroy(Video $video, MediaStorage $mediaStorage): RedirectResponse
    {
        // Seule une vidéo déjà dans la corbeille peut être supprimée définitivement.
        abort_unless($video->trashed(), 404);

        DB::transaction(function () use ($video, $mediaStorage): void {
            $mediaStorage->deleteAllFor($video);
            $video->forceDelete();
        });

        return redirect()->route('library.trash')->with('status', "« {$video->title} » a été supprimée définitivement.");
    }
}
