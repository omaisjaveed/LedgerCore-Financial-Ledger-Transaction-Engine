<?php

namespace App\Exceptions;

use App\Enums\CurrencyCode;

class WalletAlreadyExistsException extends DomainException
{
    public function __construct(CurrencyCode $currency)
    {
        parent::__construct(
            sprintf('A %s wallet already exists for this user.', $currency->value),
        );
    }
}
