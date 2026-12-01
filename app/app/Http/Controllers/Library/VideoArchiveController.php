<?php

namespace App\Http\Controllers\Library;

use App\Http\Controllers\Controller;
use App\Models\Video;
use Illuminate\Http\RedirectResponse;

/**
 * Archivage : la vidéo sort de la bibliothèque active sans être supprimée.
 */
class VideoArchiveController extends Controller
{
    public function store(Video $video): RedirectResponse
    {
        $video->update(['archived_at' => now()]);

        return redirect()->route('library.show', $video)->with('status', 'Vidéo archivée.');
    }

    public function destroy(Video $video): RedirectResponse
    {
        $video->update(['archived_at' => null]);

        return redirect()->route('library.show', $video)->with('status', 'Vidéo désarchivée.');
    }
}
