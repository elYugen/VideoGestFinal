<x-layouts.app title="Historique des synchronisations">
    @include('accounts.partials.header')

    <x-card class="mt-6">
        <form method="GET" action="{{ route('accounts.sync-logs') }}" class="flex flex-col gap-3 sm:flex-row sm:items-end">
            <label class="flex flex-1 flex-col gap-1.5 sm:max-w-xs">
                <span class="text-[13px] font-medium text-ink-muted">Compte</span>
                <select name="account" class="rounded-lg border border-line bg-canvas px-3 py-2 text-sm text-ink focus:border-accent focus:outline-none focus:ring-2 focus:ring-accent/30">
                    <option value="">Tous les comptes</option>
                    @foreach ($accounts as $account)
                        <option value="{{ $account->id }}" @selected((int) ($filters['account'] ?? 0) === $account->id)>
                            {{ $account->platform->name }} — {{ $account->display_name ?? $account->username }}
                        </option>
                    @endforeach
                </select>
            </label>

            <label class="flex flex-1 flex-col gap-1.5 sm:max-w-xs">
                <span class="text-[13px] font-medium text-ink-muted">Statut</span>
                <select name="status" class="rounded-lg border border-line bg-canvas px-3 py-2 text-sm text-ink focus:border-accent focus:outline-none focus:ring-2 focus:ring-accent/30">
                    <option value="">Tous les statuts</option>
                    @foreach ($statuses as $status)
                        <option value="{{ $status->value }}" @selected(($filters['status'] ?? null) === $status->value)>{{ $status->label() }}</option>
                    @endforeach
                </select>
            </label>

            <div class="flex gap-2">
                <button type="submit" class="rounded-lg bg-accent px-4 py-2 text-sm font-semibold text-accent-ink transition hover:brightness-110">Filtrer</button>
                @if ($filters)
                    <a href="{{ route('accounts.sync-logs') }}" class="rounded-lg border border-line px-4 py-2 text-sm font-medium text-ink-muted hover:text-ink">Réinitialiser</a>
                @endif
            </div>
        </form>
    </x-card>

    <x-card class="mt-4">
        @if ($logs->isEmpty())
            <x-empty-state icon="clock" title="Aucune synchronisation"
                :description="$filters ? 'Aucun résultat pour ces filtres.' : 'Les synchronisations apparaîtront ici dès qu\'un compte sera connecté.'" />
        @else
            @include('accounts.partials.sync-log-table', ['logs' => $logs])

            @if ($logs->hasPages())
                <nav class="mt-5 flex items-center justify-between border-t border-line pt-4 text-sm" aria-label="Pagination">
                    <p class="numeric text-ink-subtle">{{ $logs->firstItem() }}–{{ $logs->lastItem() }} sur {{ $logs->total() }}</p>
                    <div class="flex gap-2">
                        @if ($logs->onFirstPage())
                            <span class="rounded-lg border border-line px-3 py-1.5 text-ink-subtle">Précédent</span>
                        @else
                            <a href="{{ $logs->previousPageUrl() }}" class="rounded-lg border border-line px-3 py-1.5 text-ink-muted hover:text-ink">Précédent</a>
                        @endif
                        @if ($logs->hasMorePages())
                            <a href="{{ $logs->nextPageUrl() }}" class="rounded-lg border border-line px-3 py-1.5 text-ink-muted hover:text-ink">Suivant</a>
                        @else
                            <span class="rounded-lg border border-line px-3 py-1.5 text-ink-subtle">Suivant</span>
                        @endif
                    </div>
                </nav>
            @endif
        @endif
    </x-card>
</x-layouts.app>
