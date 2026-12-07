<?php

namespace App\Exceptions;

class InsufficientBalanceException extends DomainException
{
    public function __construct(int $availableMinor, int $requestedMinor)
    {
        parent::__construct(sprintf(
            'Insufficient balance: available=%d, requested=%d.',
            $availableMinor,
            $requestedMinor,
        ));
    }
}
