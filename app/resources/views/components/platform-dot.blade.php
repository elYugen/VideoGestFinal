@props(['slug'])

@php
    $color = match ($slug instanceof \App\Enums\PlatformSlug ? $slug->value : $slug) {
        'youtube' => 'bg-youtube',
        'tiktok' => 'bg-tiktok',
        'instagram' => 'bg-instagram',
        default => 'bg-ink-subtle',
    };
@endphp

<span {{ $attributes->merge(['class' => "inline-block size-2 shrink-0 rounded-full {$color}"]) }}></span>
