<?php

namespace App\Services\Ledger;

use App\Enums\LedgerEntryDirection;
use App\Exceptions\InvalidJournalException;

/**
 * One debit or credit line in a journal.
 * Amount is always a positive integer in minor units.
 */
final class PostingLine
{
    public function __construct(
        public readonly int $ledgerAccountId,
        public readonly LedgerEntryDirection $direction,
        public readonly int $amountMinor,
        public readonly ?string $description = null,
    ) {
        if ($this->ledgerAccountId < 1) {
            throw new InvalidJournalException('Ledger account id must be positive.');
        }

        if ($this->amountMinor < 1) {
            throw new InvalidJournalException('Entry amount_minor must be at least 1.');
        }
    }

    public static function debit(int $ledgerAccountId, int $amountMinor, ?string $description = null): self
    {
        return new self($ledgerAccountId, LedgerEntryDirection::Debit, $amountMinor, $description);
    }

    public static function credit(int $ledgerAccountId, int $amountMinor, ?string $description = null): self
    {
        return new self($ledgerAccountId, LedgerEntryDirection::Credit, $amountMinor, $description);
    }
}
