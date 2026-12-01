<?php

namespace App\Http\Controllers\Library;

use App\Http\Controllers\Controller;
use App\Http\Requests\Library\FolderRequest;
use App\Models\Folder;
use Illuminate\Http\RedirectResponse;

/**
 * Dossiers de la bibliothèque. Supprimer un dossier ne supprime aucune vidéo :
 * elles reviennent simplement à la racine.
 */
class FolderController extends Controller
{
    public function store(FolderRequest $request): RedirectResponse
    {
        $folder = Folder::query()->create($request->validated());

        return redirect()->route('library.index', ['folder' => $folder->id])->with('status', "Dossier « {$folder->name} » créé.");
    }

    public function update(FolderRequest $request, Folder $folder): RedirectResponse
    {
        $folder->update($request->validated());

        return redirect()->route('library.index', ['folder' => $folder->id])->with('status', 'Dossier renommé.');
    }

    public function destroy(Folder $folder): RedirectResponse
    {
        $folder->delete();

        return redirect()->route('library.index')->with('status', "Dossier « {$folder->name} » supprimé. Ses vidéos sont conservées.");
    }
}
