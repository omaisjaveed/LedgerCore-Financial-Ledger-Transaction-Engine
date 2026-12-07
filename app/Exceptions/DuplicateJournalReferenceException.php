<?php

namespace App\Exceptions;

class DuplicateJournalReferenceException extends DomainException
{
    public function __construct(string $reference)
    {
        parent::__construct(sprintf('Journal reference "%s" already exists.', $reference));
    }
}
