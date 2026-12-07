<?php

namespace App\Services\Wallets;

use App\Enums\LedgerAccountStatus;
use App\Enums\WalletStatus;
use App\Exceptions\DomainException;
use App\Models\User;
use App\Models\Wallet;
use App\Services\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;

class ChangeWalletStatusService
{
    public function __construct(
        private readonly WalletAccessService $access,
        private readonly AuditLogger $audit,
    ) {}

    public function handle(User $actor, Wallet $wallet, WalletStatus $status): Wallet
    {
        $this->access->assertCanManage($actor, $wallet);

        if ($wallet->status === WalletStatus::Closed) {
            throw new DomainException('Closed wallets cannot change status.');
        }

        WalletStatusTransition::assertCanTransition($wallet->status, $status);

        return DB::transaction(function () use ($actor, $wallet, $status): Wallet {
            $from = $wallet->status->value;
            $wallet->status = $status;
            $wallet->save();

            $account = $wallet->ledgerAccount;

            if ($account !== null) {
                $account->status = match ($status) {
                    WalletStatus::Active => LedgerAccountStatus::Active,
                    WalletStatus::Suspended => LedgerAccountStatus::Suspended,
                    WalletStatus::Closed => LedgerAccountStatus::Closed,
                };
                $account->save();
            }

            $this->audit->log(
                'wallet.status_changed',
                $actor,
                Wallet::class,
                $wallet->id,
                [
                    'from' => $from,
                    'to' => $status->value,
                ],
            );

            return $wallet->fresh(['ledgerAccount']);
        });
    }
}
