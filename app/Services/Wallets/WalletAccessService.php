<?php

namespace App\Services\Wallets;

use App\Exceptions\WalletAccessDeniedException;
use App\Exceptions\WalletNotFoundException;
use App\Models\User;
use App\Models\Wallet;

class WalletAccessService
{
    public function assertCanManage(User $actor, Wallet $wallet): void
    {
        if ((int) $wallet->user_id !== (int) $actor->id) {
            throw new WalletAccessDeniedException();
        }
    }

    public function findOwnedOrFail(User $actor, int $walletId): Wallet
    {
        $wallet = Wallet::query()->with('ledgerAccount')->find($walletId);

        if ($wallet === null) {
            throw new WalletNotFoundException();
        }

        $this->assertCanManage($actor, $wallet);

        return $wallet;
    }
}
