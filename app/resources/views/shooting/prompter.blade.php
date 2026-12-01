<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
<head>
    <x-layouts.head :title="'Prompteur — '.$title" />
</head>
<body class="h-dvh overflow-hidden bg-black text-white">
    <div x-data="prompter" class="relative h-dvh select-none"
        @keydown.window="onKeydown($event)" @mousemove.window="showControls()" @touchstart.window.passive="showControls()">

        {{-- Progression --}}
        <div class="fixed inset-x-0 top-0 z-30 h-1 bg-white/10">
            <div class="h-full bg-accent transition-[width] duration-200" :style="`width: ${progress}%`"></div>
        </div>

        {{-- Barre du haut --}}
        <header x-show="controlsVisible" x-transition.opacity.duration.300ms
            class="fixed inset-x-0 top-1 z-30 flex items-center gap-4 bg-linear-to-b from-black via-black/80 to-transparent px-4 pt-3 pb-8 sm:px-8">
            <a href="{{ $backUrl }}" class="grid size-9 shrink-0 place-items-center rounded-lg text-white/60 hover:bg-white/10 hover:text-white" aria-label="Quitter le prompteur">
                <x-icon name="x" class="size-5" />
            </a>
            <p class="min-w-0 flex-1 truncate text-sm font-medium text-white/80">{{ $title }}</p>
            <p class="numeric shrink-0 text-sm text-white/60" title="Durée estimée à {{ $wordsPerMinute }} mots par minute">
                <span x-text="elapsedLabel">0:00</span>
                @if ($spokenWords > 0)
                    <span class="text-white/30">/ ≈ {{ \App\Support\Format::duration((int) ceil($spokenWords / $wordsPerMinute * 60)) }}</span>
                @endif
            </p>
        </header>

        @if ($blocks === [] && ! $hook)
            <div class="grid h-full place-items-center px-6 text-center">
                <div>
                    <p class="text-lg font-medium">Ce script est vide.</p>
                    <a href="{{ $backUrl }}" class="mt-4 inline-block text-accent hover:underline">Revenir pour l'écrire</a>
                </div>
            </div>
        @else
            {{-- Texte défilant --}}
            <div x-ref="scroller" class="absolute inset-0 overflow-y-auto [scrollbar-width:none] [&::-webkit-scrollbar]:hidden" @click="toggle()">
                <div class="mx-auto px-6 pt-[38vh] pb-[70vh] font-semibold leading-[1.45] tracking-tight"
                    :style="`font-size: ${fontSize}px; max-width: ${width}%; transform: ${mirror ? 'scaleX(-1)' : 'none'}`">
                    @if ($hook)
                        <p class="mb-[0.3em] text-[0.32em] font-semibold uppercase tracking-[0.2em] text-accent">Accroche</p>
                        <p class="mb-[1.2em]">{{ $hook }}</p>
                    @endif

                    @foreach ($blocks as $block)
                        @if ($block['type'] === \App\Support\ScriptBlocks::SECTION)
                            <p class="mt-[1.4em] mb-[0.5em] text-[0.32em] font-semibold uppercase tracking-[0.2em] text-accent">{{ $block['text'] }}</p>
                        @elseif ($block['type'] === \App\Support\ScriptBlocks::DIRECTION)
                            <p class="mb-[1em] border-l-4 border-white/20 pl-[0.6em] text-[0.45em] font-medium italic text-white/45">{{ $block['text'] }}</p>
                        @else
                            <p class="mb-[1em] whitespace-pre-line">{{ $block['text'] }}</p>
                        @endif
                    @endforeach

                    <p class="mt-[2em] text-center text-[0.4em] font-medium text-white/30">— Fin —</p>
                </div>
            </div>

            {{-- Ligne de lecture et fondus --}}
            <div class="pointer-events-none fixed inset-x-0 top-0 h-[30vh] bg-linear-to-b from-black to-transparent"></div>
            <div class="pointer-events-none fixed inset-x-0 bottom-0 h-[35vh] bg-linear-to-t from-black to-transparent"></div>
            <div class="pointer-events-none fixed inset-x-0 top-[38vh] z-10 flex items-center justify-between">
                <span class="size-0 border-y-[10px] border-l-[14px] border-y-transparent border-l-accent"></span>
                <span class="size-0 border-y-[10px] border-r-[14px] border-y-transparent border-r-accent"></span>
            </div>

            {{-- Décompte --}}
            <div x-cloak x-show="countdownValue > 0" class="pointer-events-none fixed inset-0 z-40 grid place-items-center bg-black/70">
                <span class="numeric text-[30vh] font-bold leading-none text-white" x-text="countdownValue"></span>
            </div>

            {{-- Commandes --}}
            <footer x-show="controlsVisible" x-transition.opacity.duration.300ms
                class="fixed inset-x-0 bottom-0 z-30 bg-linear-to-t from-black via-black/90 to-transparent px-4 pt-10 pb-[max(1rem,env(safe-area-inset-bottom))] sm:px-8">
                <div class="mx-auto flex max-w-4xl flex-wrap items-center justify-center gap-x-6 gap-y-3">
                    <div class="flex items-center gap-2">
                        <button type="button" @click="restart()" class="grid size-10 place-items-center rounded-full text-white/70 hover:bg-white/10 hover:text-white" title="Recommencer (R)" aria-label="Recommencer">
                            <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5"/></svg>
                        </button>
                        <button type="button" @click="nudge(-1)" class="grid size-10 place-items-center rounded-full text-white/70 hover:bg-white/10 hover:text-white" title="Reculer (←)" aria-label="Reculer">
                            <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m18 15-6-6-6 6"/></svg>
                        </button>
                        <button type="button" @click="toggle()" class="grid size-14 place-items-center rounded-full bg-accent text-white shadow-lg shadow-accent/30 hover:brightness-110" title="Lecture / pause (Espace)" aria-label="Lecture ou pause">
                            <svg x-show="! playing && countdownValue === 0" class="ml-0.5 size-6" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M8 5.5v13a1 1 0 0 0 1.5.9l10.5-6.5a1 1 0 0 0 0-1.8L9.5 4.6A1 1 0 0 0 8 5.5Z"/></svg>
                            <svg x-cloak x-show="playing || countdownValue > 0" class="size-6" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><rect x="6" y="5" width="4" height="14" rx="1"/><rect x="14" y="5" width="4" height="14" rx="1"/></svg>
                        </button>
                        <button type="button" @click="nudge(1)" class="grid size-10 place-items-center rounded-full text-white/70 hover:bg-white/10 hover:text-white" title="Avancer (→)" aria-label="Avancer">
                            <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                        </button>
                        <button type="button" @click="toggleFullscreen()" class="grid size-10 place-items-center rounded-full text-white/70 hover:bg-white/10 hover:text-white" title="Plein écran (F)" aria-label="Plein écran">
                            <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8 3H5a2 2 0 0 0-2 2v3m18 0V5a2 2 0 0 0-2-2h-3m0 18h3a2 2 0 0 0 2-2v-3M3 16v3a2 2 0 0 0 2 2h3"/></svg>
                        </button>
                    </div>

                    <div class="flex flex-wrap items-center justify-center gap-x-5 gap-y-2 text-xs text-white/60">
                        <label class="flex items-center gap-2">
                            Vitesse
                            <input type="range" min="1" max="12" step="1" x-model.number="speed" class="w-24 accent-accent">
                            <span class="numeric w-4 text-white" x-text="speed"></span>
                        </label>
                        <label class="flex items-center gap-2">
                            Taille
                            <input type="range" min="24" max="120" step="4" x-model.number="fontSize" class="w-24 accent-accent">
                        </label>
                        <label class="hidden items-center gap-2 sm:flex">
                            Largeur
                            <input type="range" min="40" max="100" step="5" x-model.number="width" class="w-20 accent-accent">
                        </label>
                        <label class="flex cursor-pointer items-center gap-1.5">
                            <input type="checkbox" x-model="mirror" class="size-3.5 accent-accent"> Miroir
                        </label>
                        <label class="flex cursor-pointer items-center gap-1.5">
                            <input type="checkbox" x-model="countdown" class="size-3.5 accent-accent"> Décompte
                        </label>
                    </div>

                    @if ($shotUrl)
                        <form method="POST" action="{{ $shotUrl }}">
                            @csrf
                            <button type="submit" class="rounded-lg border border-white/20 px-3 py-1.5 text-xs font-medium text-white/80 hover:bg-white/10 hover:text-white">
                                Tournage terminé
                            </button>
                        </form>
                    @endif
                </div>
                <p class="mt-3 hidden text-center text-[11px] text-white/30 lg:block">
                    Espace lecture/pause · ↑ ↓ vitesse · + − taille · ← → reculer/avancer · M miroir · F plein écran · R recommencer
                </p>
            </footer>
        @endif
    </div>
</body>
</html>
