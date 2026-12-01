{{-- Ligne de publication (tableau de bord). Attend : $publication (statistic, account.platform, videoPlatform.video), $meta. --}}
<a href="{{ route('analytics.publication', $publication) }}" class="flex items-center gap-3 border-b border-line py-3 first:pt-0 last:border-0 last:pb-0 hover:text-accent">
    <x-platform-dot :slug="$publication->account->platform->slug" class="size-2.5" />
    <div class="min-w-0 flex-1">
        <p class="truncate text-sm font-medium text-ink">{{ $publication->videoPlatform?->video?->title ?? $publication->title ?? 'Sans titre' }}</p>
        <p class="text-xs text-ink-subtle">{{ $publication->account->platform->name }} · {{ $meta }}</p>
    </div>
    <p class="numeric shrink-0 text-right text-sm font-semibold text-ink">
        {{ \App\Support\Format::number($publication->statistic?->views) }}
        <span class="block text-[11px] font-normal text-ink-subtle">vues</span>
    </p>
</a>
