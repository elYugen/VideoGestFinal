{{-- Ligne de la liste « Tournage ». Attend : $title, $meta, $script, $thumbnail (MediaFile|null), $prompterUrl, $detailUrl. --}}
@php
    $words = \App\Support\ScriptBlocks::spokenWordCount($script);
    $seconds = $words > 0 ? (int) ceil($words / $wordsPerMinute * 60) : null;
@endphp

<div class="flex items-center gap-4 border-b border-line py-3.5 first:pt-0 last:border-0 last:pb-0">
    <div class="hidden aspect-video w-24 shrink-0 overflow-hidden rounded-lg bg-surface-raised sm:block">
        @if ($thumbnail)
            <img src="{{ route('library.media.show', $thumbnail) }}" alt="" class="size-full object-cover">
        @else
            <div class="grid size-full place-items-center text-ink-subtle"><x-icon name="bulb" class="size-5" /></div>
        @endif
    </div>
    <div class="min-w-0 flex-1">
        <a href="{{ $detailUrl }}" class="block truncate text-sm font-medium text-ink hover:text-accent">{{ $title }}</a>
        <p class="numeric mt-0.5 text-xs text-ink-subtle">
            {{ $meta }} · {{ trans_choice(':count mot|:count mots', $words) }}@if ($seconds) · ≈ {{ \App\Support\Format::duration($seconds) }}@endif
        </p>
    </div>
    <a href="{{ $prompterUrl }}" class="btn-primary shrink-0 py-1.5">
        <svg class="size-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M8 5.5v13a1 1 0 0 0 1.5.9l10.5-6.5a1 1 0 0 0 0-1.8L9.5 4.6A1 1 0 0 0 8 5.5Z"/></svg>
        Prompteur
    </a>
</div>
