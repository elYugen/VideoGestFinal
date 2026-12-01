<div class="flex flex-col gap-5">
    <div>
        <p class="text-[13px] font-medium text-ink-subtle">Réseaux</p>
        <h1 class="mt-1 text-2xl font-semibold tracking-tight text-ink sm:text-[28px]">Comptes connectés</h1>
        <p class="mt-1.5 max-w-2xl text-sm text-ink-muted">
            Connexions en lecture seule aux API officielles. CreatorOS ne publie jamais rien sur tes réseaux.
        </p>
    </div>

    <nav class="flex gap-6 border-b border-line" aria-label="Sections">
        @foreach (['accounts.index' => 'Comptes', 'accounts.sync-logs' => 'Historique des synchronisations'] as $routeName => $label)
            <a href="{{ route($routeName) }}" @if (request()->routeIs($routeName)) aria-current="page" @endif
                @class([
                    '-mb-px border-b-2 pb-3 text-sm font-medium transition-colors',
                    'border-accent text-ink' => request()->routeIs($routeName),
                    'border-transparent text-ink-muted hover:text-ink' => ! request()->routeIs($routeName),
                ])>{{ $label }}</a>
        @endforeach
    </nav>
</div>
