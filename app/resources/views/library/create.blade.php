<x-layouts.app title="Nouvelle vidéo">
    <form method="POST" action="{{ route('library.store') }}" enctype="multipart/form-data"
        x-data="{ sending: false }" @submit="sending = true">
        @csrf

        <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <a href="{{ route('library.index') }}" class="text-[13px] font-medium text-ink-subtle hover:text-ink">← Bibliothèque</a>
                <h1 class="mt-1 text-2xl font-semibold tracking-tight text-ink sm:text-[28px]">Nouvelle vidéo</h1>
            </div>
            <div class="flex gap-2">
                <a href="{{ route('library.index') }}" class="btn-secondary">Annuler</a>
                <button type="submit" class="btn-primary" :disabled="sending">
                    <span x-show="! sending">Enregistrer</span>
                    <span x-cloak x-show="sending">Envoi en cours…</span>
                </button>
            </div>
        </div>

        @include('library.partials.form')
    </form>
</x-layouts.app>
