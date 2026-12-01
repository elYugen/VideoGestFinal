{{--
    Formulaire vidéo partagé (création / modification).
    Attend : $video, $folders, $statuses, $categorySuggestions, $tagSuggestions, $maxVideoSize, $maxVideoBytes, $videoMimetypes.
--}}
@php
    $categoriesText = old('categories', $video->exists ? $video->categories->pluck('name')->join(', ') : '');
    $tagsText = old('tags', $video->exists ? $video->tags->pluck('name')->join(', ') : '');
    $hashtagsText = old('hashtags', $video->exists ? \App\Services\Library\LibraryTaxonomy::hashtagsToText($video->hashtags) : '');
@endphp

<div class="grid gap-6 xl:grid-cols-[1fr_380px]"
    x-data="videoPicker({ maxBytes: {{ $maxVideoBytes }}, hasThumbnail: {{ $video->thumbnail ? 'true' : 'false' }} })">

    {{-- Colonne principale : textes --}}
    <div class="space-y-6">
        <x-card>
            <div class="space-y-5">
                <x-field label="Titre" name="title">
                    <input id="title" name="title" value="{{ old('title', $video->title) }}" required maxlength="255" autofocus
                        class="field-control text-base font-medium" placeholder="Titre de travail de la vidéo">
                </x-field>

                <x-field label="Description" name="description" hint="Description principale. Chaque plateforme pourra avoir la sienne.">
                    <textarea id="description" name="description" rows="4" x-autosize class="field-control resize-none leading-relaxed">{{ old('description', $video->description) }}</textarea>
                </x-field>
            </div>
        </x-card>

        <x-card title="Script" icon="bulb">
            <x-field label="Texte du script" name="script" class="[&>label]:sr-only">
                <textarea id="script" name="script" rows="14" x-autosize
                    class="field-control min-h-72 resize-none border-transparent bg-transparent px-0 leading-7 focus:ring-0"
                    placeholder="Accroche, déroulé, plans, call to action…">{{ old('script', $video->script) }}</textarea>
            </x-field>
        </x-card>

        <x-card title="Notes" icon="message">
            <x-field label="Notes" name="notes" class="[&>label]:sr-only">
                <textarea id="notes" name="notes" rows="3" x-autosize class="field-control resize-none" placeholder="Idées de montage, musique, liens…">{{ old('notes', $video->notes) }}</textarea>
            </x-field>
        </x-card>
    </div>

    {{-- Colonne latérale : fichiers et métadonnées --}}
    <div class="space-y-6">
        <x-card title="Fichier vidéo" icon="film">
            <div class="space-y-3">
                <template x-if="previewUrl">
                    <video :src="previewUrl" class="aspect-video w-full rounded-xl bg-black object-contain" controls muted playsinline></video>
                </template>
                @if ($video->sourceFile)
                    <div x-show="! previewUrl" class="rounded-xl border border-line bg-canvas p-3 text-sm">
                        <p class="truncate font-medium text-ink">{{ $video->sourceFile->original_name }}</p>
                        <p class="numeric text-xs text-ink-subtle">{{ \Illuminate\Support\Number::fileSize($video->sourceFile->size_bytes, 1) }} · le remplacer en choisissant un autre fichier</p>
                    </div>
                @endif

                <label class="flex cursor-pointer flex-col items-center justify-center gap-2 rounded-xl border border-dashed border-line-strong bg-canvas px-4 py-6 text-center transition-colors hover:border-accent/60"
                    :class="dragging && 'border-accent bg-accent/5'"
                    @dragover.prevent="dragging = true" @dragleave.prevent="dragging = false" @drop.prevent="dragging = false; drop($event)">
                    <x-icon name="video" class="size-6 text-ink-subtle" />
                    <span class="text-sm font-medium text-ink" x-text="fileName || '{{ $video->sourceFile ? 'Remplacer le fichier' : 'Choisir ou déposer une vidéo' }}'"></span>
                    <span class="text-xs text-ink-subtle">MP4, MOV, WebM · {{ $maxVideoSize }} max</span>
                    <input x-ref="videoInput" type="file" name="video_file" accept="{{ implode(',', $videoMimetypes) }}" class="sr-only" @change="pick($event.target.files[0])">
                </label>
                <p x-cloak x-show="error" x-text="error" class="text-[13px] text-danger"></p>
                @error('video_file') <p class="text-[13px] text-danger">{{ $message }}</p> @enderror
            </div>
        </x-card>

        <x-card title="Miniature" icon="eye">
            <div class="space-y-3">
                <div class="relative aspect-video overflow-hidden rounded-xl border border-line bg-canvas">
                    <img x-show="thumbnailUrl" :src="thumbnailUrl" alt="" class="size-full object-cover" x-cloak>
                    @if ($video->thumbnail)
                        <img x-show="! thumbnailUrl && ! removeThumbnail" src="{{ route('library.media.show', $video->thumbnail) }}" alt="" class="size-full object-cover">
                    @endif
                    <div x-show="! thumbnailUrl && {{ $video->thumbnail ? 'removeThumbnail' : 'true' }}" class="grid size-full place-items-center text-xs text-ink-subtle">
                        Aucune miniature
                    </div>
                </div>
                <p x-cloak x-show="thumbnailGenerated" class="text-xs text-ink-subtle">Miniature générée depuis la vidéo — tu peux la remplacer.</p>
                <div class="flex flex-wrap gap-2">
                    <label class="btn-secondary cursor-pointer py-1.5">
                        Choisir une image
                        <input x-ref="thumbnailInput" type="file" name="thumbnail" accept="image/jpeg,image/png,image/webp" class="sr-only" @change="pickThumbnail($event.target.files[0])">
                    </label>
                    @if ($video->thumbnail)
                        <label class="flex cursor-pointer items-center gap-2 text-[13px] text-ink-muted">
                            <input type="checkbox" name="remove_thumbnail" value="1" x-model="removeThumbnail" class="size-4 accent-accent"> Retirer
                        </label>
                    @endif
                </div>
                @error('thumbnail') <p class="text-[13px] text-danger">{{ $message }}</p> @enderror
            </div>
        </x-card>

        <x-card title="Informations" icon="sliders">
            <div class="space-y-4">
                <x-field label="Statut de production" name="production_status">
                    <select id="production_status" name="production_status" class="field-control">
                        @foreach ($statuses as $status)
                            <option value="{{ $status->value }}" @selected(old('production_status', $video->production_status?->value) === $status->value)>{{ $status->label() }}</option>
                        @endforeach
                    </select>
                </x-field>

                <div class="grid grid-cols-2 gap-3">
                    <x-field label="Tournée le" name="recorded_at">
                        <input id="recorded_at" type="date" name="recorded_at" value="{{ old('recorded_at', $video->recorded_at?->format('Y-m-d')) }}" class="field-control">
                    </x-field>
                    <x-field label="Durée (s)" name="duration_seconds" hint="Lue depuis le fichier">
                        <input id="duration_seconds" type="number" min="0" max="86400" name="duration_seconds" x-ref="duration"
                            value="{{ old('duration_seconds', $video->duration_seconds) }}" class="field-control numeric">
                    </x-field>
                </div>

                <x-field label="Dossier" name="folder_id">
                    <select id="folder_id" name="folder_id" class="field-control">
                        <option value="">Aucun dossier</option>
                        @foreach ($folders as $folder)
                            <option value="{{ $folder->id }}" @selected((int) old('folder_id', $video->folder_id) === $folder->id)>
                                {{ $folder->parent ? $folder->parent->name.' / ' : '' }}{{ $folder->name }}
                            </option>
                        @endforeach
                    </select>
                </x-field>

                <x-field label="Catégories" name="categories" hint="Séparées par des virgules">
                    <input id="categories" name="categories" value="{{ $categoriesText }}" list="category-suggestions" class="field-control" placeholder="Vlog, Tutoriel">
                    <datalist id="category-suggestions">
                        @foreach ($categorySuggestions as $suggestion)
                            <option value="{{ $suggestion }}"></option>
                        @endforeach
                    </datalist>
                </x-field>

                <x-field label="Tags internes" name="tags" hint="Pour t'organiser — jamais publiés">
                    <input id="tags" name="tags" value="{{ $tagsText }}" list="tag-suggestions" class="field-control" placeholder="à refaire, sponsor">
                    <datalist id="tag-suggestions">
                        @foreach ($tagSuggestions as $suggestion)
                            <option value="{{ $suggestion }}"></option>
                        @endforeach
                    </datalist>
                </x-field>

                <x-field label="Hashtags" name="hashtags" hint="Hashtags par défaut, personnalisables par plateforme">
                    <textarea id="hashtags" name="hashtags" rows="2" x-autosize class="field-control resize-none" placeholder="#montage #voyage">{{ $hashtagsText }}</textarea>
                </x-field>
            </div>
        </x-card>
    </div>
</div>
