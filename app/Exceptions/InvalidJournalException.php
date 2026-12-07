<?php

namespace App\Exceptions;

class InvalidJournalException extends DomainException
{
    public function __construct(string $message)
    {
        parent::__construct($message);
    }
}
