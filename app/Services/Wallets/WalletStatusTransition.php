<?php

namespace App\Services\Wallets;

use App\Enums\WalletStatus;
use App\Exceptions\InvalidWalletStatusTransitionException;

/**
 * Closed is terminal. Active <-> Suspended is allowed. Either can move to Closed.
 */
final class WalletStatusTransition
{
    public static function assertCanTransition(WalletStatus $from, WalletStatus $to): void
    {
        if ($from === $to) {
            return;
        }

        $allowed = match ($from) {
            WalletStatus::Active => [WalletStatus::Suspended, WalletStatus::Closed],
            WalletStatus::Suspended => [WalletStatus::Active, WalletStatus::Closed],
            WalletStatus::Closed => [],
        };

        if (! in_array($to, $allowed, true)) {
            throw new InvalidWalletStatusTransitionException($from, $to);
        }
    }
}
