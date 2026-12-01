{{-- Carte vidéo de la grille. Attend : $video (avec thumbnail, categories, platforms.platform). --}}
<a href="{{ route('library.show', $video) }}"
    class="group flex flex-col overflow-hidden rounded-2xl border border-line bg-surface transition duration-200 hover:-translate-y-0.5 hover:border-line-strong hover:shadow-xl hover:shadow-black/20">
    <div class="relative aspect-video overflow-hidden bg-surface-raised">
        @if ($video->thumbnail)
            <img src="{{ route('library.media.show', $video->thumbnail) }}" alt="" loading="lazy"
                class="size-full object-cover transition duration-500 group-hover:scale-[1.03]">
        @else
            <div class="grid size-full place-items-center text-ink-subtle">
                <x-icon name="film" class="size-7" />
            </div>
        @endif

        @if ($video->duration_seconds)
            <span class="numeric absolute right-2 bottom-2 rounded-md bg-black/75 px-1.5 py-0.5 text-[11px] font-medium text-white backdrop-blur">
                {{ \App\Support\Format::duration($video->duration_seconds) }}
            </span>
        @endif
        @if ($video->archived_at)
            <span class="absolute top-2 left-2 rounded-md bg-black/75 px-1.5 py-0.5 text-[11px] font-medium text-white">Archivée</span>
        @endif
    </div>

    <div class="flex flex-1 flex-col gap-3 p-4">
        <div class="flex items-start justify-between gap-3">
            <h3 class="line-clamp-2 text-sm font-medium leading-snug text-ink">{{ $video->title }}</h3>
        </div>

        <div class="mt-auto flex items-center justify-between gap-2">
            <x-badge :tone="$video->production_status->tone()">{{ $video->production_status->label() }}</x-badge>
            <div class="flex items-center gap-1.5">
                @foreach ($video->platforms as $variant)
                    <x-platform-dot :slug="$variant->platform->slug" title="{{ $variant->platform->name }} — {{ $variant->status->label() }}" />
                @endforeach
            </div>
        </div>

        @if ($video->categories->isNotEmpty())
            <p class="truncate text-xs text-ink-subtle">{{ $video->categories->pluck('name')->join(' · ') }}</p>
        @endif
    </div>
</a>
