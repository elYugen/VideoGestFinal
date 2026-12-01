@props(['icon', 'title', 'description' => null])

<div {{ $attributes->merge(['class' => 'flex flex-col items-center justify-center px-4 py-10 text-center']) }}>
    <span class="grid size-11 place-items-center rounded-xl border border-line bg-surface-raised text-ink-subtle">
        <x-icon :name="$icon" class="size-5" />
    </span>
    <p class="mt-4 text-sm font-medium text-ink">{{ $title }}</p>
    @if ($description)
        <p class="mt-1 max-w-xs text-[13px] leading-relaxed text-ink-muted">{{ $description }}</p>
    @endif
    {{ $slot }}
</div>
