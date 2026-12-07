<?php

namespace App\Services\Transfers;

use App\Models\LedgerTransaction;
use App\Models\Wallet;

final class TransferResult
{
    public function __construct(
        public readonly LedgerTransaction $ledgerTransaction,
        public readonly Wallet $fromWallet,
        public readonly Wallet $toWallet,
        public readonly bool $replayed = false,
    ) {}

    public function reference(): string
    {
        return $this->ledgerTransaction->reference;
    }
}
