<x-layouts.app title="Comptes connectés">
    @include('accounts.partials.header')

    <x-flash class="mt-6" />

    <div class="mt-6 grid gap-4 xl:grid-cols-3">
        @foreach ($platforms as $platform)
            @php($account = $platform->accounts->first())
            @php($slug = $platform->slug)

            <section class="flex flex-col rounded-2xl border border-line bg-surface">
                {{-- En-tête plateforme --}}
                <header class="flex items-center justify-between gap-3 p-5">
                    <div class="flex items-center gap-3">
                        <span class="relative grid size-10 place-items-center rounded-xl border border-line bg-surface-raised">
                            <x-platform-dot :slug="$slug" class="size-2.5" />
                        </span>
                        <div>
                            <h2 class="text-sm font-semibold text-ink">{{ $platform->name }}</h2>
                            <p class="text-xs text-ink-subtle">API officielle · lecture seule</p>
                        </div>
                    </div>
                    @if ($account)
                        <x-badge :tone="$account->status->tone()">{{ $account->status->label() }}</x-badge>
                    @else
                        <x-badge>Non connecté</x-badge>
                    @endif
                </header>

                {{-- Compte ou appel à la connexion --}}
                <div class="mx-5 rounded-xl border border-line bg-canvas p-4">
                    @if ($account)
                        <div class="flex items-center gap-3">
                            @if ($account->avatar_url)
                                <img src="{{ $account->avatar_url }}" alt="" referrerpolicy="no-referrer" class="size-10 rounded-full object-cover ring-1 ring-line">
                            @else
                                <span class="grid size-10 place-items-center rounded-full bg-accent-soft text-sm font-semibold text-accent">
                                    {{ mb_strtoupper(mb_substr($account->display_name ?? $account->username ?? '?', 0, 1)) }}
                                </span>
                            @endif
                            <div class="min-w-0">
                                <p class="truncate text-sm font-medium text-ink">{{ $account->display_name ?? $account->username }}</p>
                                @if ($account->username)
                                    <p class="truncate text-xs text-ink-muted">{{ '@'.$account->username }}</p>
                                @endif
                            </div>
                        </div>

                        <dl class="mt-4 grid grid-cols-2 gap-3 text-xs">
                            <div>
                                <dt class="text-ink-subtle">Dernière synchro</dt>
                                <dd class="mt-0.5 font-medium text-ink">{{ $account->last_synced_at?->diffForHumans() ?? 'Jamais' }}</dd>
                            </div>
                            <div>
                                <dt class="text-ink-subtle">Jeton d'accès</dt>
                                <dd @class(['mt-0.5 font-medium', 'text-warning' => $account->isTokenExpired(), 'text-ink' => ! $account->isTokenExpired()])>
                                    @if ($account->token_expires_at === null)
                                        —
                                    @elseif ($account->isTokenExpired())
                                        Expiré {{ $account->token_expires_at->diffForHumans() }}
                                    @else
                                        Expire {{ $account->token_expires_at->diffForHumans() }}
                                    @endif
                                </dd>
                            </div>
                        </dl>

                        <div class="mt-4 flex flex-wrap gap-2">
                            @if ($account->isDemo())
                                <span class="inline-flex items-center rounded-lg border border-warning/30 px-3 py-1.5 text-[13px] font-medium text-warning">Compte de démonstration</span>
                            @elseif ($account->access_token)
                                <form method="POST" action="{{ route('accounts.sync', $account) }}">
                                    @csrf
                                    <button type="submit" class="inline-flex items-center gap-2 rounded-lg border border-line px-3 py-1.5 text-[13px] font-medium text-ink transition-colors hover:border-line-strong">
                                        Synchroniser
                                    </button>
                                </form>
                            @endif
                            @if ($account->status->needsAttention() || $account->status === \App\Enums\AccountStatus::Disconnected)
                                <a href="{{ route('accounts.connect', $slug) }}" class="inline-flex items-center gap-2 rounded-lg bg-accent px-3 py-1.5 text-[13px] font-semibold text-accent-ink hover:brightness-110">
                                    Reconnecter
                                </a>
                            @endif
                            @if ($account->status !== \App\Enums\AccountStatus::Disconnected)
                                <form method="POST" action="{{ route('accounts.disconnect', $account) }}"
                                    x-data @submit="if (! confirm('Déconnecter ce compte ? Les jetons seront supprimés, l\'historique conservé.')) $event.preventDefault()">
                                    @csrf
                                    <button type="submit" class="inline-flex items-center gap-2 rounded-lg border border-line px-3 py-1.5 text-[13px] font-medium text-ink-muted transition-colors hover:border-danger/40 hover:text-danger">
                                        Déconnecter
                                    </button>
                                </form>
                            @endif
                        </div>
                    @else
                        <p class="text-sm text-ink-muted">Aucun compte {{ $platform->name }} relié.</p>

                        @if ($slug->isConfigured())
                            <p class="mt-3 flex items-center gap-1.5 text-xs text-success">
                                <x-icon name="check" class="size-3.5" /> Identifiants OAuth renseignés
                            </p>
                        @else
                            <p class="mt-3 text-xs text-ink-subtle">À renseigner dans <code class="rounded bg-surface-raised px-1 py-0.5 text-ink-muted">.env</code> :</p>
                            <ul class="mt-1.5 space-y-1">
                                @foreach ($slug->envKeys() as $key)
                                    <li><code class="rounded bg-surface-raised px-1.5 py-0.5 text-xs text-ink-muted">{{ $key }}</code></li>
                                @endforeach
                            </ul>
                        @endif

                        @if ($slug->isConfigured())
                            <a href="{{ route('accounts.connect', $slug) }}"
                                class="mt-4 inline-flex w-full items-center justify-center gap-2 rounded-lg bg-accent px-3 py-2 text-[13px] font-semibold text-accent-ink transition hover:brightness-110">
                                <x-icon name="link" class="size-4" /> Connecter {{ $platform->name }}
                            </a>
                        @else
                            <button type="button" disabled
                                class="mt-4 inline-flex w-full cursor-not-allowed items-center justify-center gap-2 rounded-lg bg-surface-raised px-3 py-2 text-[13px] font-medium text-ink-subtle">
                                <x-icon name="link" class="size-4" /> Connecter {{ $platform->name }}
                            </button>
                        @endif
                    @endif
                </div>

                {{-- Prérequis --}}
                <div class="px-5 pt-5">
                    <h3 class="text-xs font-semibold uppercase tracking-wider text-ink-subtle">Prérequis</h3>
                    <ul class="mt-2.5 space-y-2">
                        @foreach (\App\Support\PlatformCatalog::requirements($slug) as $requirement)
                            <li class="flex gap-2 text-[13px] leading-relaxed text-ink-muted">
                                <span class="mt-2 size-1 shrink-0 rounded-full bg-ink-subtle"></span>
                                {{ $requirement }}
                            </li>
                        @endforeach
                    </ul>
                    <p class="mt-3 text-[11px] text-ink-subtle">URI de redirection à déclarer dans la console développeur :</p>
                    <code class="mt-1 block break-all rounded-lg bg-surface-raised px-2 py-1.5 text-[11px] text-ink-muted">{{ config("services.{$slug->value}.redirect") ?: route('accounts.callback', $slug) }}</code>
                </div>

                {{-- Données disponibles --}}
                <div class="mt-auto p-5">
                    <h3 class="text-xs font-semibold uppercase tracking-wider text-ink-subtle">Données accessibles via l'API</h3>
                    <ul class="mt-2.5 divide-y divide-line rounded-xl border border-line">
                        @foreach (\App\Support\PlatformCatalog::metrics($slug) as $metric)
                            <li class="flex items-start justify-between gap-3 px-3 py-2">
                                <div class="min-w-0">
                                    <p @class(['text-[13px]', 'text-ink' => $metric['availability'] !== 'no', 'text-ink-subtle line-through decoration-ink-subtle/40' => $metric['availability'] === 'no'])>{{ $metric['label'] }}</p>
                                    @if ($metric['note'])
                                        <p class="text-[11px] text-ink-subtle">{{ $metric['note'] }}</p>
                                    @endif
                                </div>
                                @switch($metric['availability'])
                                    @case('yes')
                                        <span class="mt-0.5 shrink-0 text-[11px] font-medium text-success">Disponible</span>
                                        @break
                                    @case('partial')
                                        <span class="mt-0.5 shrink-0 text-[11px] font-medium text-warning">Partiel</span>
                                        @break
                                    @default
                                        <span class="mt-0.5 shrink-0 text-[11px] font-medium text-ink-subtle">Indisponible</span>
                                @endswitch
                            </li>
                        @endforeach
                    </ul>
                    <p class="mt-2 text-[11px] leading-relaxed text-ink-subtle">D'après la documentation officielle ; confirmé lors de la connexion selon les permissions accordées.</p>
                </div>
            </section>
        @endforeach
    </div>

    {{-- Dernières synchronisations --}}
    <x-card title="Dernières synchronisations" icon="clock" class="mt-4">
        <x-slot:actions>
            <a href="{{ route('accounts.sync-logs') }}" class="text-[13px] font-medium text-accent hover:underline">Tout l'historique</a>
        </x-slot:actions>

        @if ($recentLogs->isEmpty())
            <x-empty-state icon="clock" title="Aucune synchronisation"
                description="Chaque synchronisation, manuelle ou automatique, sera journalisée ici avec ses éventuelles erreurs." />
        @else
            @include('accounts.partials.sync-log-table', ['logs' => $recentLogs])
        @endif
    </x-card>
</x-layouts.app>
