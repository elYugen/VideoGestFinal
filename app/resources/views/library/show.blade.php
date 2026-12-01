<x-layouts.app :title="$video->title">
    {{-- En-tête --}}
    <div class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
        <div class="min-w-0">
            <a href="{{ route('library.index') }}" class="text-[13px] font-medium text-ink-subtle hover:text-ink">← Bibliothèque</a>
            <h1 class="mt-1 text-2xl font-semibold tracking-tight text-ink sm:text-[28px]">{{ $video->title }}</h1>
            <div class="mt-2 flex flex-wrap items-center gap-2 text-[13px] text-ink-muted">
                <x-badge :tone="$video->production_status->tone()">{{ $video->production_status->label() }}</x-badge>
                @if ($video->archived_at)
                    <x-badge>Archivée</x-badge>
                @endif
                @if ($video->folder)
                    <span>· {{ $video->folder->name }}</span>
                @endif
                <span>· Ajoutée {{ $video->created_at->diffForHumans() }}</span>
            </div>
        </div>

        <div class="flex flex-wrap gap-2">
            <a href="{{ route('library.edit', $video) }}" class="btn-primary">Modifier</a>
            @if ($video->archived_at)
                <form method="POST" action="{{ route('library.unarchive', $video) }}">
                    @csrf @method('DELETE')
                    <button type="submit" class="btn-secondary">Désarchiver</button>
                </form>
            @else
                <form method="POST" action="{{ route('library.archive', $video) }}">
                    @csrf
                    <button type="submit" class="btn-secondary">Archiver</button>
                </form>
            @endif
            <form method="POST" action="{{ route('library.destroy', $video) }}"
                x-data @submit="if (! confirm('Placer cette vidéo dans la corbeille ?')) $event.preventDefault()">
                @csrf @method('DELETE')
                <button type="submit" class="btn-danger">Supprimer</button>
            </form>
        </div>
    </div>

    <x-flash class="mt-6" />

    <div class="mt-6 grid gap-6 xl:grid-cols-[1fr_360px]">
        <div class="min-w-0 space-y-6">
            {{-- Lecteur --}}
            <div class="overflow-hidden rounded-2xl border border-line bg-black">
                @if ($video->sourceFile)
                    <video controls playsinline preload="metadata" class="aspect-video w-full"
                        @if ($video->thumbnail) poster="{{ route('library.media.show', $video->thumbnail) }}" @endif>
                        <source src="{{ route('library.media.show', $video->sourceFile) }}" type="{{ $video->sourceFile->mime_type }}">
                        Ton navigateur ne peut pas lire ce format.
                    </video>
                @elseif ($video->thumbnail)
                    <img src="{{ route('library.media.show', $video->thumbnail) }}" alt="" class="aspect-video w-full object-cover opacity-60">
                @else
                    <div class="grid aspect-video place-items-center bg-surface-raised">
                        <x-empty-state icon="film" title="Aucun fichier vidéo" description="Ajoute le fichier depuis « Modifier » pour le prévisualiser ici." />
                    </div>
                @endif
            </div>

            @if ($video->description)
                <x-card title="Description" icon="message">
                    <p class="whitespace-pre-line text-sm leading-relaxed text-ink-muted">{{ $video->description }}</p>
                </x-card>
            @endif

            <x-card title="Script" icon="bulb">
                @if ($video->script)
                    <x-slot:actions>
                        <a href="{{ route('shooting.video', $video) }}" class="text-[13px] font-medium text-accent hover:underline">Ouvrir au prompteur →</a>
                    </x-slot:actions>
                    <div class="max-h-[560px] overflow-y-auto whitespace-pre-line text-[15px] leading-7 text-ink">{{ $video->script }}</div>
                @else
                    <p class="text-sm text-ink-subtle">Pas encore de script. <a href="{{ route('library.edit', $video) }}" class="text-accent hover:underline">En écrire un</a></p>
                @endif
            </x-card>

            {{-- Déclinaisons par plateforme --}}
            <section id="plateformes" class="scroll-mt-6">
                <div class="mb-3 flex items-center justify-between">
                    <h2 class="text-sm font-semibold text-ink">Plateformes prévues</h2>
                    <p class="text-xs text-ink-subtle">La date est un rappel : la publication reste manuelle.</p>
                </div>

                <div class="space-y-3">
                    @foreach ($video->platforms as $variant)
                        <div class="rounded-2xl border border-line bg-surface"
                            x-data="{ editing: {{ old('form_key') === 'variant-'.$variant->id ? 'true' : 'false' }} }">
                            <div class="flex flex-wrap items-center gap-3 p-4">
                                <x-platform-dot :slug="$variant->platform->slug" class="size-2.5" />
                                <p class="text-sm font-semibold text-ink">{{ $variant->platform->name }}</p>
                                <x-badge :tone="$variant->status->tone()">{{ $variant->status->label() }}</x-badge>
                                @if ($variant->scheduled_at)
                                    <span class="numeric text-[13px] text-ink-muted">{{ $variant->scheduled_at->translatedFormat('j M Y · H:i') }}</span>
                                @endif
                                @if ($variant->publication?->permalink)
                                    <a href="{{ $variant->publication->permalink }}" target="_blank" rel="noopener noreferrer" class="text-[13px] font-medium text-accent hover:underline">Voir la publication ↗</a>
                                @endif
                                <button type="button" @click="editing = ! editing" class="btn-secondary ml-auto py-1.5" x-text="editing ? 'Fermer' : 'Modifier'">Modifier</button>
                            </div>

                            <div x-show="! editing" class="border-t border-line px-4 py-3 text-[13px] text-ink-muted">
                                <p class="line-clamp-2">{{ $variant->effectiveDescription() ?: 'Aucune description.' }}</p>
                                @if ($variant->hashtags->isNotEmpty())
                                    <p class="mt-1.5 truncate text-accent">{{ \App\Services\Library\LibraryTaxonomy::hashtagsToText($variant->hashtags) }}</p>
                                @endif
                            </div>

                            <div x-cloak x-show="editing" x-transition class="border-t border-line p-4">
                                <form method="POST" action="{{ route('library.variants.update', $variant) }}">
                                    @csrf @method('PUT')
                                    @include('library.partials.variant-fields', ['variant' => $variant])
                                    <div class="mt-4 flex justify-between gap-2">
                                        <button type="submit" form="delete-variant-{{ $variant->id }}" class="text-[13px] font-medium text-ink-subtle hover:text-danger">Retirer cette plateforme</button>
                                        <button type="submit" class="btn-primary">Enregistrer</button>
                                    </div>
                                </form>
                                <form id="delete-variant-{{ $variant->id }}" method="POST" action="{{ route('library.variants.destroy', $variant) }}"
                                    x-data @submit="if (! confirm('Retirer {{ $variant->platform->name }} de cette vidéo ?')) $event.preventDefault()">
                                    @csrf @method('DELETE')
                                </form>
                            </div>
                        </div>
                    @endforeach

                    @if ($availablePlatforms->isNotEmpty())
                        <div class="rounded-2xl border border-dashed border-line-strong" x-data="{ adding: {{ old('form_key') === 'variant-new' ? 'true' : 'false' }} }">
                            <button type="button" x-show="! adding" @click="adding = true" class="flex w-full items-center justify-center gap-2 p-4 text-sm font-medium text-ink-muted hover:text-ink">
                                <x-icon name="plus" class="size-4" /> Prévoir sur une plateforme
                            </button>
                            <form x-cloak x-show="adding" method="POST" action="{{ route('library.variants.store', $video) }}" class="space-y-4 p-4">
                                @csrf
                                <label class="flex flex-col gap-1.5">
                                    <span class="text-[13px] font-medium text-ink-muted">Plateforme</span>
                                    <select name="social_platform_id" class="field-control" required>
                                        @foreach ($availablePlatforms as $platform)
                                            <option value="{{ $platform->id }}" @selected((int) old('social_platform_id') === $platform->id)>{{ $platform->name }}</option>
                                        @endforeach
                                    </select>
                                    @if (old('form_key') === 'variant-new')
                                        @error('social_platform_id') <span class="text-[13px] text-danger">{{ $message }}</span> @enderror
                                    @endif
                                </label>
                                @include('library.partials.variant-fields', ['variant' => null])
                                <div class="flex justify-end gap-2">
                                    <button type="button" @click="adding = false" class="btn-secondary">Annuler</button>
                                    <button type="submit" class="btn-primary">Ajouter</button>
                                </div>
                            </form>
                        </div>
                    @endif
                </div>
            </section>
        </div>

        {{-- Colonne d'informations --}}
        <aside class="space-y-6">
            <x-card title="Détails" icon="sliders">
                <dl class="space-y-3 text-[13px]">
                    <div class="flex justify-between gap-4">
                        <dt class="text-ink-subtle">Durée</dt>
                        <dd class="numeric font-medium text-ink">{{ \App\Support\Format::duration($video->duration_seconds) ?? '—' }}</dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-ink-subtle">Tournée le</dt>
                        <dd class="font-medium text-ink">{{ $video->recorded_at?->translatedFormat('j F Y') ?? '—' }}</dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-ink-subtle">Catégories</dt>
                        <dd class="text-right font-medium text-ink">{{ $video->categories->pluck('name')->join(', ') ?: '—' }}</dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-ink-subtle">Tags</dt>
                        <dd class="text-right font-medium text-ink">{{ $video->tags->pluck('name')->join(', ') ?: '—' }}</dd>
                    </div>
                    @if ($video->contentIdea)
                        <div class="flex justify-between gap-4">
                            <dt class="text-ink-subtle">Idée d'origine</dt>
                            <dd class="text-right font-medium text-ink">{{ $video->contentIdea->title }}</dd>
                        </div>
                    @endif
                </dl>
                @if ($video->hashtags->isNotEmpty())
                    <p class="mt-4 border-t border-line pt-4 text-[13px] leading-relaxed text-accent">{{ \App\Services\Library\LibraryTaxonomy::hashtagsToText($video->hashtags) }}</p>
                @endif
            </x-card>

            @if ($video->sourceFile)
                <x-card title="Fichier" icon="film">
                    <p class="truncate text-sm font-medium text-ink" title="{{ $video->sourceFile->original_name }}">{{ $video->sourceFile->original_name }}</p>
                    <p class="numeric mt-1 text-xs text-ink-subtle">{{ \Illuminate\Support\Number::fileSize($video->sourceFile->size_bytes, 1) }} · {{ $video->sourceFile->mime_type }}</p>
                    <a href="{{ route('library.media.show', ['mediaFile' => $video->sourceFile, 'download' => 1]) }}" class="btn-secondary mt-4 w-full">Télécharger l'original</a>
                </x-card>
            @endif

            @if ($video->notes)
                <x-card title="Notes" icon="message">
                    <p class="whitespace-pre-line text-[13px] leading-relaxed text-ink-muted">{{ $video->notes }}</p>
                </x-card>
            @endif
        </aside>
    </div>
</x-layouts.app>
