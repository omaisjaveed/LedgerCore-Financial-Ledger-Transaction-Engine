<?php

namespace App\Services\Admin;

use App\Enums\LedgerEntryDirection;
use App\Enums\LedgerTransactionStatus;
use App\Enums\ReconciliationRunStatus;
use App\Models\LedgerEntry;
use App\Models\LedgerTransaction;
use App\Models\ReconciliationRun;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Support\Collection;

final class AdminDashboardService
{
    /**
     * @return array<string, mixed>
     */
    public function overview(): array
    {
        $postedVolume = (int) LedgerEntry::query()
            ->whereHas('transaction', fn ($q) => $q
                ->where('status', LedgerTransactionStatus::Posted)
                ->whereNull('reverses_ledger_transaction_id'))
            ->where('direction', LedgerEntryDirection::Debit)
            ->sum('amount_minor');

        return [
            'total_users' => User::query()->count(),
            'total_wallets' => Wallet::query()->count(),
            'total_volume_minor' => $postedVolume,
            'posted_transactions' => LedgerTransaction::query()
                ->where('status', LedgerTransactionStatus::Posted)
                ->count(),
            'failed_transactions' => LedgerTransaction::query()
                ->where('status', LedgerTransactionStatus::Failed)
                ->count(),
            'reversed_transactions' => LedgerTransaction::query()
                ->whereNotNull('reverses_ledger_transaction_id')
                ->count(),
            'open_recon_alerts' => ReconciliationRun::query()
                ->where('status', '!=', ReconciliationRunStatus::Clean)
                ->where('findings_count', '>', 0)
                ->count(),
            'recent_transactions' => LedgerTransaction::query()
                ->with('reversal')
                ->latest('id')
                ->limit(8)
                ->get(),
            'recent_findings' => ReconciliationRun::query()
                ->withCount('findings')
                ->latest('id')
                ->limit(5)
                ->get(),
        ];
    }

    /**
     * @return Collection<int, LedgerTransaction>
     */
    public function recentActivity(int $limit = 15): Collection
    {
        return LedgerTransaction::query()
            ->latest('id')
            ->limit($limit)
            ->get();
    }
}
