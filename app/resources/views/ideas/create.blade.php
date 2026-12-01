<x-layouts.app title="Nouvelle idée">
    <form method="POST" action="{{ route('ideas.store') }}">
        @csrf

        <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <a href="{{ route('ideas.index') }}" class="text-[13px] font-medium text-ink-subtle hover:text-ink">← Idées & scripts</a>
                <h1 class="mt-1 text-2xl font-semibold tracking-tight text-ink sm:text-[28px]">Nouvelle idée</h1>
            </div>
            <div class="flex gap-2">
                <a href="{{ route('ideas.index') }}" class="btn-secondary">Annuler</a>
                <button type="submit" class="btn-primary">Enregistrer</button>
            </div>
        </div>

        @include('ideas.partials.form')
    </form>
</x-layouts.app>
