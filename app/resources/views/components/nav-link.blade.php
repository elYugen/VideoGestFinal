@props(['href' => null, 'icon', 'active' => false])

@if ($href)
    <a href="{{ $href }}" @if ($active) aria-current="page" @endif
        {{ $attributes->class([
            'group relative flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium transition-colors duration-150',
            'bg-surface-raised text-ink' => $active,
            'text-ink-muted hover:bg-surface-raised/60 hover:text-ink' => ! $active,
        ]) }}>
        @if ($active)
            <span class="absolute inset-y-2 -left-3 w-[3px] rounded-r-full bg-accent"></span>
        @endif
        <x-icon :name="$icon" :class="$active ? 'size-[18px] text-accent' : 'size-[18px] text-ink-subtle group-hover:text-ink-muted'" />
        <span>{{ $slot }}</span>
    </a>
@else
    <span class="flex cursor-default items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium text-ink-subtle" title="Module à venir">
        <x-icon :name="$icon" class="size-[18px]" />
        <span class="flex-1">{{ $slot }}</span>
        <span class="rounded-md border border-line px-1.5 py-px text-[10px] font-medium uppercase tracking-wider">Bientôt</span>
    </span>
@endif
