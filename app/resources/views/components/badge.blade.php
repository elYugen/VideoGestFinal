@props(['tone' => 'neutral'])

@php
    $tones = [
        'success' => 'bg-success/10 text-success ring-success/20',
        'warning' => 'bg-warning/10 text-warning ring-warning/20',
        'danger' => 'bg-danger/10 text-danger ring-danger/20',
        'accent' => 'bg-accent/10 text-accent ring-accent/20',
        'neutral' => 'bg-surface-raised text-ink-muted ring-line',
    ];
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1.5 whitespace-nowrap rounded-full px-2 py-0.5 text-xs font-medium ring-1 ring-inset '.($tones[$tone] ?? $tones['neutral'])]) }}>
    <span class="size-1.5 rounded-full bg-current"></span>
    {{ $slot }}
</span>
