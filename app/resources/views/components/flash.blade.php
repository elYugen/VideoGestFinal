{{-- Messages de session : `status` (succès) et `error` (échec à signaler). --}}
@foreach (['status' => ['check', 'border-success/25 bg-success/10', 'text-success'], 'error' => ['alert', 'border-danger/30 bg-danger/10', 'text-danger']] as $key => [$icon, $tone, $iconTone])
    @if (session($key))
        <div x-data="{ open: true }" x-show="open" x-transition.opacity.duration.200ms role="{{ $key === 'error' ? 'alert' : 'status' }}"
            {{ $attributes->merge(['class' => "flex items-start gap-3 rounded-xl border px-4 py-3 text-sm text-ink {$tone}"]) }}>
            <x-icon :name="$icon" class="mt-0.5 size-4 {{ $iconTone }}" />
            <p class="flex-1 leading-relaxed">{{ session($key) }}</p>
            <button type="button" @click="open = false" class="text-ink-subtle hover:text-ink" aria-label="Fermer">
                <x-icon name="x" class="size-4" />
            </button>
        </div>
    @endif
@endforeach
