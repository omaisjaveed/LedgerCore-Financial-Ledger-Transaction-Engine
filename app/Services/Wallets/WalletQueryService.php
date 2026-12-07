<?php

namespace App\Services\Wallets;

use App\Models\User;
use App\Models\Wallet;
use App\Support\Money;
use Illuminate\Database\Eloquent\Collection;

class WalletQueryService
{
    public function __construct(
        private readonly WalletAccessService $access,
    ) {}

    /**
     * @return Collection<int, Wallet>
     */
    public function listForUser(User $user): Collection
    {
        return $user->wallets()
            ->with('ledgerAccount')
            ->orderBy('id')
            ->get();
    }

    public function getOwnedWallet(User $actor, int $walletId): Wallet
    {
        return $this->access->findOwnedOrFail($actor, $walletId);
    }

    /**
     * Cached wallet balance. Ledger remains the financial source of truth (Phase 3/7).
     */
    public function getBalance(User $actor, int $walletId): Money
    {
        return $this->access->findOwnedOrFail($actor, $walletId)->balance();
    }
}
