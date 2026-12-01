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
                <a href="{{ route('dashboard', ['period' => $key]) }}" @if ($period === $key) aria-current="true" @endif
                    @class([
                        'whitespace-nowrap rounded-lg px-3 py-1.5 text-[13px] font-medium transition-colors duration-150',
                        'bg-surface-raised text-ink shadow-sm' => $period === $key,
                        'text-ink-muted hover:text-ink' => $period !== $key,
                    ])>{{ $label }}</a>
            @endforeach
            <span class="cursor-default whitespace-nowrap rounded-lg px-3 py-1.5 text-[13px] font-medium text-ink-subtle" title="Disponible avec le module Analytics">Personnalisée</span>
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
    @php($noData = $connectedAccountsCount === 0 ? 'Aucune donnée synchronisée' : 'Synchronisation à venir')
    <div class="mt-8 grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-3 xl:grid-cols-6">
        <x-stat-card label="Abonnés" icon="users" :hint="$noData" />
        <x-stat-card label="Vues" icon="eye" :hint="$noData" />
        <x-stat-card label="Publications" icon="video" :hint="$noData" />
        <x-stat-card label="Likes" icon="heart" :hint="$noData" />
        <x-stat-card label="Commentaires" icon="message" :hint="$noData" />
        <x-stat-card label="Partages" icon="share" :hint="$noData" />
    </div>

    {{-- Évolutions --}}
    <div class="mt-4 grid gap-4 lg:grid-cols-2">
        @foreach (['Évolution des abonnés' => 'users', 'Évolution des vues' => 'trending'] as $chartTitle => $chartIcon)
            <x-card :title="$chartTitle" :icon="$chartIcon">
                <div class="relative h-56">
                    <div class="absolute inset-0 flex flex-col justify-between py-2" aria-hidden="true">
                        @for ($i = 0; $i < 5; $i++)
                            <div class="border-t border-dashed border-line"></div>
                        @endfor
                    </div>
                    <div class="relative flex h-full items-center justify-center">
                        <p class="rounded-lg bg-surface px-3 py-1.5 text-[13px] text-ink-subtle">Les courbes apparaîtront après les premières synchronisations</p>
                    </div>
                </div>
            </x-card>
        @endforeach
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
                <x-empty-state icon="check" title="Aucune alerte"
                    description="Jetons expirés, permissions manquantes ou erreurs d'API seront signalés ici." />
            @endforelse
        </x-card>
    </div>

    {{-- Publications --}}
    <div class="mt-4 grid gap-4 lg:grid-cols-2">
        <x-card title="Dernières publications" icon="clock">
            <x-empty-state icon="video" title="Aucune publication"
                description="Tes publications seront récupérées automatiquement depuis chaque plateforme." />
        </x-card>
        <x-card title="Meilleures vidéos" icon="trophy">
            <x-empty-state icon="trophy" title="Pas encore de classement"
                description="Le classement s'appuiera sur les statistiques réelles de la période choisie." />
        </x-card>
    </div>
</x-layouts.app>
