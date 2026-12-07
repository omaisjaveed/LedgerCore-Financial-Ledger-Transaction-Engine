<?php

namespace App\Exceptions;

use App\Enums\WalletStatus;

class InvalidWalletStatusTransitionException extends DomainException
{
    public function __construct(WalletStatus $from, WalletStatus $to)
    {
        parent::__construct(
            sprintf('Cannot change wallet status from %s to %s.', $from->value, $to->value),
        );
    }
}
