{{-- Carte d'une idée dans la liste. Attend : $idea (avec category et video chargés). --}}
<a href="{{ route('ideas.show', $idea) }}"
    class="group flex flex-col rounded-2xl border border-line bg-surface p-5 transition-colors hover:border-line-strong">
    <div class="flex items-center gap-2">
        <x-badge :tone="$idea->status->tone()">{{ $idea->status->label() }}</x-badge>
        @if ($idea->priority === \App\Enums\IdeaPriority::High)
            <x-badge tone="danger">Priorité haute</x-badge>
        @endif
        <div class="ml-auto flex items-center gap-1.5">
            @foreach ($idea->targetPlatformSlugs() as $slug)
                <x-platform-dot :slug="$slug" title="{{ $slug->label() }}" />
            @endforeach
        </div>
    </div>

    <h3 class="mt-3 line-clamp-2 font-semibold text-ink group-hover:text-accent">{{ $idea->title }}</h3>
    @if ($idea->hook)
        <p class="mt-1.5 line-clamp-2 text-[13px] italic leading-relaxed text-ink-muted">« {{ $idea->hook }} »</p>
    @endif

    <div class="mt-auto flex items-center gap-3 pt-4 text-xs text-ink-subtle">
        @if ($idea->category)
            <span class="truncate">{{ $idea->category->name }}</span>
        @endif
        @if ($seconds = $idea->estimatedSpeakingSeconds())
            <span class="numeric shrink-0" title="Estimation de lecture à voix haute">≈ {{ \App\Support\Format::duration($seconds) }}</span>
        @else
            <span class="shrink-0">Pas de script</span>
        @endif
        <span class="ml-auto shrink-0">{{ $idea->updated_at->diffForHumans() }}</span>
    </div>
</a>
