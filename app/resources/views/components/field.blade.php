{{-- Libellé + champ (slot) + aide + message d'erreur de validation. --}}
@props(['label', 'name', 'hint' => null, 'for' => null])

<div {{ $attributes->merge(['class' => 'flex flex-col gap-1.5']) }}>
    <label for="{{ $for ?? $name }}" class="text-[13px] font-medium text-ink-muted">{{ $label }}</label>
    {{ $slot }}
    @error($name)
        <p class="text-[13px] text-danger">{{ $message }}</p>
    @else
        @if ($hint)
            <p class="text-xs text-ink-subtle">{{ $hint }}</p>
        @endif
    @enderror
</div>
