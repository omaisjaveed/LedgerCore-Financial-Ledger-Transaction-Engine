<?php

namespace App\Exceptions;

class CurrencyMismatchException extends DomainException
{
    public function __construct(string $message = 'Currency mismatch in journal transaction.')
    {
        parent::__construct($message);
    }
}
