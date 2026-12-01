@if (session('status'))
    <div x-data="{ open: true }" x-show="open" x-transition.opacity.duration.200ms role="status"
        {{ $attributes->merge(['class' => 'flex items-start gap-3 rounded-xl border border-success/25 bg-success/10 px-4 py-3 text-sm text-ink']) }}>
        <x-icon name="check" class="mt-0.5 size-4 text-success" />
        <p class="flex-1 leading-relaxed">{{ session('status') }}</p>
        <button type="button" @click="open = false" class="text-ink-subtle hover:text-ink" aria-label="Fermer">
            <x-icon name="x" class="size-4" />
        </button>
    </div>
@endif
