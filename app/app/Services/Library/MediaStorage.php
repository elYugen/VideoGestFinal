<?php

namespace App\Services\Library;

use App\Enums\MediaRole;
use App\Models\MediaFile;
use App\Models\Video;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Stockage des fichiers de la bibliothèque sur le disque privé `library`.
 * Les fichiers sont renommés (UUID) : le nom d'origine n'est conservé qu'en base.
 */
class MediaStorage
{
    /**
     * Enregistre un fichier pour une vidéo. Pour un rôle unique (source, miniature),
     * le fichier précédent est remplacé et supprimé du disque.
     */
    public function store(Video $video, UploadedFile $file, MediaRole $role): MediaFile
    {
        $extension = strtolower($file->guessExtension() ?? $file->getClientOriginalExtension() ?: 'bin');
        $path = $this->disk()->putFileAs(
            "videos/{$video->id}",
            $file,
            $role->value.'-'.Str::uuid()->toString().'.'.$extension,
        );

        $mediaFile = $video->mediaFiles()->create([
            'role' => $role,
            'disk' => $this->diskName(),
            'path' => $path,
            'original_name' => Str::limit($file->getClientOriginalName(), 250, ''),
            'mime_type' => $file->getMimeType() ?? 'application/octet-stream',
            'size_bytes' => $file->getSize(),
            'checksum_sha256' => hash_file('sha256', $this->disk()->path($path)) ?: null,
        ]);

        $video->mediaFiles()
            ->where('role', $role)
            ->whereKeyNot($mediaFile->getKey())
            ->get()
            ->each(fn (MediaFile $previous) => $this->delete($previous));

        return $mediaFile;
    }

    public function delete(MediaFile $mediaFile): void
    {
        Storage::disk($mediaFile->disk)->delete($mediaFile->path);
        $mediaFile->delete();
    }

    /** Supprime tous les fichiers d'une vidéo (suppression définitive). */
    public function deleteAllFor(Video $video): void
    {
        $video->mediaFiles()->get()->each(fn (MediaFile $mediaFile) => $this->delete($mediaFile));
        $this->disk()->deleteDirectory("videos/{$video->id}");
    }

    private function disk(): Filesystem
    {
        return Storage::disk($this->diskName());
    }

    private function diskName(): string
    {
        return config('creatoros.library.disk');
    }
}
