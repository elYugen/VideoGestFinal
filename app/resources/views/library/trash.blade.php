<x-layouts.app title="Corbeille">
    <div>
        <a href="{{ route('library.index') }}" class="text-[13px] font-medium text-ink-subtle hover:text-ink">← Bibliothèque</a>
        <h1 class="mt-1 text-2xl font-semibold tracking-tight text-ink sm:text-[28px]">Corbeille</h1>
        <p class="mt-1.5 text-sm text-ink-muted">Les vidéos supprimées restent ici jusqu'à leur suppression définitive, fichiers compris.</p>
    </div>

    <x-flash class="mt-6" />

    <x-card class="mt-6">
        @forelse ($videos as $video)
            <div class="flex flex-col gap-3 border-b border-line py-4 first:pt-0 last:border-0 last:pb-0 sm:flex-row sm:items-center">
                <div class="flex min-w-0 flex-1 items-center gap-4">
                    <div class="aspect-video w-24 shrink-0 overflow-hidden rounded-lg bg-surface-raised">
                        @if ($video->thumbnail)
                            <img src="{{ route('library.media.show', $video->thumbnail) }}" alt="" class="size-full object-cover opacity-70">
                        @endif
                    </div>
                    <div class="min-w-0">
                        <p class="truncate text-sm font-medium text-ink">{{ $video->title }}</p>
                        <p class="text-xs text-ink-subtle">Supprimée {{ $video->deleted_at->diffForHumans() }}</p>
                    </div>
                </div>
                <div class="flex gap-2">
                    <form method="POST" action="{{ route('library.restore', $video) }}">
                        @csrf
                        <button type="submit" class="btn-secondary py-1.5">Restaurer</button>
                    </form>
                    <form method="POST" action="{{ route('library.force-delete', $video) }}"
                        x-data @submit="if (! confirm('Supprimer définitivement cette vidéo et ses fichiers ? Cette action est irréversible.')) $event.preventDefault()">
                        @csrf @method('DELETE')
                        <button type="submit" class="btn-danger py-1.5">Supprimer définitivement</button>
                    </form>
                </div>
            </div>
        @empty
            <x-empty-state icon="check" title="La corbeille est vide" />
        @endforelse

        @if ($videos->hasPages())
            <div class="mt-5 flex justify-end gap-2 border-t border-line pt-4">
                @if (! $videos->onFirstPage())
                    <a href="{{ $videos->previousPageUrl() }}" class="btn-secondary py-1.5">Précédent</a>
                @endif
                @if ($videos->hasMorePages())
                    <a href="{{ $videos->nextPageUrl() }}" class="btn-secondary py-1.5">Suivant</a>
                @endif
            </div>
        @endif
    </x-card>
</x-layouts.app>
