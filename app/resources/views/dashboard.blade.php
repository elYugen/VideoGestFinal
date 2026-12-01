<x-layouts.app title="Tableau de bord">
    {{-- En-tête --}}
    <div class="flex flex-col gap-5 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="text-[13px] font-medium capitalize text-ink-subtle">{{ now()->translatedFormat('l j F Y') }}</p>
            <h1 class="mt-1 text-2xl font-semibold tracking-tight text-ink sm:text-[28px]">
                Bonjour, {{ str(auth()->user()->name)->before(' ') }}
            </h1>
        </div>

        <nav class="flex items-center gap-1 self-start overflow-x-auto rounded-xl border border-line bg-surface p-1 sm:self-auto" aria-label="Période">
            @foreach ($periods as $key => $label)
                <a href="{{ route('dashboard', ['period' => $key]) }}" @if ($period->key === $key) aria-current="true" @endif
                    @class([
                        'whitespace-nowrap rounded-lg px-3 py-1.5 text-[13px] font-medium transition-colors duration-150',
                        'bg-surface-raised text-ink shadow-sm' => $period->key === $key,
                        'text-ink-muted hover:text-ink' => $period->key !== $key,
                    ])>{{ $label }}</a>
            @endforeach
            <a href="{{ route('analytics.index', ['period' => $period->key]) }}" class="whitespace-nowrap rounded-lg px-3 py-1.5 text-[13px] font-medium text-ink-muted hover:text-ink">Analytics →</a>
        </nav>
    </div>

    {{-- Aucun compte connecté --}}
    @if ($connectedAccountsCount === 0)
        <section class="relative mt-8 overflow-hidden rounded-2xl border border-line bg-surface">
            <div class="pointer-events-none absolute -top-24 -right-16 size-72 rounded-full bg-accent/20 blur-3xl" aria-hidden="true"></div>
            <div class="relative flex flex-col gap-6 p-6 sm:p-8 lg:flex-row lg:items-center lg:justify-between">
                <div class="max-w-xl">
                    <span class="inline-flex items-center gap-1.5 rounded-full border border-line bg-surface-raised px-2.5 py-1 text-xs font-medium text-ink-muted">
                        <span class="size-1.5 rounded-full bg-warning"></span>
                        Aucun compte connecté
                    </span>
                    <h2 class="mt-4 text-lg font-semibold tracking-tight text-ink">Connecte tes réseaux pour voir tes statistiques</h2>
                    <p class="mt-2 text-sm leading-relaxed text-ink-muted">
                        CreatorOS récupère tes abonnés, tes publications et leurs performances via les API officielles.
                        Rien n'est publié depuis CreatorOS : tu gardes la main sur chaque publication.
                    </p>
                </div>
                <div class="flex flex-col gap-3 sm:items-start lg:items-end">
                    <div class="flex flex-wrap gap-2">
                        @foreach (\App\Enums\PlatformSlug::cases() as $platform)
                            <span class="inline-flex items-center gap-2 rounded-xl border border-line bg-canvas px-3.5 py-2.5 text-sm font-medium text-ink">
                                <x-platform-dot :slug="$platform" />
                                {{ $platform->label() }}
                            </span>
                        @endforeach
                    </div>
                    <a href="{{ route('accounts.index') }}" class="inline-flex items-center gap-2 rounded-lg bg-accent px-4 py-2 text-sm font-semibold text-accent-ink transition hover:brightness-110">
                        <x-icon name="link" class="size-4" /> Gérer les comptes
                    </a>
                </div>
            </div>
        </section>
    @endif

    {{-- Indicateurs --}}
    @php
        $format = \App\Support\Format::class;
        $noData = $connectedAccountsCount === 0 ? 'Aucune donnée synchronisée' : 'Pas encore mesuré';
    @endphp
    <div class="mt-8 grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-3 xl:grid-cols-6">
        <x-stat-card label="Abonnés" icon="users" :value="$followers['current'] !== null ? $format::number($followers['current']) : null"
            :hint="$followers['delta'] !== null ? ($followers['delta'] >= 0 ? '+' : '').$format::number($followers['delta']).' sur la période' : $noData" />
        <x-stat-card label="Vues" icon="eye" :value="$totals['views'] !== null ? $format::number($totals['views']) : null"
            :change="$format::change($totals['views'], $previousTotals['views'])" :hint="$totals['views'] === null ? $noData : null" />
        <x-stat-card label="Publications" icon="video" :value="$connectedAccountsCount === 0 ? null : $format::number($totals['publications'])"
            :change="$format::change($totals['publications'], $previousTotals['publications'])" :hint="$connectedAccountsCount === 0 ? $noData : null" />
        <x-stat-card label="Likes" icon="heart" :value="$totals['likes'] !== null ? $format::number($totals['likes']) : null"
            :change="$format::change($totals['likes'], $previousTotals['likes'])" :hint="$totals['likes'] === null ? $noData : null" />
        <x-stat-card label="Commentaires" icon="message" :value="$totals['comments'] !== null ? $format::number($totals['comments']) : null"
            :change="$format::change($totals['comments'], $previousTotals['comments'])" :hint="$totals['comments'] === null ? $noData : null" />
        <x-stat-card label="Partages" icon="share" :value="$totals['shares'] !== null ? $format::number($totals['shares']) : null"
            :change="$format::change($totals['shares'], $previousTotals['shares'])" :hint="$totals['shares'] === null ? $noData : null" />
    </div>

    {{-- Évolutions --}}
    <div class="mt-4 grid gap-4 lg:grid-cols-2">
        <x-card title="Évolution des abonnés" icon="users">
            <x-line-chart :chart="$followersSeries" empty="Les courbes apparaîtront après les premières synchronisations" />
        </x-card>
        <x-card title="Évolution des vues" icon="trending">
            <x-line-chart :chart="$viewsSeries" empty="Les courbes apparaîtront après les premières synchronisations" />
        </x-card>
    </div>

    {{-- Planning & alertes --}}
    <div class="mt-4 grid gap-4 lg:grid-cols-5">
        <x-card title="Prochaines publications" icon="calendar" class="lg:col-span-3">
            @forelse ($upcoming as $item)
                <div class="flex items-center gap-4 border-b border-line py-3 first:pt-0 last:border-0 last:pb-0">
                    <div class="w-14 shrink-0 text-center">
                        <p class="text-[11px] font-semibold uppercase tracking-wider text-ink-subtle">{{ $item->scheduled_at->translatedFormat('D') }}</p>
                        <p class="numeric text-lg font-semibold text-ink">{{ $item->scheduled_at->format('d') }}</p>
                    </div>
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-medium text-ink">{{ $item->effectiveTitle() }}</p>
                        <p class="mt-0.5 flex items-center gap-1.5 text-xs text-ink-muted">
                            <x-platform-dot :slug="$item->platform->slug" />
                            {{ $item->platform->name }} · {{ $item->scheduled_at->format('H:i') }}
                        </p>
                    </div>
                </div>
            @empty
                <x-empty-state icon="calendar" title="Rien de planifié"
                    description="Les publications programmées dans le calendrier apparaîtront ici." />
            @endforelse
        </x-card>

        <x-card title="Alertes de synchronisation" icon="alert" class="lg:col-span-2">
            @if ($alerts->isNotEmpty())
                <x-slot:actions>
                    <form method="POST" action="{{ route('alerts.read') }}">
                        @csrf
                        <button type="submit" class="text-xs font-medium text-accent hover:underline">Tout marquer comme lu</button>
                    </form>
                </x-slot:actions>
                @foreach ($alerts as $alert)
                    <div class="flex items-start gap-3 border-b border-line py-3 first:pt-0">
                        <span class="grid size-8 shrink-0 place-items-center rounded-lg bg-danger/10 text-danger">
                            <x-icon name="alert" class="size-4" />
                        </span>
                        <div class="min-w-0 flex-1">
                            <p class="text-sm font-medium text-ink">{{ $alert->data['title'] ?? 'Alerte' }}</p>
                            <p class="line-clamp-2 text-xs text-ink-muted">{{ $alert->data['message'] ?? '' }}</p>
                            <p class="mt-0.5 text-[11px] text-ink-subtle">{{ $alert->created_at->diffForHumans() }}</p>
                        </div>
                    </div>
                @endforeach
            @endif
            @forelse ($accountsNeedingAttention as $account)
                <a href="{{ route('accounts.index') }}" class="flex items-center gap-3 border-b border-line py-3 first:pt-0 last:border-0 last:pb-0">
                    <span class="grid size-8 shrink-0 place-items-center rounded-lg bg-warning/10 text-warning">
                        <x-icon name="alert" class="size-4" />
                    </span>
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-medium text-ink">{{ $account->platform->name }} · {{ $account->display_name ?? $account->username }}</p>
                        <p class="text-xs text-ink-muted">{{ $account->status->label() }}</p>
                    </div>
                </a>
            @empty
                @if ($alerts->isEmpty())
                    <x-empty-state icon="check" title="Aucune alerte"
                        description="Jetons expirés, permissions manquantes ou erreurs d'API seront signalés ici." />
                @endif
            @endforelse
        </x-card>
    </div>

    {{-- Publications --}}
    <div class="mt-4 grid gap-4 lg:grid-cols-2">
        <x-card title="Dernières publications" icon="clock">
            @forelse ($latestPublications as $publication)
                @include('analytics.partials.publication-row', ['publication' => $publication, 'meta' => $publication->published_at->diffForHumans()])
            @empty
                <x-empty-state icon="video" title="Aucune publication"
                    description="Tes publications seront récupérées automatiquement depuis chaque plateforme." />
            @endforelse
        </x-card>
        <x-card title="Meilleures vidéos" icon="trophy">
            <x-slot:actions>
                <a href="{{ route('analytics.index', ['period' => $period->key]) }}" class="text-xs font-medium text-accent hover:underline">Classement complet</a>
            </x-slot:actions>
            @forelse ($topPublications as $publication)
                @include('analytics.partials.publication-row', ['publication' => $publication, 'meta' => $period->label()])
            @empty
                <x-empty-state icon="trophy" title="Pas encore de classement"
                    description="Le classement s'appuiera sur les statistiques réelles de la période choisie." />
            @endforelse
        </x-card>
    </div>
</x-layouts.app>
