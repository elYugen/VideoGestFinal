{{-- Tableau du journal de synchronisation. Attend : $logs (itérable de SyncLog). --}}
<div class="-mx-5 overflow-x-auto px-5">
    <table class="w-full min-w-[720px] text-left text-sm">
        <thead>
            <tr class="border-b border-line text-xs font-medium uppercase tracking-wider text-ink-subtle">
                <th class="pb-3 pr-4 font-medium">Date</th>
                <th class="pb-3 pr-4 font-medium">Compte</th>
                <th class="pb-3 pr-4 font-medium">Opération</th>
                <th class="pb-3 pr-4 font-medium">Statut</th>
                <th class="pb-3 pr-4 font-medium">Durée</th>
                <th class="pb-3 pr-4 font-medium">Éléments</th>
                <th class="pb-3 font-medium">Erreur</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($logs as $log)
                @include('accounts.partials.sync-log-row', ['log' => $log])
            @endforeach
        </tbody>
    </table>
</div>
