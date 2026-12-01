<?php

namespace App\Http\Controllers;

use App\Enums\SyncStatus;
use App\Http\Requests\SyncLogIndexRequest;
use App\Models\SocialAccount;
use App\Models\SyncLog;
use Illuminate\View\View;

/**
 * Historique des synchronisations, filtrable par compte et par statut.
 */
class SyncLogController extends Controller
{
    public function index(SyncLogIndexRequest $request): View
    {
        $filters = $request->validated();

        $logs = SyncLog::query()
            ->with('account.platform')
            ->when($filters['account'] ?? null, fn ($query, $accountId) => $query->where('social_account_id', $accountId))
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->latest('started_at')
            ->paginate(25)
            ->withQueryString();

        return view('accounts.sync-logs', [
            'logs' => $logs,
            'filters' => $filters,
            'accounts' => SocialAccount::query()->with('platform')->orderBy('social_platform_id')->get(),
            'statuses' => SyncStatus::cases(),
        ]);
    }
}
