<?php

namespace App\Services\Reconciliation;

use App\Enums\LedgerAccountType;
use App\Enums\LedgerEntryDirection;
use App\Enums\LedgerTransactionStatus;
use App\Models\LedgerAccount;
use Illuminate\Support\Facades\DB;

/**
 * Derives account balances from posted ledger entries only.
 *
 * Liability/Equity/Revenue: credit increases, debit decreases
 * Asset/Expense: debit increases, credit decreases
 */
class LedgerBalanceCalculator
{
    public function forAccount(LedgerAccount $account): int
    {
        $totals = DB::table('ledger_entries as e')
            ->join('ledger_transactions as t', 't.id', '=', 'e.ledger_transaction_id')
            ->where('e.ledger_account_id', $account->id)
            ->where('t.status', LedgerTransactionStatus::Posted->value)
            ->selectRaw(
                'COALESCE(SUM(CASE WHEN e.direction = ? THEN e.amount_minor ELSE 0 END), 0) as debit_total,
                 COALESCE(SUM(CASE WHEN e.direction = ? THEN e.amount_minor ELSE 0 END), 0) as credit_total',
                [
                    LedgerEntryDirection::Debit->value,
                    LedgerEntryDirection::Credit->value,
                ],
            )
            ->first();

        $debits = (int) ($totals->debit_total ?? 0);
        $credits = (int) ($totals->credit_total ?? 0);

        return $this->signedBalance($account->type, $debits, $credits);
    }

    public function signedBalance(LedgerAccountType $type, int $debits, int $credits): int
    {
        return match ($type) {
            LedgerAccountType::Asset, LedgerAccountType::Expense => $debits - $credits,
            LedgerAccountType::Liability, LedgerAccountType::Equity, LedgerAccountType::Revenue => $credits - $debits,
        };
    }
}
