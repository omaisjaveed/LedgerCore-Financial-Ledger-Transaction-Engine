<?php

namespace App\Exceptions;

class TransactionNotReversibleException extends DomainException
{
    public function __construct(string $message)
    {
        parent::__construct($message);
    }
}
