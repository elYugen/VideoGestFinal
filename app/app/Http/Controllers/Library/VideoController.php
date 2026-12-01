<?php

namespace App\Http\Controllers\Library;

use App\Enums\MediaRole;
use App\Enums\ProductionStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Library\VideoIndexRequest;
use App\Http\Requests\Library\VideoRequest;
use App\Models\Category;
use App\Models\Folder;
use App\Models\SocialPlatform;
use App\Models\Tag;
use App\Models\Video;
use App\Services\Library\LibraryTaxonomy;
use App\Services\Library\MediaStorage;
use App\Services\Library\UploadLimits;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class VideoController extends Controller
{
    public function __construct(
        private readonly MediaStorage $mediaStorage,
        private readonly LibraryTaxonomy $taxonomy,
    ) {}

    public function index(VideoIndexRequest $request): View
    {
        $filters = $request->validated();
        $showArchived = (bool) ($filters['archived'] ?? false);

        $videos = Video::query()
            ->with(['thumbnail', 'categories:id,name', 'platforms.platform:id,slug,name'])
            ->when($showArchived, fn ($query) => $query->whereNotNull('archived_at'), fn ($query) => $query->whereNull('archived_at'))
            ->when($filters['q'] ?? null, function ($query, string $search): void {
                $query->where(function ($query) use ($search): void {
                    $like = '%'.addcslashes($search, '%_\\').'%';
                    $query->where('title', 'like', $like)
                        ->orWhere('description', 'like', $like)
                        ->orWhere('script', 'like', $like)
                        ->orWhere('notes', 'like', $like);
                });
            })
            ->when($filters['folder'] ?? null, fn ($query, $folderId) => $query->where('folder_id', $folderId))
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('production_status', $status))
            ->when($filters['category'] ?? null, fn ($query, $categoryId) => $query->whereHas('categories', fn ($query) => $query->whereKey($categoryId)))
            ->when($filters['platform'] ?? null, fn ($query, $slug) => $query->whereHas('platforms.platform', fn ($query) => $query->where('slug', $slug)))
            ->tap(fn ($query) => match ($filters['sort'] ?? 'recent') {
                'title' => $query->orderBy('title'),
                'recorded' => $query->orderByDesc('recorded_at')->orderByDesc('id'),
                'duration' => $query->orderByDesc('duration_seconds')->orderByDesc('id'),
                default => $query->latest()->orderByDesc('id'),
            })
            ->paginate(config('creatoros.library.per_page'))
            ->withQueryString();

        return view('library.index', [
            'videos' => $videos,
            'filters' => $filters,
            'showArchived' => $showArchived,
            'folders' => Folder::query()
                ->whereNull('parent_id')
                ->with(['children' => fn ($query) => $query->withCount('videos')->orderBy('name')])
                ->withCount('videos')
                ->orderBy('position')
                ->orderBy('name')
                ->get(),
            'categories' => Category::query()->orderBy('name')->get(['id', 'name']),
            'platforms' => SocialPlatform::query()->orderBy('id')->get(['id', 'slug', 'name']),
            'statuses' => ProductionStatus::cases(),
            'sorts' => VideoIndexRequest::SORTS,
            'trashCount' => Video::onlyTrashed()->count(),
        ]);
    }

    public function create(): View
    {
        return view('library.create', $this->formData(new Video(['production_status' => ProductionStatus::Idea])));
    }

    public function store(VideoRequest $request): RedirectResponse
    {
        $video = DB::transaction(function () use ($request): Video {
            $video = Video::query()->create($request->videoAttributes());
            $this->syncTaxonomy($video, $request);
            $this->storeFiles($video, $request);

            return $video;
        });

        return redirect()->route('library.show', $video)->with('status', 'Vidéo ajoutée à la bibliothèque.');
    }

    public function show(Video $video): View
    {
        $video->load([
            'folder', 'categories', 'tags', 'hashtags', 'sourceFile', 'thumbnail', 'contentIdea',
            'platforms' => fn ($query) => $query->with(['platform', 'hashtags', 'publication'])->orderBy('social_platform_id'),
        ]);

        return view('library.show', [
            'video' => $video,
            'availablePlatforms' => SocialPlatform::query()
                ->whereNotIn('id', $video->platforms->pluck('social_platform_id'))
                ->orderBy('id')
                ->get(),
        ]);
    }

    public function edit(Video $video): View
    {
        $video->load(['categories', 'tags', 'hashtags', 'sourceFile', 'thumbnail']);

        return view('library.edit', $this->formData($video));
    }

    public function update(VideoRequest $request, Video $video): RedirectResponse
    {
        DB::transaction(function () use ($request, $video): void {
            $video->update($request->videoAttributes());
            $this->syncTaxonomy($video, $request);

            if ($request->boolean('remove_thumbnail') && ! $request->hasFile('thumbnail') && $video->thumbnail) {
                $this->mediaStorage->delete($video->thumbnail);
            }

            $this->storeFiles($video, $request);
        });

        return redirect()->route('library.show', $video)->with('status', 'Modifications enregistrées.');
    }

    /** Envoi dans la corbeille (suppression réversible). */
    public function destroy(Video $video): RedirectResponse
    {
        $video->delete();

        return redirect()->route('library.index')->with('status', "« {$video->title} » a été placée dans la corbeille.");
    }

    /**
     * @return array<string, mixed>
     */
    private function formData(Video $video): array
    {
        $library = config('creatoros.library');

        return [
            'video' => $video,
            'folders' => Folder::query()->with('parent')->orderBy('name')->get(),
            'statuses' => ProductionStatus::cases(),
            'categorySuggestions' => Category::query()->orderBy('name')->pluck('name'),
            'tagSuggestions' => Tag::query()->orderBy('name')->pluck('name'),
            'maxVideoSize' => UploadLimits::humanReadable($library['max_video_mb']),
            'maxVideoBytes' => UploadLimits::effectiveBytes($library['max_video_mb']),
            'videoMimetypes' => $library['video_mimetypes'],
        ];
    }

    private function syncTaxonomy(Video $video, VideoRequest $request): void
    {
        $this->taxonomy->syncCategories($video->categories(), $request->input('categories'));
        $this->taxonomy->syncTags($video->tags(), $request->input('tags'));
        $this->taxonomy->syncHashtags($video->hashtags(), $request->input('hashtags'));
    }

    private function storeFiles(Video $video, VideoRequest $request): void
    {
        if ($request->hasFile('video_file')) {
            $this->mediaStorage->store($video, $request->file('video_file'), MediaRole::Source);
        }

        if ($request->hasFile('thumbnail')) {
            $this->mediaStorage->store($video, $request->file('thumbnail'), MediaRole::Thumbnail);
        }
    }
}
