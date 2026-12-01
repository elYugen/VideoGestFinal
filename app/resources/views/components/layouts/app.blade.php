@props(['title' => null])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
<head>
    <x-layouts.head :title="$title" />
</head>
<body class="min-h-dvh" x-data="{ sidebarOpen: false }" @keydown.escape.window="sidebarOpen = false">

    {{-- Barre supérieure mobile --}}
    <header class="sticky top-0 z-30 flex h-14 items-center justify-between border-b border-line bg-canvas/80 px-4 backdrop-blur-xl lg:hidden">
        <x-logo />
        <button type="button" @click="sidebarOpen = true" class="grid size-9 place-items-center rounded-lg text-ink-muted hover:bg-surface-raised hover:text-ink" aria-label="Ouvrir le menu">
            <x-icon name="menu" />
        </button>
    </header>

    {{-- Voile mobile --}}
    <div x-cloak x-show="sidebarOpen" x-transition.opacity.duration.200ms @click="sidebarOpen = false"
        class="fixed inset-0 z-40 bg-black/60 backdrop-blur-sm lg:hidden"></div>

    {{-- Barre latérale --}}
    <aside
        :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
        class="fixed inset-y-0 left-0 z-50 flex w-64 -translate-x-full flex-col border-r border-line bg-surface transition-transform duration-300 ease-out lg:translate-x-0">

        <div class="flex h-16 items-center justify-between px-5">
            <a href="{{ route('dashboard') }}"><x-logo /></a>
            <button type="button" @click="sidebarOpen = false" class="grid size-8 place-items-center rounded-lg text-ink-subtle hover:text-ink lg:hidden" aria-label="Fermer le menu">
                <x-icon name="x" class="size-4" />
            </button>
        </div>

        <nav class="flex-1 space-y-6 overflow-y-auto px-3 py-4">
            <div class="space-y-0.5">
                <x-nav-link :href="route('dashboard')" icon="home" :active="request()->routeIs('dashboard')">Tableau de bord</x-nav-link>
                <x-nav-link :href="route('analytics.index')" icon="chart" :active="request()->routeIs('analytics.*')">Analytics</x-nav-link>
            </div>

            <div>
                <p class="mb-2 px-3 text-[11px] font-semibold uppercase tracking-[0.08em] text-ink-subtle">Contenus</p>
                <div class="space-y-0.5">
                    <x-nav-link :href="route('ideas.index')" icon="bulb" :active="request()->routeIs('ideas.*')">Idées & scripts</x-nav-link>
                    <x-nav-link :href="route('library.index')" icon="film" :active="request()->routeIs('library.*')">Bibliothèque</x-nav-link>
                    <x-nav-link :href="route('shooting.index')" icon="video" :active="request()->routeIs('shooting.*')">Tournage</x-nav-link>
                    <x-nav-link :href="route('calendar.index')" icon="calendar" :active="request()->routeIs('calendar.*')">Calendrier</x-nav-link>
                </div>
            </div>

            <div>
                <p class="mb-2 px-3 text-[11px] font-semibold uppercase tracking-[0.08em] text-ink-subtle">Réseaux</p>
                <div class="space-y-0.5">
                    <x-nav-link :href="route('accounts.index')" icon="link" :active="request()->routeIs('accounts.*')">Comptes connectés</x-nav-link>
                </div>
            </div>
        </nav>

        <div class="border-t border-line p-3">
            <button type="button" @click="$store.theme.toggle()"
                class="flex w-full items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium text-ink-muted transition-colors hover:bg-surface-raised/60 hover:text-ink">
                <x-icon name="sun" class="size-[18px] text-ink-subtle" x-show="$store.theme.dark" />
                <x-icon name="moon" class="size-[18px] text-ink-subtle" x-show="! $store.theme.dark" x-cloak />
                <span x-text="$store.theme.dark ? 'Thème clair' : 'Thème sombre'">Thème clair</span>
            </button>

            <div class="mt-2 flex items-center gap-3 rounded-xl px-3 py-2.5">
                <span class="grid size-8 place-items-center rounded-full bg-accent-soft text-xs font-semibold text-accent">
                    {{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}
                </span>
                <div class="min-w-0 flex-1">
                    <p class="truncate text-sm font-medium text-ink">{{ auth()->user()->name }}</p>
                    <p class="truncate text-xs text-ink-subtle">{{ auth()->user()->email }}</p>
                </div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="grid size-8 place-items-center rounded-lg text-ink-subtle transition-colors hover:bg-surface-raised hover:text-danger" title="Se déconnecter" aria-label="Se déconnecter">
                        <x-icon name="logout" class="size-4" />
                    </button>
                </form>
            </div>
        </div>
    </aside>

    {{-- Contenu --}}
    <div class="lg:pl-64">
        @if ($demoMode ?? false)
            <div class="border-b border-warning/30 bg-warning/10 px-4 py-2.5 text-center text-[13px] text-warning sm:px-6">
                <strong class="font-semibold">Données de démonstration</strong> — les statistiques affichées sont fictives.
                Pour les effacer : <code class="rounded bg-black/20 px-1.5 py-0.5 font-mono text-xs">php artisan creatoros:demo --remove</code>
            </div>
        @endif
        <main class="mx-auto w-full max-w-7xl px-4 pt-6 pb-16 sm:px-6 lg:px-10 lg:pt-10">
            {{ $slot }}
        </main>
    </div>
</body>
</html>
