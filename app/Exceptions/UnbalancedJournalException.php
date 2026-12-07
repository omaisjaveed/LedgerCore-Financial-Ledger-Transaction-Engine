<?php

namespace App\Exceptions;

class UnbalancedJournalException extends DomainException
{
    public function __construct(int $debitsMinor, int $creditsMinor)
    {
        parent::__construct(sprintf(
            'Journal is unbalanced: debits=%d, credits=%d.',
            $debitsMinor,
            $creditsMinor,
        ));
    }
}
