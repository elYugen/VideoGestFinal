<x-layouts.app :title="'Modifier — '.$idea->title">
    <form method="POST" action="{{ route('ideas.update', $idea) }}">
        @csrf
        @method('PUT')

        <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div class="min-w-0">
                <a href="{{ route('ideas.show', $idea) }}" class="text-[13px] font-medium text-ink-subtle hover:text-ink">← Retour à l'idée</a>
                <h1 class="mt-1 truncate text-2xl font-semibold tracking-tight text-ink sm:text-[28px]">Modifier l'idée</h1>
            </div>
            <div class="flex gap-2">
                <a href="{{ route('ideas.show', $idea) }}" class="btn-secondary">Annuler</a>
                <button type="submit" class="btn-primary">Enregistrer</button>
            </div>
        </div>

        <x-flash class="mb-6" />

        @include('ideas.partials.form')
    </form>
</x-layouts.app>
