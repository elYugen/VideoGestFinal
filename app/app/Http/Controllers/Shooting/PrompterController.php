<?php

namespace App\Http\Controllers\Shooting;

use App\Http\Controllers\Controller;
use App\Models\ContentIdea;
use App\Models\Video;
use App\Support\ScriptBlocks;
use Illuminate\View\View;

/**
 * Prompteur plein écran pour lire le script d'une vidéo ou d'une idée.
 */
class PrompterController extends Controller
{
    public function video(Video $video): View
    {
        return $this->render(
            title: $video->title,
            script: $video->script,
            backUrl: route('library.show', $video),
            shotUrl: route('shooting.shot', $video),
        );
    }

    public function idea(ContentIdea $idea): View
    {
        return $this->render(
            title: $idea->title,
            script: $idea->script,
            backUrl: route('ideas.show', $idea),
            hook: $idea->hook,
        );
    }

    private function render(string $title, ?string $script, string $backUrl, ?string $shotUrl = null, ?string $hook = null): View
    {
        return view('shooting.prompter', [
            'title' => $title,
            'hook' => $hook,
            'blocks' => ScriptBlocks::parse($script),
            'spokenWords' => ScriptBlocks::spokenWordCount($script),
            'backUrl' => $backUrl,
            'shotUrl' => $shotUrl,
            'wordsPerMinute' => config('creatoros.ideas.words_per_minute'),
        ]);
    }
}
