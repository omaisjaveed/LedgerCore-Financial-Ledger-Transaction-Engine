<?php

namespace Tests\Unit;

use App\Enums\WalletStatus;
use App\Exceptions\InvalidWalletStatusTransitionException;
use App\Services\Wallets\WalletStatusTransition;
use PHPUnit\Framework\TestCase;

class WalletStatusTransitionTest extends TestCase
{
    public function test_active_can_move_to_suspended_or_closed(): void
    {
        WalletStatusTransition::assertCanTransition(WalletStatus::Active, WalletStatus::Suspended);
        WalletStatusTransition::assertCanTransition(WalletStatus::Active, WalletStatus::Closed);

        $this->assertTrue(true);
    }

    public function test_closed_wallet_cannot_reopen(): void
    {
        $this->expectException(InvalidWalletStatusTransitionException::class);

        WalletStatusTransition::assertCanTransition(WalletStatus::Closed, WalletStatus::Active);
    }
}
