{{--
    Formulaire d'idée partagé (création / modification).
    Attend : $idea, $statuses, $priorities, $platforms, $categorySuggestions, $wordsPerMinute.
--}}
@php
    $titleOptionsText = old('title_options', implode("\n", $idea->title_options ?? []));
    $hashtagsText = old('hashtags', $idea->exists ? \App\Services\Library\LibraryTaxonomy::hashtagsToText($idea->hashtags) : '');
    $selectedPlatforms = old('target_platforms', $idea->target_platforms ?? []);
@endphp

<div class="grid gap-6 xl:grid-cols-[1fr_340px]">
    <div class="space-y-6">
        <x-card>
            <div class="space-y-5">
                <x-field label="Titre de l'idée" name="title">
                    <input id="title" name="title" value="{{ old('title', $idea->title) }}" required maxlength="255" autofocus
                        class="field-control text-base font-medium" placeholder="Ex. : 3 jours à Lisbonne avec 100 €">
                </x-field>

                <x-field label="Accroche" name="hook" hint="La phrase des 3 premières secondes.">
                    <textarea id="hook" name="hook" rows="2" maxlength="500" x-autosize class="field-control resize-none"
                        placeholder="Ce que personne ne te dit sur…">{{ old('hook', $idea->hook) }}</textarea>
                </x-field>

                <x-field label="Titres alternatifs" name="title_options" hint="Un par ligne, pour comparer les formulations.">
                    <textarea id="title_options" name="title_options" rows="3" x-autosize class="field-control resize-none">{{ $titleOptionsText }}</textarea>
                </x-field>

                <x-field label="Description" name="description">
                    <textarea id="description" name="description" rows="3" x-autosize class="field-control resize-none leading-relaxed">{{ old('description', $idea->description) }}</textarea>
                </x-field>
            </div>
        </x-card>

        <x-card title="Script" icon="bulb" x-data="scriptMeter({ wordsPerMinute: {{ $wordsPerMinute }} })">
            <x-slot:actions>
                <p class="numeric text-xs text-ink-subtle" title="Estimation à {{ $wordsPerMinute }} mots par minute">
                    <span x-text="words">0</span> mots · ≈ <span x-text="duration">—</span> à l'oral
                </p>
            </x-slot:actions>
            <x-field label="Texte du script" name="script" class="[&>label]:sr-only">
                <textarea id="script" name="script" rows="16" x-ref="script" x-autosize @input="count($event.target.value)"
                    class="field-control min-h-80 resize-none border-transparent bg-transparent px-0 leading-7 focus:ring-0"
                    placeholder="Accroche, déroulé, plans, call to action…">{{ old('script', $idea->script) }}</textarea>
            </x-field>
        </x-card>

        <x-card title="Notes" icon="message">
            <x-field label="Notes" name="notes" class="[&>label]:sr-only">
                <textarea id="notes" name="notes" rows="3" x-autosize class="field-control resize-none" placeholder="Références, lieux, matériel…">{{ old('notes', $idea->notes) }}</textarea>
            </x-field>
        </x-card>
    </div>

    <div class="space-y-6">
        <x-card title="Organisation" icon="sliders">
            <div class="space-y-4">
                <div class="grid grid-cols-2 gap-3">
                    <x-field label="Statut" name="status">
                        <select id="status" name="status" class="field-control">
                            @foreach ($statuses as $status)
                                <option value="{{ $status->value }}" @selected(old('status', $idea->status?->value) === $status->value)>{{ $status->label() }}</option>
                            @endforeach
                        </select>
                    </x-field>
                    <x-field label="Priorité" name="priority">
                        <select id="priority" name="priority" class="field-control">
                            @foreach ($priorities as $priority)
                                <option value="{{ $priority->value }}" @selected((int) old('priority', $idea->priority?->value) === $priority->value)>{{ $priority->label() }}</option>
                            @endforeach
                        </select>
                    </x-field>
                </div>

                <x-field label="Catégorie" name="category">
                    <input id="category" name="category" value="{{ old('category', $idea->category?->name) }}" list="category-suggestions" maxlength="100" class="field-control" placeholder="Vlog">
                    <datalist id="category-suggestions">
                        @foreach ($categorySuggestions as $suggestion)
                            <option value="{{ $suggestion }}"></option>
                        @endforeach
                    </datalist>
                </x-field>

                <fieldset class="flex flex-col gap-1.5">
                    <legend class="mb-1.5 text-[13px] font-medium text-ink-muted">Plateformes visées</legend>
                    <div class="grid gap-2">
                        @foreach ($platforms as $platform)
                            <label class="flex cursor-pointer items-center gap-3 rounded-lg border border-line bg-canvas px-3 py-2 text-sm text-ink has-checked:border-accent/60 has-checked:bg-accent/5">
                                <input type="checkbox" name="target_platforms[]" value="{{ $platform->value }}" @checked(in_array($platform->value, $selectedPlatforms, true)) class="size-4 accent-accent">
                                <x-platform-dot :slug="$platform" />
                                {{ $platform->label() }}
                            </label>
                        @endforeach
                    </div>
                    @error('target_platforms.*') <p class="text-[13px] text-danger">{{ $message }}</p> @enderror
                </fieldset>

                <x-field label="Hashtags" name="hashtags" hint="Repris par la vidéo lors de la transformation.">
                    <textarea id="hashtags" name="hashtags" rows="2" x-autosize class="field-control resize-none" placeholder="#voyage #lisbonne">{{ $hashtagsText }}</textarea>
                </x-field>
            </div>
        </x-card>
    </div>
</div>
