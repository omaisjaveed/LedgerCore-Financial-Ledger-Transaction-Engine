<?php

namespace App\Services\Wallets;

use App\Enums\CurrencyCode;
use App\Enums\LedgerAccountStatus;
use App\Enums\LedgerAccountType;
use App\Enums\WalletStatus;
use App\Exceptions\WalletAlreadyExistsException;
use App\Models\LedgerAccount;
use App\Models\User;
use App\Models\Wallet;
use App\Services\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;

/**
 * Creates a wallet at zero balance and its liability ledger account atomically.
 * Balance can only increase later through the ledger posting engine (Phase 3+).
 */
class CreateWalletService
{
    public function __construct(
        private readonly AuditLogger $audit,
    ) {}

    public function handle(User $owner, CurrencyCode $currency): Wallet
    {
        if ($owner->wallets()->where('currency', $currency->value)->exists()) {
            throw new WalletAlreadyExistsException($currency);
        }

        return DB::transaction(function () use ($owner, $currency): Wallet {
            $wallet = new Wallet([
                'user_id' => $owner->id,
                'currency' => $currency,
                'status' => WalletStatus::Active,
            ]);

            // balance_minor is intentionally not mass-assignable; DB default is 0.
            $wallet->save();

            LedgerAccount::query()->create([
                'wallet_id' => $wallet->id,
                'code' => sprintf('WALLET-%d-%s', $wallet->id, $currency->value),
                'name' => sprintf('%s %s Wallet Liability', $owner->name, $currency->value),
                'type' => LedgerAccountType::Liability,
                'currency' => $currency,
                'status' => LedgerAccountStatus::Active,
            ]);

            $this->audit->log(
                'wallet.created',
                $owner,
                Wallet::class,
                $wallet->id,
                [
                    'currency' => $currency->value,
                ],
            );

            return $wallet->fresh(['ledgerAccount']);
        });
    }
}
