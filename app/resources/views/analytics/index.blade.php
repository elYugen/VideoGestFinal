<x-layouts.app title="Analytics">
    @php
        $query = fn (array $overrides = []) => array_filter([...$filters, ...$overrides], fn ($value) => $value !== null && $value !== '');
        $weekdays = [1 => 'Lun', 2 => 'Mar', 3 => 'Mer', 4 => 'Jeu', 5 => 'Ven', 6 => 'Sam', 7 => 'Dim'];
        $format = \App\Support\Format::class;
    @endphp

    {{-- En-tête et filtres --}}
    <div class="flex flex-col gap-4 xl:flex-row xl:items-end xl:justify-between">
        <div>
            <p class="text-[13px] font-medium text-ink-subtle">Performances</p>
            <h1 class="mt-1 text-2xl font-semibold tracking-tight text-ink sm:text-[28px]">Analytics</h1>
            <p class="mt-1.5 text-sm text-ink-muted">
                {{ $period->label() }}{{ $platform ? ' · '.$platform->label() : ' · toutes plateformes' }}
                <span class="text-ink-subtle">— comparé aux {{ $period->days() }} jours précédents</span>
            </p>
        </div>

        <div class="flex flex-col gap-2 sm:flex-row sm:flex-wrap sm:items-center" x-data="{ custom: {{ $period->key === 'custom' ? 'true' : 'false' }} }">
            <nav class="flex items-center gap-1 self-start overflow-x-auto rounded-xl border border-line bg-surface p-1" aria-label="Période">
                @foreach ($presets as $key => $label)
                    <a href="{{ route('analytics.index', $query(['period' => $key, 'from' => null, 'to' => null])) }}"
                        @class([
                            'whitespace-nowrap rounded-lg px-3 py-1.5 text-[13px] font-medium transition-colors',
                            'bg-surface-raised text-ink shadow-sm' => $period->key === $key,
                            'text-ink-muted hover:text-ink' => $period->key !== $key,
                        ])>{{ $label }}</a>
                @endforeach
                <button type="button" @click="custom = ! custom"
                    @class([
                        'whitespace-nowrap rounded-lg px-3 py-1.5 text-[13px] font-medium transition-colors',
                        'bg-surface-raised text-ink shadow-sm' => $period->key === 'custom',
                        'text-ink-muted hover:text-ink' => $period->key !== 'custom',
                    ])>Personnalisée</button>
            </nav>

            <form method="GET" action="{{ route('analytics.index') }}" class="flex flex-wrap items-center gap-2" x-data @change="if ($event.target.name === 'platform') $el.requestSubmit()">
                <input type="hidden" name="period" :value="custom ? 'custom' : @js($period->key === 'custom' ? null : $period->key)">
                <template x-if="custom">
                    <div class="flex items-center gap-2">
                        <input type="date" name="from" value="{{ $period->start->toDateString() }}" max="{{ today()->toDateString() }}" class="field-control numeric w-auto py-1.5 text-[13px]" aria-label="Du">
                        <span class="text-ink-subtle">→</span>
                        <input type="date" name="to" value="{{ $period->end->toDateString() }}" max="{{ today()->toDateString() }}" class="field-control numeric w-auto py-1.5 text-[13px]" aria-label="Au">
                        <button type="submit" class="btn-secondary py-1.5">Appliquer</button>
                    </div>
                </template>
                <select name="platform" class="field-control w-auto py-1.5 text-[13px]" aria-label="Plateforme">
                    <option value="">Toutes plateformes</option>
                    @foreach ($platforms as $slug)
                        <option value="{{ $slug->value }}" @selected($platform === $slug)>{{ $slug->label() }}</option>
                    @endforeach
                </select>
                @if (isset($filters['ranking']))
                    <input type="hidden" name="ranking" value="{{ $filters['ranking'] }}">
                @endif
            </form>
        </div>
    </div>

    @if ($errors->any())
        <div class="mt-6 rounded-xl border border-danger/30 bg-danger/10 px-4 py-3 text-sm text-danger">{{ $errors->first() }}</div>
    @endif

    @unless ($hasData)
        <section class="mt-6 rounded-2xl border border-line bg-surface p-6">
            <h2 class="text-base font-semibold text-ink">Aucune donnée synchronisée pour l'instant</h2>
            <p class="mt-1.5 max-w-2xl text-sm leading-relaxed text-ink-muted">
                Les analytics se remplissent avec les données réelles de tes comptes, récupérées via les API officielles.
                Rien n'est estimé : tant qu'une métrique n'a pas été mesurée, elle s'affiche « — ».
            </p>
            <a href="{{ route('accounts.index') }}" class="btn-secondary mt-4"><x-icon name="link" class="size-4" /> Comptes connectés</a>
        </section>
    @endunless

    {{-- Indicateurs --}}
    <div class="mt-6 grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-3 xl:grid-cols-6">
        <x-stat-card label="Abonnés" icon="users" :value="$followers['current'] !== null ? $format::number($followers['current']) : null"
            :hint="$followers['delta'] !== null ? ($followers['delta'] >= 0 ? '+' : '').$format::number($followers['delta']).' sur la période' : 'Aucun relevé'" />
        <x-stat-card label="Vues" icon="eye" :value="$totals['views'] !== null ? $format::number($totals['views']) : null"
            :change="$format::change($totals['views'], $previousTotals['views'])" :hint="$totals['views'] === null ? 'Non fournies' : null" />
        <x-stat-card label="Publications" icon="video" :value="$format::number($totals['publications'])"
            :change="$format::change($totals['publications'], $previousTotals['publications'])" />
        <x-stat-card label="Likes" icon="heart" :value="$totals['likes'] !== null ? $format::number($totals['likes']) : null"
            :change="$format::change($totals['likes'], $previousTotals['likes'])" />
        <x-stat-card label="Commentaires" icon="message" :value="$totals['comments'] !== null ? $format::number($totals['comments']) : null"
            :change="$format::change($totals['comments'], $previousTotals['comments'])" />
        <x-stat-card label="Partages" icon="share" :value="$totals['shares'] !== null ? $format::number($totals['shares']) : null"
            :change="$format::change($totals['shares'], $previousTotals['shares'])" />
    </div>
    <p class="mt-2 text-xs text-ink-subtle">Vues : séries quotidiennes des comptes. Likes, commentaires et partages : publications mises en ligne pendant la période.</p>

    {{-- Évolutions --}}
    <div class="mt-4 grid gap-4 lg:grid-cols-2">
        <x-card title="Évolution des abonnés" icon="users">
            <x-line-chart :chart="$followersSeries" empty="Aucun relevé d'abonnés sur cette période." />
        </x-card>
        <x-card title="Vues par jour" icon="trending">
            <x-line-chart :chart="$viewsSeries" empty="Aucune vue quotidienne fournie sur cette période." />
        </x-card>
    </div>

    {{-- Classement --}}
    <x-card title="Meilleures publications" icon="trophy" class="mt-4">
        <x-slot:actions>
            <nav class="flex flex-wrap gap-1" aria-label="Classer par">
                @foreach ($rankings as $key => $label)
                    <a href="{{ route('analytics.index', $query(['ranking' => $key])) }}"
                        @class([
                            'rounded-lg px-2.5 py-1 text-xs font-medium transition-colors',
                            'bg-surface-raised text-ink' => $ranking === $key,
                            'text-ink-subtle hover:text-ink' => $ranking !== $key,
                        ])>{{ $label }}</a>
                @endforeach
            </nav>
        </x-slot:actions>

        @if ($top->isEmpty())
            <x-empty-state icon="trophy" title="Pas encore de classement" description="Aucune publication de la période n'a cette métrique mesurée." />
        @else
            <div class="-mx-5 overflow-x-auto">
                <table class="w-full min-w-[640px] text-sm">
                    <thead>
                        <tr class="border-b border-line text-left text-xs text-ink-subtle">
                            <th class="w-10 px-5 pb-2.5 font-medium">#</th>
                            <th class="pb-2.5 font-medium">Publication</th>
                            @foreach (['views' => 'Vues', 'likes' => 'Likes', 'comments' => 'Comm.', 'shares' => 'Partages', 'engagement_rate' => 'Engag.'] as $column => $label)
                                <th @class(['px-3 pb-2.5 text-right font-medium', 'text-ink' => $ranking === $column])>{{ $label }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($top as $index => $publication)
                            <tr class="border-b border-line last:border-0">
                                <td class="numeric px-5 py-3 text-ink-subtle">{{ $index + 1 }}</td>
                                <td class="max-w-0 py-3">
                                    <a href="{{ route('analytics.publication', $publication) }}" class="flex items-center gap-2.5 hover:text-accent">
                                        <x-platform-dot :slug="$publication->account->platform->slug" />
                                        <span class="truncate font-medium text-ink">{{ $publication->videoPlatform?->video?->title ?? $publication->title ?? 'Sans titre' }}</span>
                                    </a>
                                    <p class="mt-0.5 pl-4.5 text-xs text-ink-subtle">{{ $publication->published_at->translatedFormat('j M Y · H:i') }}</p>
                                </td>
                                @foreach (['views', 'likes', 'comments', 'shares'] as $column)
                                    <td @class(['numeric px-3 py-3 text-right', 'font-semibold text-ink' => $ranking === $column, 'text-ink-muted' => $ranking !== $column])>{{ $format::number($publication->statistic->{$column}) }}</td>
                                @endforeach
                                <td @class(['numeric px-3 py-3 text-right', 'font-semibold text-ink' => $ranking === 'engagement_rate', 'text-ink-muted' => $ranking !== 'engagement_rate'])>
                                    {{ $publication->statistic->engagement_rate !== null ? $format::number($publication->statistic->engagement_rate, 1).' %' : '—' }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <p class="mt-3 text-xs text-ink-subtle">Engagement calculé par CreatorOS : (likes + commentaires + partages + enregistrements) ÷ vues (÷ portée pour Instagram).</p>
        @endif
    </x-card>

    <div class="mt-4 grid gap-4 xl:grid-cols-5">
        {{-- Créneaux --}}
        <x-card title="Meilleurs créneaux de publication" icon="clock" class="xl:col-span-3">
            @if ($timing === null)
                <x-empty-state icon="clock" title="Pas encore assez de relevés"
                    description="Ce tableau compare les vues à {{ $format::milestone(config('creatoros.analytics.timing_milestone')) }} selon le jour et l'heure de publication." />
            @else
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[480px] border-separate border-spacing-1 text-xs">
                        <thead>
                            <tr class="text-ink-subtle">
                                <th></th>
                                @for ($slot = 0; $slot < 8; $slot++)
                                    <th class="numeric pb-1 font-medium">{{ $slot * 3 }} h</th>
                                @endfor
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($weekdays as $weekday => $label)
                                <tr>
                                    <th class="pr-2 text-left font-medium text-ink-subtle">{{ $label }}</th>
                                    @for ($slot = 0; $slot < 8; $slot++)
                                        @php($cell = $timing['cells'][$weekday][$slot] ?? null)
                                        @if ($cell)
                                            <td class="numeric h-9 rounded-md text-center font-medium text-ink"
                                                style="background: color-mix(in srgb, var(--accent) {{ max(8, (int) round($cell['average'] / max(1, $timing['max']) * 70)) }}%, transparent)"
                                                title="{{ $label }} {{ $slot * 3 }} h–{{ $slot * 3 + 3 }} h : {{ $format::number($cell['average']) }} vues en moyenne ({{ $cell['count'] }} publication{{ $cell['count'] > 1 ? 's' : '' }})">
                                                {{ \Illuminate\Support\Number::abbreviate($cell['average'], maxPrecision: 1) }}
                                            </td>
                                        @else
                                            <td class="h-9 rounded-md bg-surface-raised/60"></td>
                                        @endif
                                    @endfor
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <p class="mt-3 text-xs text-ink-subtle">
                    Vues moyennes à {{ $format::milestone($timing['milestone']) }} selon l'heure de mise en ligne · {{ $timing['sample'] }} publication{{ $timing['sample'] > 1 ? 's' : '' }}.
                    @if ($timing['sample'] < 20)
                        <span class="text-warning">Échantillon encore faible : à interpréter avec prudence.</span>
                    @endif
                </p>
            @endif
        </x-card>

        {{-- Comparaison des plateformes --}}
        <x-card title="Comparaison des plateformes" icon="sliders" class="xl:col-span-2">
            <div class="-mx-5 overflow-x-auto">
                <table class="w-full min-w-[420px] text-sm">
                    <thead>
                        <tr class="border-b border-line text-left text-xs text-ink-subtle">
                            <th class="px-5 pb-2.5 font-medium">Plateforme</th>
                            <th class="px-2 pb-2.5 text-right font-medium">Publ.</th>
                            <th class="px-2 pb-2.5 text-right font-medium">Vues moy.</th>
                            <th class="px-2 pb-2.5 text-right font-medium">À {{ $format::milestone(config('creatoros.analytics.timing_milestone')) }}</th>
                            <th class="px-5 pb-2.5 text-right font-medium">Engag.</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($comparison as $row)
                            <tr class="border-b border-line last:border-0">
                                <td class="px-5 py-3">
                                    <span class="flex items-center gap-2 font-medium text-ink"><x-platform-dot :slug="$row['platform']->slug" /> {{ $row['platform']->name }}</span>
                                </td>
                                <td class="numeric px-2 py-3 text-right text-ink-muted">{{ $format::number($row['publications']) }}</td>
                                <td class="numeric px-2 py-3 text-right text-ink-muted">{{ $format::number($row['average_views']) }}</td>
                                <td class="numeric px-2 py-3 text-right text-ink-muted">{{ $format::number($row['average_milestone_views']) }}</td>
                                <td class="numeric px-5 py-3 text-right text-ink-muted">{{ $row['average_engagement'] !== null ? $format::number($row['average_engagement'], 1).' %' : '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <p class="mt-3 text-xs text-ink-subtle">Les vues ne se mesurent pas de la même façon partout (durée minimale de visionnage différente) : compare les tendances plutôt que les valeurs brutes.</p>
        </x-card>
    </div>
</x-layouts.app>
