<?php

namespace App\Policies;

use App\Models\LedgerTransaction;
use App\Models\User;
use App\Models\Wallet;

class LedgerTransactionPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, LedgerTransaction $transaction): bool
    {
        return $this->userParticipates($user, $transaction);
    }

    public function reverse(User $user, LedgerTransaction $transaction): bool
    {
        $metadata = $transaction->metadata ?? [];
        $fromWalletId = $metadata['from_wallet_id'] ?? null;

        if ($fromWalletId !== null) {
            $wallet = Wallet::query()->find((int) $fromWalletId);

            if ($wallet !== null && (int) $wallet->user_id === (int) $user->id) {
                return true;
            }
        }

        return (int) ($metadata['actor_user_id'] ?? 0) === (int) $user->id;
    }

    private function userParticipates(User $user, LedgerTransaction $transaction): bool
    {
        return $transaction->entries()
            ->whereHas('account.wallet', fn ($q) => $q->where('user_id', $user->id))
            ->exists();
    }
}
