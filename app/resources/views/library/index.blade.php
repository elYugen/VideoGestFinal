<x-layouts.app title="Bibliothèque">
    {{-- En-tête --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="text-[13px] font-medium text-ink-subtle">Contenus</p>
            <h1 class="mt-1 text-2xl font-semibold tracking-tight text-ink sm:text-[28px]">Bibliothèque</h1>
            <p class="numeric mt-1.5 text-sm text-ink-muted">
                {{ trans_choice(':count vidéo|:count vidéos', $videos->total()) }}{{ $showArchived ? ' archivée(s)' : '' }}
            </p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('library.trash') }}" class="btn-secondary">
                Corbeille
                @if ($trashCount > 0)
                    <span class="numeric rounded-md bg-surface-raised px-1.5 text-xs">{{ $trashCount }}</span>
                @endif
            </a>
            <a href="{{ route('library.create') }}" class="btn-primary">
                <x-icon name="plus" class="size-4" /> Nouvelle vidéo
            </a>
        </div>
    </div>

    <x-flash class="mt-6" />

    <div class="mt-6 grid gap-6 lg:grid-cols-[220px_1fr]">
        {{-- Dossiers --}}
        <aside class="space-y-1" x-data="{ creating: {{ $errors->has('name') ? 'true' : 'false' }} }">
            <div class="mb-2 flex items-center justify-between px-3">
                <p class="text-[11px] font-semibold uppercase tracking-[0.08em] text-ink-subtle">Dossiers</p>
                <button type="button" @click="creating = ! creating" class="text-ink-subtle hover:text-ink" title="Nouveau dossier" aria-label="Nouveau dossier">
                    <x-icon name="plus" class="size-4" />
                </button>
            </div>

            <form x-cloak x-show="creating" x-transition method="POST" action="{{ route('library.folders.store') }}" class="mb-3 space-y-2 rounded-xl border border-line bg-surface p-3">
                @csrf
                <input name="name" value="{{ old('name') }}" placeholder="Nom du dossier" required maxlength="150" class="field-control py-2">
                <select name="parent_id" class="field-control py-2">
                    <option value="">À la racine</option>
                    @foreach ($folders as $rootFolder)
                        <option value="{{ $rootFolder->id }}" @selected((int) old('parent_id') === $rootFolder->id)>Dans « {{ $rootFolder->name }} »</option>
                    @endforeach
                </select>
                @error('name') <p class="text-xs text-danger">{{ $message }}</p> @enderror
                <button type="submit" class="btn-primary w-full py-1.5">Créer</button>
            </form>

            @php($currentFolder = (int) ($filters['folder'] ?? 0))
            <a href="{{ route('library.index', array_filter(['archived' => $showArchived ? 1 : null])) }}"
                @class(['flex items-center gap-2.5 rounded-lg px-3 py-2 text-sm transition-colors', 'bg-surface-raised font-medium text-ink' => $currentFolder === 0, 'text-ink-muted hover:text-ink' => $currentFolder !== 0])>
                <x-icon name="film" class="size-4 text-ink-subtle" /> Toutes les vidéos
            </a>

            @foreach ($folders as $folder)
                @foreach ([$folder, ...$folder->children] as $item)
                    <div class="group relative" x-data="{ renaming: false }">
                        <a x-show="! renaming" href="{{ route('library.index', array_filter(['folder' => $item->id, 'archived' => $showArchived ? 1 : null])) }}"
                            @class([
                                'flex items-center gap-2.5 rounded-lg py-2 pr-16 text-sm transition-colors',
                                'pl-3' => $item->parent_id === null,
                                'pl-8' => $item->parent_id !== null,
                                'bg-surface-raised font-medium text-ink' => $currentFolder === $item->id,
                                'text-ink-muted hover:text-ink' => $currentFolder !== $item->id,
                            ])>
                            <svg class="size-4 shrink-0 text-ink-subtle" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path d="M3 7a2 2 0 0 1 2-2h4l2 2h8a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V7Z" stroke-linejoin="round" /></svg>
                            <span class="truncate">{{ $item->name }}</span>
                            @isset($item->videos_count)
                                <span class="numeric ml-auto text-xs text-ink-subtle">{{ $item->videos_count }}</span>
                            @endisset
                        </a>

                        <div x-show="! renaming" class="absolute inset-y-0 right-1 hidden items-center gap-0.5 group-hover:flex">
                            <button type="button" @click="renaming = true" class="grid size-6 place-items-center rounded text-ink-subtle hover:text-ink" title="Renommer" aria-label="Renommer">
                                <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 20h4L19 9l-4-4L4 16v4Z" stroke-linejoin="round" /></svg>
                            </button>
                            <form method="POST" action="{{ route('library.folders.destroy', $item) }}"
                                x-data @submit="if (! confirm('Supprimer ce dossier ? Ses sous-dossiers seront aussi supprimés. Les vidéos sont conservées.')) $event.preventDefault()">
                                @csrf @method('DELETE')
                                <button type="submit" class="grid size-6 place-items-center rounded text-ink-subtle hover:text-danger" title="Supprimer" aria-label="Supprimer">
                                    <x-icon name="x" class="size-3.5" />
                                </button>
                            </form>
                        </div>

                        <form x-cloak x-show="renaming" method="POST" action="{{ route('library.folders.update', $item) }}" class="flex gap-1.5 py-1">
                            @csrf @method('PUT')
                            <input type="hidden" name="parent_id" value="{{ $item->parent_id }}">
                            <input name="name" value="{{ $item->name }}" required maxlength="150" class="field-control px-2.5 py-1.5" @keydown.escape="renaming = false">
                            <button type="submit" class="btn-primary px-2.5 py-1.5" aria-label="Enregistrer"><x-icon name="check" class="size-4" /></button>
                        </form>
                    </div>
                @endforeach
            @endforeach
        </aside>

        <div class="min-w-0">
            {{-- Filtres --}}
            <form method="GET" action="{{ route('library.index') }}" x-data @change="$el.requestSubmit()"
                class="flex flex-col gap-2 rounded-2xl border border-line bg-surface p-3 xl:flex-row xl:items-center">
                @if ($currentFolder)
                    <input type="hidden" name="folder" value="{{ $currentFolder }}">
                @endif
                <label class="relative flex-1">
                    <span class="sr-only">Rechercher</span>
                    <svg class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-ink-subtle" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="7" /><path d="m20 20-3.5-3.5" stroke-linecap="round" /></svg>
                    <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Titre, description, script, notes…" class="field-control pl-9">
                </label>
                <div class="grid grid-cols-2 gap-2 sm:grid-cols-4 xl:flex">
                    <select name="status" class="field-control xl:w-36" aria-label="Statut">
                        <option value="">Tous statuts</option>
                        @foreach ($statuses as $status)
                            <option value="{{ $status->value }}" @selected(($filters['status'] ?? null) === $status->value)>{{ $status->label() }}</option>
                        @endforeach
                    </select>
                    <select name="category" class="field-control xl:w-40" aria-label="Catégorie">
                        <option value="">Toutes catégories</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected((int) ($filters['category'] ?? 0) === $category->id)>{{ $category->name }}</option>
                        @endforeach
                    </select>
                    <select name="platform" class="field-control xl:w-36" aria-label="Plateforme">
                        <option value="">Plateformes</option>
                        @foreach ($platforms as $platform)
                            <option value="{{ $platform->slug->value }}" @selected(($filters['platform'] ?? null) === $platform->slug->value)>{{ $platform->name }}</option>
                        @endforeach
                    </select>
                    <select name="sort" class="field-control xl:w-44" aria-label="Tri">
                        @foreach ($sorts as $key => $label)
                            <option value="{{ $key }}" @selected(($filters['sort'] ?? 'recent') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <label class="flex shrink-0 cursor-pointer items-center gap-2 px-2 text-sm text-ink-muted">
                    <input type="checkbox" name="archived" value="1" @checked($showArchived) class="size-4 accent-accent">
                    Archives
                </label>
                <noscript><button type="submit" class="btn-secondary">Filtrer</button></noscript>
            </form>

            {{-- Grille --}}
            @if ($videos->isEmpty())
                <div class="mt-4 rounded-2xl border border-dashed border-line-strong">
                    @if (array_filter($filters))
                        <x-empty-state icon="film" title="Aucune vidéo ne correspond" description="Essaie d'élargir ta recherche ou de retirer un filtre.">
                            <a href="{{ route('library.index') }}" class="btn-secondary mt-5">Réinitialiser les filtres</a>
                        </x-empty-state>
                    @else
                        <x-empty-state icon="film" title="Ta bibliothèque est vide" description="Ajoute une première vidéo : fichier, script, hashtags et déclinaisons par plateforme.">
                            <a href="{{ route('library.create') }}" class="btn-primary mt-5"><x-icon name="plus" class="size-4" /> Nouvelle vidéo</a>
                        </x-empty-state>
                    @endif
                </div>
            @else
                <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2 2xl:grid-cols-3">
                    @foreach ($videos as $video)
                        @include('library.partials.video-card', ['video' => $video])
                    @endforeach
                </div>

                @if ($videos->hasPages())
                    <nav class="mt-6 flex items-center justify-between text-sm" aria-label="Pagination">
                        <p class="numeric text-ink-subtle">{{ $videos->firstItem() }}–{{ $videos->lastItem() }} sur {{ $videos->total() }}</p>
                        <div class="flex gap-2">
                            @if (! $videos->onFirstPage())
                                <a href="{{ $videos->previousPageUrl() }}" class="btn-secondary py-1.5">Précédent</a>
                            @endif
                            @if ($videos->hasMorePages())
                                <a href="{{ $videos->nextPageUrl() }}" class="btn-secondary py-1.5">Suivant</a>
                            @endif
                        </div>
                    </nav>
                @endif
            @endif
        </div>
    </div>
</x-layouts.app>
