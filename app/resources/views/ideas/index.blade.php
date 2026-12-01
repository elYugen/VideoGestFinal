<x-layouts.app title="Idées & scripts">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="text-[13px] font-medium text-ink-subtle">Contenus</p>
            <h1 class="mt-1 text-2xl font-semibold tracking-tight text-ink sm:text-[28px]">Idées & scripts</h1>
            <p class="numeric mt-1.5 text-sm text-ink-muted">{{ trans_choice(':count idée|:count idées', $ideas->total()) }}</p>
        </div>
        <a href="{{ route('ideas.create') }}" class="btn-primary self-start sm:self-auto">
            <x-icon name="plus" class="size-4" /> Nouvelle idée
        </a>
    </div>

    <x-flash class="mt-6" />

    {{-- Onglets --}}
    <nav class="mt-6 flex gap-1 overflow-x-auto border-b border-line" aria-label="Vues">
        @foreach ($views as $key => $label)
            <a href="{{ route('ideas.index', array_filter([...$filters, 'view' => $key === 'actives' ? null : $key])) }}"
                @class([
                    '-mb-px shrink-0 border-b-2 px-3 py-2.5 text-sm font-medium transition-colors',
                    'border-accent text-ink' => $currentView === $key,
                    'border-transparent text-ink-muted hover:text-ink' => $currentView !== $key,
                ])>{{ $label }}</a>
        @endforeach
    </nav>

    {{-- Filtres --}}
    <form method="GET" action="{{ route('ideas.index') }}" x-data @change="$el.requestSubmit()"
        class="mt-4 flex flex-col gap-2 rounded-2xl border border-line bg-surface p-3 lg:flex-row lg:items-center">
        @if ($currentView !== 'actives')
            <input type="hidden" name="view" value="{{ $currentView }}">
        @endif
        <label class="relative flex-1">
            <span class="sr-only">Rechercher</span>
            <svg class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-ink-subtle" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="7" /><path d="m20 20-3.5-3.5" stroke-linecap="round" /></svg>
            <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Titre, accroche, script, notes…" class="field-control pl-9">
        </label>
        <div class="grid grid-cols-1 gap-2 sm:grid-cols-3 lg:flex">
            <select name="category" class="field-control lg:w-40" aria-label="Catégorie">
                <option value="">Toutes catégories</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected((int) ($filters['category'] ?? 0) === $category->id)>{{ $category->name }}</option>
                @endforeach
            </select>
            <select name="platform" class="field-control lg:w-36" aria-label="Plateforme">
                <option value="">Plateformes</option>
                @foreach ($platforms as $platform)
                    <option value="{{ $platform->value }}" @selected(($filters['platform'] ?? null) === $platform->value)>{{ $platform->label() }}</option>
                @endforeach
            </select>
            <select name="sort" class="field-control lg:w-48" aria-label="Tri">
                @foreach ($sorts as $key => $label)
                    <option value="{{ $key }}" @selected(($filters['sort'] ?? 'priority') === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <noscript><button type="submit" class="btn-secondary">Filtrer</button></noscript>
    </form>

    @if ($ideas->isEmpty())
        <div class="mt-4 rounded-2xl border border-dashed border-line-strong">
            @if (array_filter(\Illuminate\Support\Arr::except($filters, ['view', 'sort'])))
                <x-empty-state icon="bulb" title="Aucune idée ne correspond" description="Essaie d'élargir ta recherche ou de retirer un filtre.">
                    <a href="{{ route('ideas.index', array_filter(['view' => $currentView === 'actives' ? null : $currentView])) }}" class="btn-secondary mt-5">Réinitialiser les filtres</a>
                </x-empty-state>
            @elseif ($currentView === 'actives')
                <x-empty-state icon="bulb" title="Aucune idée en cours" description="Note une idée dès qu'elle arrive : accroche, script, plateformes visées. Tu la transformeras en vidéo quand elle sera prête.">
                    <a href="{{ route('ideas.create') }}" class="btn-primary mt-5"><x-icon name="plus" class="size-4" /> Nouvelle idée</a>
                </x-empty-state>
            @else
                <x-empty-state icon="bulb" title="Rien ici pour l'instant" />
            @endif
        </div>
    @else
        <div class="mt-4 grid grid-cols-1 gap-4 md:grid-cols-2 2xl:grid-cols-3">
            @foreach ($ideas as $idea)
                @include('ideas.partials.idea-card', ['idea' => $idea])
            @endforeach
        </div>

        @if ($ideas->hasPages())
            <nav class="mt-6 flex items-center justify-between text-sm" aria-label="Pagination">
                <p class="numeric text-ink-subtle">{{ $ideas->firstItem() }}–{{ $ideas->lastItem() }} sur {{ $ideas->total() }}</p>
                <div class="flex gap-2">
                    @if (! $ideas->onFirstPage())
                        <a href="{{ $ideas->previousPageUrl() }}" class="btn-secondary py-1.5">Précédent</a>
                    @endif
                    @if ($ideas->hasMorePages())
                        <a href="{{ $ideas->nextPageUrl() }}" class="btn-secondary py-1.5">Suivant</a>
                    @endif
                </div>
            </nav>
        @endif
    @endif
</x-layouts.app>
