{{--
    Carte statistique. `value` à null = donnée indisponible : on affiche « — » et la raison,
    jamais un zéro inventé.
--}}
@props(['label', 'icon', 'value' => null, 'hint' => null, 'change' => null])

<div {{ $attributes->merge(['class' => 'group rounded-2xl border border-line bg-surface p-5 transition-colors duration-200 hover:border-line-strong']) }}>
    <div class="flex items-center justify-between">
        <span class="text-[13px] font-medium text-ink-muted">{{ $label }}</span>
        <span class="grid size-8 place-items-center rounded-lg bg-surface-raised text-ink-subtle transition-colors group-hover:text-ink-muted">
            <x-icon :name="$icon" class="size-4" />
        </span>
    </div>

    @if ($value === null)
        <p class="numeric mt-4 text-3xl font-semibold text-ink-subtle">—</p>
    @else
        <p class="numeric mt-4 text-3xl font-semibold tracking-tight text-ink">{{ $value }}</p>
    @endif

    @if ($change !== null || $hint)
        <p class="mt-1.5 flex flex-wrap items-center gap-x-1.5 text-xs text-ink-subtle">
            @if ($change !== null)
                <span @class(['numeric font-medium', 'text-success' => $change > 0, 'text-danger' => $change < 0])>
                    {{ $change > 0 ? '↑' : ($change < 0 ? '↓' : '→') }} {{ \App\Support\Format::number(abs($change), 1) }} %
                </span>
            @endif
            @if ($hint)
                <span>{{ $hint }}</span>
            @endif
        </p>
    @endif
</div>
