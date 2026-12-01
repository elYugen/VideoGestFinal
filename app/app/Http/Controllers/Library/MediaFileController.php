<?php

namespace App\Http\Controllers\Library;

use App\Http\Controllers\Controller;
use App\Models\MediaFile;
use App\Services\Library\MediaStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Lecture et téléchargement des fichiers privés de la bibliothèque, réservés à l'utilisateur connecté.
 * BinaryFileResponse gère les requêtes Range, indispensables à la lecture vidéo sur Safari / iPhone.
 */
class MediaFileController extends Controller
{
    public function show(Request $request, MediaFile $mediaFile): BinaryFileResponse
    {
        $disk = Storage::disk($mediaFile->disk);

        abort_unless($disk->exists($mediaFile->path), 404);

        $headers = [
            'Content-Type' => $mediaFile->mime_type,
            'Cache-Control' => 'private, max-age=86400',
            'X-Content-Type-Options' => 'nosniff',
        ];

        if ($request->boolean('download')) {
            return response()->download($disk->path($mediaFile->path), $mediaFile->original_name, $headers);
        }

        return response()->file($disk->path($mediaFile->path), $headers);
    }

    public function destroy(MediaFile $mediaFile, MediaStorage $mediaStorage): RedirectResponse
    {
        $video = $mediaFile->video;
        $mediaStorage->delete($mediaFile);

        return redirect()->route('library.edit', $video)->with('status', 'Fichier supprimé.');
    }
}
