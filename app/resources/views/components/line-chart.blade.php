{{--
    Courbe Chart.js, ou un état vide si aucune valeur n'a été mesurée.
    $chart = ['labels' => [...], 'datasets' => [['label', 'color', 'data']]]
--}}
@props(['chart', 'xAxis' => 'day', 'empty' => 'Pas encore de données pour cette période.', 'height' => 'h-56'])

@if (($chart['datasets'] ?? []) === [])
    <div {{ $attributes->class(['relative', $height]) }}>
        <div class="absolute inset-0 flex flex-col justify-between py-2" aria-hidden="true">
            @for ($i = 0; $i < 5; $i++)
                <div class="border-t border-dashed border-line"></div>
            @endfor
        </div>
        <div class="relative flex h-full items-center justify-center px-4">
            <p class="rounded-lg bg-surface px-3 py-1.5 text-center text-[13px] text-ink-subtle">{{ $empty }}</p>
        </div>
    </div>
@else
    <div {{ $attributes->class(['relative', $height]) }}
        x-data="lineChart({ labels: @js($chart['labels']), datasets: @js($chart['datasets']), xAxis: @js($xAxis) })">
        <canvas x-ref="canvas" role="img" aria-label="Graphique"></canvas>
    </div>
@endif
