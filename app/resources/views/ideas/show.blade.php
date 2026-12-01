<x-layouts.app :title="$idea->title">
    <div class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
        <div class="min-w-0">
            <a href="{{ route('ideas.index') }}" class="text-[13px] font-medium text-ink-subtle hover:text-ink">← Idées & scripts</a>
            <h1 class="mt-1 text-2xl font-semibold tracking-tight text-ink sm:text-[28px]">{{ $idea->title }}</h1>
            <div class="mt-2 flex flex-wrap items-center gap-2 text-[13px] text-ink-muted">
                <x-badge :tone="$idea->status->tone()">{{ $idea->status->label() }}</x-badge>
                <x-badge :tone="$idea->priority->tone()">Priorité {{ mb_strtolower($idea->priority->label()) }}</x-badge>
                @if ($idea->category)
                    <span>· {{ $idea->category->name }}</span>
                @endif
                <span>· Modifiée {{ $idea->updated_at->diffForHumans() }}</span>
            </div>
        </div>

        <div class="flex flex-wrap gap-2">
            @if ($idea->video)
                <a href="{{ route('library.show', $idea->video) }}" class="btn-primary"><x-icon name="film" class="size-4" /> Voir la vidéo</a>
            @else
                <form method="POST" action="{{ route('ideas.convert', $idea) }}"
                    x-data @submit="if (! confirm('Créer une vidéo dans la bibliothèque à partir de cette idée ?')) $event.preventDefault()">
                    @csrf
                    <button type="submit" class="btn-primary"><x-icon name="film" class="size-4" /> Transformer en vidéo</button>
                </form>
            @endif
            <a href="{{ route('ideas.edit', $idea) }}" class="btn-secondary">Modifier</a>
            <form method="POST" action="{{ route('ideas.destroy', $idea) }}" x-data
                data-confirm="{{ $idea->video ? 'Supprimer définitivement cette idée ? La vidéo créée à partir d’elle est conservée.' : 'Supprimer définitivement cette idée ?' }}"
                @submit="if (! confirm($el.dataset.confirm)) $event.preventDefault()">
                @csrf @method('DELETE')
                <button type="submit" class="btn-danger">Supprimer</button>
            </form>
        </div>
    </div>

    <x-flash class="mt-6" />

    <div class="mt-6 grid gap-6 xl:grid-cols-[1fr_340px]">
        <div class="min-w-0 space-y-6">
            @if ($idea->hook)
                <div class="rounded-2xl border border-accent/30 bg-accent-soft px-5 py-4">
                    <p class="text-[11px] font-semibold uppercase tracking-[0.08em] text-accent">Accroche</p>
                    <p class="mt-1.5 text-lg font-medium leading-snug text-ink">« {{ $idea->hook }} »</p>
                </div>
            @endif

            <x-card title="Script" icon="bulb">
                @if ($idea->script)
                    <x-slot:actions>
                        <p class="numeric text-xs text-ink-subtle" title="Estimation à {{ config('creatoros.ideas.words_per_minute') }} mots par minute">
                            {{ trans_choice(':count mot|:count mots', $idea->scriptWordCount()) }} · ≈ {{ \App\Support\Format::duration($idea->estimatedSpeakingSeconds()) }} à l'oral
                            · <a href="{{ route('shooting.idea', $idea) }}" class="font-medium text-accent hover:underline">Prompteur →</a>
                        </p>
                    </x-slot:actions>
                    <div class="max-h-[640px] overflow-y-auto whitespace-pre-line text-[15px] leading-7 text-ink">{{ $idea->script }}</div>
                @else
                    <p class="text-sm text-ink-subtle">Pas encore de script. <a href="{{ route('ideas.edit', $idea) }}" class="text-accent hover:underline">En écrire un</a></p>
                @endif
            </x-card>

            @if ($idea->description)
                <x-card title="Description" icon="message">
                    <p class="whitespace-pre-line text-sm leading-relaxed text-ink-muted">{{ $idea->description }}</p>
                </x-card>
            @endif
        </div>

        <aside class="space-y-6">
            <x-card title="Plateformes visées" icon="share">
                @forelse ($idea->targetPlatformSlugs() as $slug)
                    <p class="flex items-center gap-2.5 py-1 text-sm text-ink"><x-platform-dot :slug="$slug" class="size-2.5" /> {{ $slug->label() }}</p>
                @empty
                    <p class="text-sm text-ink-subtle">Aucune pour l'instant.</p>
                @endforelse
                @if ($idea->hashtags->isNotEmpty())
                    <p class="mt-4 border-t border-line pt-4 text-[13px] leading-relaxed text-accent">{{ \App\Services\Library\LibraryTaxonomy::hashtagsToText($idea->hashtags) }}</p>
                @endif
            </x-card>

            @if ($idea->title_options)
                <x-card title="Titres alternatifs" icon="sliders">
                    <ul class="space-y-2 text-sm text-ink">
                        @foreach ($idea->title_options as $option)
                            <li class="rounded-lg bg-canvas px-3 py-2">{{ $option }}</li>
                        @endforeach
                    </ul>
                </x-card>
            @endif

            @if ($idea->notes)
                <x-card title="Notes" icon="message">
                    <p class="whitespace-pre-line text-[13px] leading-relaxed text-ink-muted">{{ $idea->notes }}</p>
                </x-card>
            @endif

            @unless ($idea->video)
                <p class="px-1 text-xs leading-relaxed text-ink-subtle">
                    « Transformer en vidéo » crée une fiche dans la bibliothèque avec le script, la catégorie, les hashtags
                    et une déclinaison « À préparer » par plateforme visée. Rien n'est publié.
                </p>
            @endunless
        </aside>
    </div>
</x-layouts.app>
