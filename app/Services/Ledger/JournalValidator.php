<?php

namespace App\Services\Ledger;

use App\Enums\CurrencyCode;
use App\Enums\LedgerAccountStatus;
use App\Enums\LedgerEntryDirection;
use App\Exceptions\CurrencyMismatchException;
use App\Exceptions\InvalidJournalException;
use App\Exceptions\UnbalancedJournalException;
use App\Models\LedgerAccount;
use Illuminate\Support\Collection;

final class JournalValidator
{
    /**
     * @param  list<PostingLine>  $lines
     * @return Collection<int, LedgerAccount>
     */
    public function validateForPosting(CurrencyCode $currency, array $lines): Collection
    {
        if (count($lines) < 2) {
            throw new InvalidJournalException('A journal must have at least two entry lines.');
        }

        $accountIds = collect($lines)
            ->map(fn (PostingLine $line) => $line->ledgerAccountId)
            ->unique()
            ->values();

        /** @var Collection<int, LedgerAccount> $accounts */
        $accounts = LedgerAccount::query()
            ->whereIn('id', $accountIds->all())
            ->get()
            ->keyBy('id');

        if ($accounts->count() !== $accountIds->count()) {
            throw new InvalidJournalException('One or more ledger accounts do not exist.');
        }

        foreach ($lines as $line) {
            /** @var LedgerAccount $account */
            $account = $accounts->get($line->ledgerAccountId);

            if ($account->currency !== $currency) {
                throw new CurrencyMismatchException(sprintf(
                    'Account %s is %s but journal currency is %s.',
                    $account->code,
                    $account->currency->value,
                    $currency->value,
                ));
            }

            if ($account->status !== LedgerAccountStatus::Active) {
                throw new InvalidJournalException(sprintf(
                    'Account %s is %s and cannot receive postings.',
                    $account->code,
                    $account->status->value,
                ));
            }
        }

        $this->assertBalanced($lines);

        return $accounts;
    }

    /**
     * @param  list<PostingLine>  $lines
     */
    public function assertBalanced(array $lines): void
    {
        $debits = 0;
        $credits = 0;

        foreach ($lines as $line) {
            if ($line->direction === LedgerEntryDirection::Debit) {
                $debits += $line->amountMinor;
            } else {
                $credits += $line->amountMinor;
            }
        }

        if ($debits !== $credits) {
            throw new UnbalancedJournalException($debits, $credits);
        }

        if ($debits === 0) {
            throw new InvalidJournalException('Journal totals must be greater than zero.');
        }
    }
}
