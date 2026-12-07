<?php

namespace App\Services\Reconciliation;

use App\Enums\LedgerTransactionStatus;
use App\Enums\ReconciliationFindingCode;
use App\Enums\ReconciliationFindingSeverity;
use App\Enums\ReconciliationRunStatus;
use App\Models\LedgerEntry;
use App\Models\LedgerTransaction;
use App\Models\ReconciliationFinding;
use App\Models\ReconciliationRun;
use App\Models\User;
use App\Models\Wallet;
use App\Services\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;

/**
 * Read-only integrity checker.
 * Detects mismatches and records a report — never mutates ledger history.
 */
class ReconciliationService
{
    public function __construct(
        private readonly LedgerBalanceCalculator $balances,
        private readonly AuditLogger $audit,
    ) {}

    public function run(?User $triggeredBy = null): ReconciliationRun
    {
        return DB::transaction(function () use ($triggeredBy): ReconciliationRun {
            $run = ReconciliationRun::query()->create([
                'triggered_by_user_id' => $triggeredBy?->id,
                'status' => ReconciliationRunStatus::Clean,
                'started_at' => now(),
                'finished_at' => null,
                'wallets_checked' => 0,
                'journals_checked' => 0,
                'findings_count' => 0,
                'summary' => [],
            ]);

            $findings = [];

            $wallets = Wallet::query()->with('ledgerAccount')->orderBy('id')->get();
            foreach ($wallets as $wallet) {
                $findings = [...$findings, ...$this->checkWallet($wallet)];
            }

            $journals = LedgerTransaction::query()
                ->with('entries')
                ->where('status', LedgerTransactionStatus::Posted)
                ->orderBy('id')
                ->get();

            foreach ($journals as $journal) {
                $findings = [...$findings, ...$this->checkJournal($journal)];
            }

            foreach ($findings as $finding) {
                ReconciliationFinding::query()->create([
                    'reconciliation_run_id' => $run->id,
                    ...$finding,
                ]);
            }

            $countsByCode = collect($findings)
                ->groupBy(fn (array $f) => $f['code']->value)
                ->map->count()
                ->all();

            $run->wallets_checked = $wallets->count();
            $run->journals_checked = $journals->count();
            $run->findings_count = count($findings);
            $run->status = count($findings) > 0
                ? ReconciliationRunStatus::IssuesFound
                : ReconciliationRunStatus::Clean;
            $run->finished_at = now();
            $run->summary = [
                'finding_counts_by_code' => $countsByCode,
                'error_count' => collect($findings)
                    ->where('severity', ReconciliationFindingSeverity::Error)
                    ->count(),
                'warning_count' => collect($findings)
                    ->where('severity', ReconciliationFindingSeverity::Warning)
                    ->count(),
            ];
            $run->save();

            $this->audit->log(
                'reconciliation.completed',
                $triggeredBy,
                ReconciliationRun::class,
                $run->id,
                [
                    'status' => $run->status->value,
                    'findings_count' => $run->findings_count,
                    'wallets_checked' => $run->wallets_checked,
                    'journals_checked' => $run->journals_checked,
                ],
            );

            return $run->fresh(['findings']);
        });
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function checkWallet(Wallet $wallet): array
    {
        $findings = [];

        if ($wallet->ledgerAccount === null) {
            $findings[] = [
                'severity' => ReconciliationFindingSeverity::Error,
                'code' => ReconciliationFindingCode::MissingLedgerAccount,
                'entity_type' => 'wallet',
                'entity_id' => $wallet->id,
                'message' => sprintf('Wallet %d has no linked ledger account.', $wallet->id),
                'context' => [
                    'wallet_id' => $wallet->id,
                    'currency' => $wallet->currency->value,
                    'cached_balance_minor' => $wallet->balance_minor,
                ],
            ];

            return $findings;
        }

        $ledgerBalance = $this->balances->forAccount($wallet->ledgerAccount);

        if ($ledgerBalance !== (int) $wallet->balance_minor) {
            $findings[] = [
                'severity' => ReconciliationFindingSeverity::Error,
                'code' => ReconciliationFindingCode::WalletBalanceMismatch,
                'entity_type' => 'wallet',
                'entity_id' => $wallet->id,
                'message' => sprintf(
                    'Wallet %d cached balance %d does not match ledger balance %d.',
                    $wallet->id,
                    $wallet->balance_minor,
                    $ledgerBalance,
                ),
                'context' => [
                    'wallet_id' => $wallet->id,
                    'ledger_account_id' => $wallet->ledgerAccount->id,
                    'currency' => $wallet->currency->value,
                    'cached_balance_minor' => $wallet->balance_minor,
                    'ledger_balance_minor' => $ledgerBalance,
                    'delta_minor' => $wallet->balance_minor - $ledgerBalance,
                ],
            ];
        }

        return $findings;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function checkJournal(LedgerTransaction $journal): array
    {
        $findings = [];
        $entries = $journal->entries;

        if ($entries->isEmpty()) {
            $findings[] = [
                'severity' => ReconciliationFindingSeverity::Error,
                'code' => ReconciliationFindingCode::EmptyPostedJournal,
                'entity_type' => 'ledger_transaction',
                'entity_id' => $journal->id,
                'message' => sprintf('Posted journal %s has no ledger entries.', $journal->reference),
                'context' => [
                    'reference' => $journal->reference,
                ],
            ];

            return $findings;
        }

        if (! $journal->isBalanced()) {
            $findings[] = [
                'severity' => ReconciliationFindingSeverity::Error,
                'code' => ReconciliationFindingCode::UnbalancedJournal,
                'entity_type' => 'ledger_transaction',
                'entity_id' => $journal->id,
                'message' => sprintf(
                    'Posted journal %s is unbalanced (debits=%d, credits=%d).',
                    $journal->reference,
                    $journal->totalDebitsMinor(),
                    $journal->totalCreditsMinor(),
                ),
                'context' => [
                    'reference' => $journal->reference,
                    'debits_minor' => $journal->totalDebitsMinor(),
                    'credits_minor' => $journal->totalCreditsMinor(),
                ],
            ];
        }

        if (! $journal->hasSingleCurrency()) {
            $findings[] = [
                'severity' => ReconciliationFindingSeverity::Error,
                'code' => ReconciliationFindingCode::JournalCurrencyInconsistency,
                'entity_type' => 'ledger_transaction',
                'entity_id' => $journal->id,
                'message' => sprintf(
                    'Posted journal %s mixes currencies or disagrees with journal currency.',
                    $journal->reference,
                ),
                'context' => [
                    'reference' => $journal->reference,
                    'journal_currency' => $journal->currency->value,
                    'entry_currencies' => $entries
                        ->map(fn (LedgerEntry $entry) => $entry->currency->value)
                        ->unique()
                        ->values()
                        ->all(),
                ],
            ];
        }

        foreach ($entries as $entry) {
            if ($entry->amount_minor < 1) {
                $findings[] = [
                    'severity' => ReconciliationFindingSeverity::Error,
                    'code' => ReconciliationFindingCode::InvalidEntryAmount,
                    'entity_type' => 'ledger_entry',
                    'entity_id' => $entry->id,
                    'message' => sprintf('Ledger entry %d has invalid amount_minor=%d.', $entry->id, $entry->amount_minor),
                    'context' => [
                        'ledger_transaction_id' => $journal->id,
                        'amount_minor' => $entry->amount_minor,
                    ],
                ];
            }
        }

        return $findings;
    }
}
