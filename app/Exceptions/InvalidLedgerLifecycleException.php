<?php

namespace App\Exceptions;

class InvalidLedgerLifecycleException extends DomainException
{
    public function __construct(string $message)
    {
        parent::__construct($message);
    }
}
