@props(['title' => null, 'icon' => null])

<section {{ $attributes->merge(['class' => 'rounded-2xl border border-line bg-surface']) }}>
    @if ($title || isset($actions))
        <header class="flex items-center justify-between gap-4 px-5 pt-5">
            <h2 class="flex items-center gap-2 text-sm font-semibold text-ink">
                @if ($icon)
                    <x-icon :name="$icon" class="size-4 text-ink-subtle" />
                @endif
                {{ $title }}
            </h2>
            {{ $actions ?? '' }}
        </header>
    @endif
    <div class="p-5">
        {{ $slot }}
    </div>
</section>
