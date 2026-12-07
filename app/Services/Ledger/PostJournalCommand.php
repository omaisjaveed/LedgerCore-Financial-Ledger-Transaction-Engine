<?php

namespace App\Services\Ledger;

use App\Enums\CurrencyCode;
use App\Exceptions\InvalidJournalException;

final class PostJournalCommand
{
    /**
     * @param  list<PostingLine>  $lines
     * @param  array<string, mixed>|null  $metadata
     */
    public function __construct(
        public readonly string $reference,
        public readonly CurrencyCode $currency,
        public readonly array $lines,
        public readonly ?string $description = null,
        public readonly ?array $metadata = null,
        public readonly ?int $reversesLedgerTransactionId = null,
    ) {
        $reference = trim($this->reference);

        if ($reference === '') {
            throw new InvalidJournalException('Journal reference is required.');
        }

        if ($this->lines === []) {
            throw new InvalidJournalException('Journal must contain at least one entry line.');
        }

        foreach ($this->lines as $line) {
            if (! $line instanceof PostingLine) {
                throw new InvalidJournalException('All journal lines must be PostingLine instances.');
            }
        }
    }

    /**
     * @param  list<PostingLine>  $lines
     * @param  array<string, mixed>|null  $metadata
     */
    public static function make(
        string $reference,
        CurrencyCode|string $currency,
        array $lines,
        ?string $description = null,
        ?array $metadata = null,
        ?int $reversesLedgerTransactionId = null,
    ): self {
        return new self(
            reference: $reference,
            currency: $currency instanceof CurrencyCode ? $currency : CurrencyCode::from($currency),
            lines: $lines,
            description: $description,
            metadata: $metadata,
            reversesLedgerTransactionId: $reversesLedgerTransactionId,
        );
    }
}
