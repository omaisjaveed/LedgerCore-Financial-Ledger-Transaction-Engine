<?php

namespace App\Services\Transfers;

use App\Exceptions\InvalidJournalException;
use App\Models\User;

final class TransferMoneyCommand
{
    public function __construct(
        public readonly User $actor,
        public readonly int $fromWalletId,
        public readonly int $toWalletId,
        public readonly int $amountMinor,
        public readonly ?string $description = null,
        public readonly ?string $reference = null,
        public readonly ?string $idempotencyKey = null,
    ) {
        if ($this->fromWalletId < 1 || $this->toWalletId < 1) {
            throw new InvalidJournalException('Wallet ids must be positive.');
        }

        if ($this->amountMinor < 1) {
            throw new InvalidJournalException('Transfer amount_minor must be at least 1.');
        }

        if ($this->idempotencyKey !== null && trim($this->idempotencyKey) === '') {
            throw new InvalidJournalException('Idempotency key cannot be empty.');
        }
    }

    /**
     * Payload fields that define "same request" for idempotency.
     *
     * @return array<string, mixed>
     */
    public function idempotencyPayload(): array
    {
        return [
            'from_wallet_id' => $this->fromWalletId,
            'to_wallet_id' => $this->toWalletId,
            'amount_minor' => $this->amountMinor,
            'description' => $this->description,
            'reference' => $this->reference,
        ];
    }
}
