<?php

namespace App\Exceptions;

use Symfony\Component\HttpFoundation\Response;

class TransactionAlreadyReversedException extends DomainException
{
    public function __construct(string $reference)
    {
        parent::__construct(
            sprintf('Transaction "%s" has already been reversed.', $reference),
            Response::HTTP_CONFLICT,
        );
    }
}
