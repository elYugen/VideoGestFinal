<x-layouts.app title="Tournage">
    <div>
        <p class="text-[13px] font-medium text-ink-subtle">Contenus</p>
        <h1 class="mt-1 text-2xl font-semibold tracking-tight text-ink sm:text-[28px]">Tournage</h1>
        <p class="mt-1.5 max-w-2xl text-sm text-ink-muted">
            Les scripts prêts à être lus au prompteur. Ouvre-le sur l'iPhone ou l'iPad posé sous la caméra :
            l'écran reste allumé pendant la lecture.
        </p>
    </div>

    <x-flash class="mt-6" />

    <div class="mt-6 grid gap-6 xl:grid-cols-[1fr_320px]">
        <div class="min-w-0 space-y-6">
            <x-card title="Vidéos à tourner" icon="video">
                @forelse ($videos as $video)
                    @include('shooting.partials.script-row', [
                        'title' => $video->title,
                        'meta' => $video->production_status->label(),
                        'script' => $video->script,
                        'thumbnail' => $video->thumbnail,
                        'prompterUrl' => route('shooting.video', $video),
                        'detailUrl' => route('library.show', $video),
                    ])
                @empty
                    <x-empty-state icon="video" title="Aucune vidéo à tourner"
                        description="Les vidéos « Idée » ou « À préparer » qui ont un script apparaissent ici." />
                @endforelse
            </x-card>

            <x-card title="Idées avec un script" icon="bulb">
                @forelse ($ideas as $idea)
                    @include('shooting.partials.script-row', [
                        'title' => $idea->title,
                        'meta' => $idea->status->label().' · priorité '.mb_strtolower($idea->priority->label()),
                        'script' => $idea->script,
                        'thumbnail' => null,
                        'prompterUrl' => route('shooting.idea', $idea),
                        'detailUrl' => route('ideas.show', $idea),
                    ])
                @empty
                    <x-empty-state icon="bulb" title="Aucune idée scriptée"
                        description="Écris le script d'une idée pour pouvoir la répéter au prompteur.">
                        <a href="{{ route('ideas.create') }}" class="btn-secondary mt-5">Nouvelle idée</a>
                    </x-empty-state>
                @endforelse
            </x-card>
        </div>

        <aside class="space-y-6">
            <x-card title="Écrire pour le prompteur" icon="sliders">
                <dl class="space-y-3 text-[13px] leading-relaxed">
                    <div>
                        <dt class="font-mono text-ink"># Intro</dt>
                        <dd class="text-ink-muted">Marque une section, affichée en petit au-dessus du texte.</dd>
                    </div>
                    <div>
                        <dt class="font-mono text-ink">[plan serré, sourire]</dt>
                        <dd class="text-ink-muted">Indication de tournage, en retrait et non comptée dans la durée.</dd>
                    </div>
                    <div>
                        <dt class="font-mono text-ink">Ligne vide</dt>
                        <dd class="text-ink-muted">Sépare deux paragraphes, pour respirer.</dd>
                    </div>
                </dl>
            </x-card>

            @if ($recentlyShot->isNotEmpty())
                <x-card title="Déjà tournées" icon="check">
                    <ul class="space-y-1">
                        @foreach ($recentlyShot as $video)
                            <li class="flex items-center gap-3 py-1.5 text-sm">
                                <a href="{{ route('library.show', $video) }}" class="min-w-0 flex-1 truncate text-ink-muted hover:text-ink">{{ $video->title }}</a>
                                <a href="{{ route('shooting.video', $video) }}" class="shrink-0 text-xs font-medium text-accent hover:underline">Relire</a>
                            </li>
                        @endforeach
                    </ul>
                </x-card>
            @endif
        </aside>
    </div>
</x-layouts.app>
