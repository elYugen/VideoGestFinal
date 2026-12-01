{{-- Une ligne du journal de synchronisation. Attend : $log (SyncLog avec account.platform). --}}
<tr class="border-b border-line last:border-0">
    <td class="py-3 pr-4 align-top">
        <p class="numeric whitespace-nowrap text-ink">{{ $log->started_at->translatedFormat('j M Y') }}</p>
        <p class="numeric text-xs text-ink-subtle">{{ $log->started_at->format('H:i:s') }}</p>
    </td>
    <td class="py-3 pr-4 align-top">
        <span class="flex items-center gap-2 whitespace-nowrap text-ink">
            <x-platform-dot :slug="$log->account->platform->slug" />
            {{ $log->account->display_name ?? $log->account->username ?? $log->account->platform->name }}
        </span>
    </td>
    <td class="py-3 pr-4 align-top">
        <p class="whitespace-nowrap text-ink">{{ $log->job_type->label() }}</p>
        <p class="text-xs text-ink-subtle">{{ $log->trigger->label() }}</p>
    </td>
    <td class="py-3 pr-4 align-top">
        <x-badge :tone="$log->status->tone()">{{ $log->status->label() }}</x-badge>
    </td>
    <td class="numeric py-3 pr-4 align-top whitespace-nowrap text-ink-muted">
        @if ($log->finished_at)
            {{ max(0, (int) $log->started_at->diffInSeconds($log->finished_at)) }} s
        @else
            —
        @endif
    </td>
    <td class="numeric py-3 pr-4 align-top text-ink-muted">{{ $log->items_processed }}</td>
    <td class="py-3 align-top">
        @if ($log->error_message)
            <p class="max-w-xs truncate text-xs text-danger" title="{{ $log->error_message }}">{{ $log->error_message }}</p>
        @else
            <span class="text-ink-subtle">—</span>
        @endif
    </td>
</tr>
