<x-layouts.app :title="'Modifier — '.$video->title">
    <form method="POST" action="{{ route('library.update', $video) }}" enctype="multipart/form-data"
        x-data="{ sending: false }" @submit="sending = true">
        @csrf
        @method('PUT')

        <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div class="min-w-0">
                <a href="{{ route('library.show', $video) }}" class="text-[13px] font-medium text-ink-subtle hover:text-ink">← Retour à la vidéo</a>
                <h1 class="mt-1 truncate text-2xl font-semibold tracking-tight text-ink sm:text-[28px]">Modifier la vidéo</h1>
            </div>
            <div class="flex gap-2">
                <a href="{{ route('library.show', $video) }}" class="btn-secondary">Annuler</a>
                <button type="submit" class="btn-primary" :disabled="sending">
                    <span x-show="! sending">Enregistrer</span>
                    <span x-cloak x-show="sending">Envoi en cours…</span>
                </button>
            </div>
        </div>

        <x-flash class="mb-6" />

        @include('library.partials.form')
    </form>
</x-layouts.app>
