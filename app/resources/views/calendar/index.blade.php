<x-layouts.app title="Calendrier">
    <div x-data="editorialCalendar({
            eventsUrl: @js(route('calendar.events')),
            storeUrl: @js(route('calendar.store')),
            csrfToken: @js(csrf_token()),
            now: @js(now()->format('Y-m-d\TH:i:s')),
        })"
        @keydown.escape.window="modalOpen = false">

        <div class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
            <div>
                <p class="text-[13px] font-medium text-ink-subtle">Contenus</p>
                <h1 class="mt-1 text-2xl font-semibold tracking-tight text-ink sm:text-[28px]">Calendrier éditorial</h1>
                <p class="mt-1.5 text-sm text-ink-muted">Les dates sont des rappels : CreatorOS ne publie jamais à ta place.</p>
            </div>

            {{-- Filtres --}}
            <div class="flex flex-wrap items-center gap-2">
                @foreach ($platforms as $platform)
                    <label class="flex cursor-pointer items-center gap-2 rounded-lg border border-line bg-surface px-3 py-1.5 text-[13px] font-medium text-ink-muted transition-colors has-checked:border-line-strong has-checked:bg-surface-raised has-checked:text-ink">
                        <input type="checkbox" value="{{ $platform->slug->value }}" x-model="platforms" class="sr-only">
                        <x-platform-dot :slug="$platform->slug" />
                        {{ $platform->name }}
                    </label>
                @endforeach
                <select x-model="status" class="field-control w-auto py-1.5 text-[13px]" aria-label="Statut">
                    <option value="">Tous les statuts</option>
                    @foreach ($statuses as $status)
                        <option value="{{ $status->value }}">{{ $status->label() }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="mt-6 grid gap-6 xl:grid-cols-[1fr_280px]">
            <div class="min-w-0 rounded-2xl border border-line bg-surface p-3 sm:p-5">
                <div x-ref="calendar" class="min-h-[480px]"></div>
            </div>

            <aside class="space-y-6">
                <x-card title="À programmer" icon="clock">
                    @if ($unscheduled->isEmpty())
                        <p class="text-[13px] leading-relaxed text-ink-subtle">
                            Rien en attente. Les déclinaisons sans date apparaîtront ici : glisse-les sur un jour pour les planifier.
                        </p>
                    @else
                        <p class="mb-3 text-xs text-ink-subtle">Glisse un élément sur le calendrier.</p>
                        <div x-ref="unscheduled" class="space-y-2">
                            @foreach ($unscheduled as $variant)
                                <div data-variant="{{ $variant->id }}" data-title="{{ $variant->title ?: $variant->video->title }}"
                                    data-url="{{ route('calendar.reschedule', $variant) }}"
                                    class="flex cursor-grab items-center gap-2.5 rounded-lg border border-line bg-canvas px-3 py-2 text-[13px] active:cursor-grabbing">
                                    <x-platform-dot :slug="$variant->platform->slug" />
                                    <span class="min-w-0 flex-1 truncate font-medium text-ink">{{ $variant->title ?: $variant->video->title }}</span>
                                    <span class="shrink-0 text-[11px] text-ink-subtle">{{ $variant->status->label() }}</span>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </x-card>

                <x-card title="Astuces" icon="sliders">
                    <ul class="space-y-2 text-[13px] leading-relaxed text-ink-muted">
                        <li>Clique sur un jour pour prévoir une vidéo.</li>
                        <li>Déplace un élément pour changer sa date ; les publications déjà publiées restent fixes.</li>
                        <li>Clique sur un élément pour ouvrir sa vidéo.</li>
                    </ul>
                </x-card>
            </aside>
        </div>

        {{-- Notification --}}
        <div x-cloak x-show="notice" x-transition.opacity
            class="fixed right-4 bottom-4 z-50 rounded-xl border border-line-strong bg-surface-raised px-4 py-3 text-sm text-ink shadow-xl"
            role="status" x-text="notice"></div>

        {{-- Création rapide --}}
        <div x-cloak x-show="modalOpen" x-transition.opacity class="fixed inset-0 z-50 grid place-items-center bg-black/60 p-4 backdrop-blur-sm" @click.self="modalOpen = false">
            <form @submit.prevent="save()" class="w-full max-w-md space-y-4 rounded-2xl border border-line bg-surface p-5 shadow-2xl" role="dialog" aria-modal="true" aria-labelledby="quick-create-title">
                <h2 id="quick-create-title" class="text-base font-semibold text-ink">Prévoir une vidéo</h2>

                <label class="flex flex-col gap-1.5">
                    <span class="text-[13px] font-medium text-ink-muted">Vidéo</span>
                    <select x-model="form.video_id" class="field-control">
                        <option value="">Choisir…</option>
                        <option value="new">+ Nouvelle vidéo</option>
                        @foreach ($videos as $video)
                            <option value="{{ $video->id }}">{{ $video->title }}</option>
                        @endforeach
                    </select>
                    <template x-if="errors.video_id"><span class="text-[13px] text-danger" x-text="errors.video_id[0]"></span></template>
                </label>

                <label x-show="form.video_id === 'new'" class="flex flex-col gap-1.5">
                    <span class="text-[13px] font-medium text-ink-muted">Titre de la nouvelle vidéo</span>
                    <input x-model="form.new_video_title" maxlength="255" class="field-control">
                    <template x-if="errors.new_video_title"><span class="text-[13px] text-danger" x-text="errors.new_video_title[0]"></span></template>
                </label>

                <div class="grid grid-cols-2 gap-3">
                    <label class="flex flex-col gap-1.5">
                        <span class="text-[13px] font-medium text-ink-muted">Plateforme</span>
                        <select x-model="form.social_platform_id" x-ref="defaultPlatform" class="field-control">
                            @foreach ($platforms as $platform)
                                <option value="{{ $platform->id }}">{{ $platform->name }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="flex flex-col gap-1.5">
                        <span class="text-[13px] font-medium text-ink-muted">Statut</span>
                        <select x-model="form.status" class="field-control">
                            @foreach ($statuses as $status)
                                @continue($status === \App\Enums\PlanningStatus::Published)
                                <option value="{{ $status->value }}">{{ $status->label() }}</option>
                            @endforeach
                        </select>
                    </label>
                </div>
                <template x-if="errors.social_platform_id"><p class="text-[13px] text-danger" x-text="errors.social_platform_id[0]"></p></template>

                <label class="flex flex-col gap-1.5">
                    <span class="text-[13px] font-medium text-ink-muted">Date et heure</span>
                    <input type="datetime-local" x-model="form.scheduled_at" required class="field-control numeric">
                    <template x-if="errors.scheduled_at"><span class="text-[13px] text-danger" x-text="errors.scheduled_at[0]"></span></template>
                </label>

                <div class="flex justify-end gap-2 pt-1">
                    <button type="button" @click="modalOpen = false" class="btn-secondary">Annuler</button>
                    <button type="submit" class="btn-primary" :disabled="saving">Ajouter</button>
                </div>
            </form>
        </div>
    </div>
</x-layouts.app>
