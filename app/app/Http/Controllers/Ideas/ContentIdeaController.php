<?php

namespace App\Http\Controllers\Ideas;

use App\Enums\IdeaPriority;
use App\Enums\IdeaStatus;
use App\Enums\PlatformSlug;
use App\Http\Controllers\Controller;
use App\Http\Requests\Ideas\ContentIdeaIndexRequest;
use App\Http\Requests\Ideas\ContentIdeaRequest;
use App\Models\Category;
use App\Models\ContentIdea;
use App\Services\Library\LibraryTaxonomy;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ContentIdeaController extends Controller
{
    public function __construct(private readonly LibraryTaxonomy $taxonomy) {}

    public function index(ContentIdeaIndexRequest $request): View
    {
        $filters = $request->validated();
        $view = $filters['view'] ?? 'actives';

        $ideas = ContentIdea::query()
            ->with(['category:id,name', 'video:id,content_idea_id'])
            ->tap(fn ($query) => match ($view) {
                'transformees' => $query->where('status', IdeaStatus::Converted),
                'abandonnees' => $query->where('status', IdeaStatus::Discarded),
                'toutes' => $query,
                default => $query->whereIn('status', [IdeaStatus::New, IdeaStatus::InProgress]),
            })
            ->when($filters['q'] ?? null, function ($query, string $search): void {
                $query->where(function ($query) use ($search): void {
                    $like = '%'.addcslashes($search, '%_\\').'%';
                    $query->where('title', 'like', $like)
                        ->orWhere('hook', 'like', $like)
                        ->orWhere('description', 'like', $like)
                        ->orWhere('script', 'like', $like)
                        ->orWhere('notes', 'like', $like);
                });
            })
            ->when($filters['category'] ?? null, fn ($query, $categoryId) => $query->where('category_id', $categoryId))
            ->when($filters['platform'] ?? null, fn ($query, string $slug) => $query->whereJsonContains('target_platforms', $slug))
            ->tap(fn ($query) => match ($filters['sort'] ?? 'priority') {
                'updated' => $query->latest('updated_at')->orderByDesc('id'),
                'recent' => $query->latest()->orderByDesc('id'),
                'title' => $query->orderBy('title'),
                default => $query->orderBy('priority')->latest('updated_at')->orderByDesc('id'),
            })
            ->paginate(config('creatoros.ideas.per_page'))
            ->withQueryString();

        return view('ideas.index', [
            'ideas' => $ideas,
            'filters' => $filters,
            'currentView' => $view,
            'views' => ContentIdeaIndexRequest::VIEWS,
            'sorts' => ContentIdeaIndexRequest::SORTS,
            'categories' => Category::query()->whereHas('contentIdeas')->orderBy('name')->get(['id', 'name']),
            'platforms' => PlatformSlug::cases(),
        ]);
    }

    public function create(): View
    {
        return view('ideas.create', $this->formData(new ContentIdea([
            'status' => IdeaStatus::New,
            'priority' => IdeaPriority::Normal,
        ])));
    }

    public function store(ContentIdeaRequest $request): RedirectResponse
    {
        $idea = DB::transaction(function () use ($request): ContentIdea {
            $idea = ContentIdea::query()->create($this->attributes($request));
            $this->taxonomy->syncHashtags($idea->hashtags(), $request->input('hashtags'));

            return $idea;
        });

        return redirect()->route('ideas.show', $idea)->with('status', 'Idée enregistrée.');
    }

    public function show(ContentIdea $idea): View
    {
        $idea->load(['category', 'hashtags', 'video']);

        return view('ideas.show', ['idea' => $idea]);
    }

    public function edit(ContentIdea $idea): View
    {
        $idea->load(['category', 'hashtags']);

        return view('ideas.edit', $this->formData($idea));
    }

    public function update(ContentIdeaRequest $request, ContentIdea $idea): RedirectResponse
    {
        DB::transaction(function () use ($request, $idea): void {
            $idea->update($this->attributes($request));
            $this->taxonomy->syncHashtags($idea->hashtags(), $request->input('hashtags'));
        });

        return redirect()->route('ideas.show', $idea)->with('status', 'Modifications enregistrées.');
    }

    /** Suppression définitive ; une vidéo déjà créée depuis l'idée est conservée. */
    public function destroy(ContentIdea $idea): RedirectResponse
    {
        $idea->delete();

        return redirect()->route('ideas.index')->with('status', "L'idée « {$idea->title} » a été supprimée.");
    }

    /**
     * @return array<string, mixed>
     */
    private function attributes(ContentIdeaRequest $request): array
    {
        return [
            ...$request->ideaAttributes(),
            'category_id' => $this->taxonomy->resolveCategory($request->input('category')),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function formData(ContentIdea $idea): array
    {
        $statuses = IdeaStatus::selectable();

        if ($idea->isConverted()) {
            $statuses[] = IdeaStatus::Converted;
        }

        return [
            'idea' => $idea,
            'statuses' => $statuses,
            'priorities' => IdeaPriority::cases(),
            'platforms' => PlatformSlug::cases(),
            'categorySuggestions' => Category::query()->orderBy('name')->pluck('name'),
            'wordsPerMinute' => config('creatoros.ideas.words_per_minute'),
        ];
    }
}
