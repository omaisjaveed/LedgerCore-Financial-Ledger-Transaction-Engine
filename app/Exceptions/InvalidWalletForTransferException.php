<?php

namespace App\Exceptions;

class InvalidWalletForTransferException extends DomainException
{
    public function __construct(string $message)
    {
        parent::__construct($message);
    }
}
