{{--
    Champs d'une déclinaison plateforme. Attend : $variant (VideoPlatform|null), $video.
    `old()` n'est utilisé que pour le formulaire qui a été soumis (champ caché form_key).
--}}
@php
    $formKey = $variant ? 'variant-'.$variant->id : 'variant-new';
    $isCurrent = old('form_key') === $formKey;
    $value = fn (string $field, mixed $default = null) => $isCurrent ? old($field, $default) : $default;
    $currentStatus = $value('status', $variant?->status->value ?? \App\Enums\PlanningStatus::ToPrepare->value);
@endphp

<input type="hidden" name="form_key" value="{{ $formKey }}">

<div class="grid gap-4 sm:grid-cols-2" x-data="{ status: @js($currentStatus) }">
    <label class="flex flex-col gap-1.5">
        <span class="text-[13px] font-medium text-ink-muted">Statut</span>
        <select name="status" x-model="status" class="field-control">
            @foreach (\App\Enums\PlanningStatus::cases() as $status)
                <option value="{{ $status->value }}" @selected($currentStatus === $status->value)>{{ $status->label() }}</option>
            @endforeach
        </select>
    </label>

    <label class="flex flex-col gap-1.5">
        <span class="text-[13px] font-medium text-ink-muted">Date prévue <span class="text-ink-subtle" x-show="status === 'scheduled'">· obligatoire</span></span>
        <input type="datetime-local" name="scheduled_at" value="{{ $value('scheduled_at', $variant?->scheduled_at?->format('Y-m-d\TH:i')) }}" class="field-control numeric">
        @if ($isCurrent)
            @error('scheduled_at') <span class="text-[13px] text-danger">{{ $message }}</span> @enderror
        @endif
    </label>

    <label class="flex flex-col gap-1.5 sm:col-span-2">
        <span class="text-[13px] font-medium text-ink-muted">Titre pour cette plateforme</span>
        <input name="title" value="{{ $value('title', $variant?->title) }}" maxlength="255" class="field-control" placeholder="{{ $video->title }}">
    </label>

    <label class="flex flex-col gap-1.5 sm:col-span-2">
        <span class="text-[13px] font-medium text-ink-muted">Description pour cette plateforme</span>
        <textarea name="description" rows="3" x-autosize class="field-control resize-none" placeholder="Vide = description de la vidéo">{{ $value('description', $variant?->description) }}</textarea>
    </label>

    <label class="flex flex-col gap-1.5 sm:col-span-2">
        <span class="text-[13px] font-medium text-ink-muted">Hashtags pour cette plateforme</span>
        <input name="hashtags" value="{{ $value('hashtags', $variant ? \App\Services\Library\LibraryTaxonomy::hashtagsToText($variant->hashtags) : \App\Services\Library\LibraryTaxonomy::hashtagsToText($video->hashtags)) }}"
            class="field-control" placeholder="#montage #voyage">
    </label>

    <label class="flex flex-col gap-1.5 sm:col-span-2">
        <span class="text-[13px] font-medium text-ink-muted">Notes</span>
        <textarea name="notes" rows="2" x-autosize class="field-control resize-none">{{ $value('notes', $variant?->notes) }}</textarea>
    </label>
</div>
