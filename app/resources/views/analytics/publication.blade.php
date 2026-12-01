@php
    $format = \App\Support\Format::class;
    $statistic = $publication->statistic;
    $title = $publication->videoPlatform?->video?->title ?? $publication->title ?? 'Publication sans titre';
@endphp

<x-layouts.app :title="$title">
    <div class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
        <div class="min-w-0">
            <a href="{{ route('analytics.index') }}" class="text-[13px] font-medium text-ink-subtle hover:text-ink">← Analytics</a>
            <h1 class="mt-1 text-2xl font-semibold tracking-tight text-ink sm:text-[28px]">{{ $title }}</h1>
            <p class="mt-2 flex flex-wrap items-center gap-2 text-[13px] text-ink-muted">
                <x-platform-dot :slug="$publication->account->platform->slug" />
                {{ $publication->account->platform->name }}
                · publiée le {{ $publication->published_at->translatedFormat('j F Y à H:i') }}
                @if ($publication->removed_at)
                    · <x-badge tone="danger">Retirée de la plateforme</x-badge>
                @endif
            </p>
        </div>
        <div class="flex flex-wrap gap-2">
            @if ($publication->videoPlatform?->video)
                <a href="{{ route('library.show', $publication->videoPlatform->video) }}" class="btn-secondary">Fiche vidéo</a>
            @endif
            @if ($publication->permalink)
                <a href="{{ $publication->permalink }}" target="_blank" rel="noopener noreferrer" class="btn-secondary">Voir sur {{ $publication->account->platform->name }} ↗</a>
            @endif
        </div>
    </div>

    <x-flash class="mt-6" />

    <form method="POST" action="{{ route('analytics.publication.link', $publication) }}" x-data @change="$el.requestSubmit()"
        class="mt-6 flex flex-col gap-2 rounded-2xl border border-line bg-surface p-4 sm:flex-row sm:items-center">
        @csrf
        <label for="video_platform_id" class="shrink-0 text-[13px] font-medium text-ink-muted">Vidéo de la bibliothèque</label>
        <select id="video_platform_id" name="video_platform_id" class="field-control sm:max-w-md">
            <option value="">Non reliée</option>
            @foreach ($linkableVariants as $variant)
                <option value="{{ $variant->id }}" @selected($publication->video_platform_id === $variant->id)>{{ $variant->video->title }} · {{ $variant->status->label() }}</option>
            @endforeach
        </select>
        @error('video_platform_id') <p class="text-[13px] text-danger">{{ $message }}</p> @enderror
        <noscript><button type="submit" class="btn-secondary">Relier</button></noscript>
    </form>

    <div class="mt-6 grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-3 xl:grid-cols-6">
        <x-stat-card label="Vues" icon="eye" :value="$statistic?->views !== null ? $format::number($statistic->views) : null" />
        <x-stat-card label="Likes" icon="heart" :value="$statistic?->likes !== null ? $format::number($statistic->likes) : null" />
        <x-stat-card label="Commentaires" icon="message" :value="$statistic?->comments !== null ? $format::number($statistic->comments) : null" />
        <x-stat-card label="Partages" icon="share" :value="$statistic?->shares !== null ? $format::number($statistic->shares) : null" />
        <x-stat-card label="Durée moy. vue" icon="clock" :value="$format::duration($statistic?->avg_view_duration_seconds)" />
        <x-stat-card label="Engagement" icon="trending" :value="$statistic?->engagement_rate !== null ? $format::number($statistic->engagement_rate, 1).' %' : null" />
    </div>
    <p class="mt-2 text-xs text-ink-subtle">
        @if ($statistic)
            Dernière mesure {{ $statistic->measured_at->diffForHumans() }}. « — » = métrique non fournie par la plateforme.
        @else
            Aucune statistique mesurée pour l'instant.
        @endif
    </p>

    <div class="mt-4 grid gap-4 xl:grid-cols-[1fr_340px]">
        <x-card title="Vues depuis la publication" icon="trending">
            <x-line-chart :chart="$chart" x-axis="hours" height="h-72" empty="Aucun relevé enregistré pour cette publication." />
        </x-card>

        <x-card title="Jalons" icon="clock">
            <dl class="space-y-3 text-sm">
                @foreach ($milestones as $milestone => $snapshot)
                    <div class="flex items-baseline justify-between gap-4">
                        <dt class="text-ink-subtle">À {{ $format::milestone($milestone) }}</dt>
                        <dd class="text-right">
                            @if ($snapshot)
                                <span class="numeric font-semibold text-ink">{{ $format::number($snapshot->views) }}</span>
                                <span class="block text-xs text-ink-subtle">relevé à {{ $format::number($snapshot->age_seconds / 3600, 1) }} h</span>
                            @else
                                <span class="text-ink-subtle">—</span>
                            @endif
                        </dd>
                    </div>
                @endforeach
            </dl>
            <p class="mt-4 border-t border-line pt-3 text-xs text-ink-subtle">L'âge réel du relevé est affiché tel quel, sans interpolation.</p>
        </x-card>
    </div>
</x-layouts.app>
