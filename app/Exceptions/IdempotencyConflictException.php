<?php

namespace App\Exceptions;

use Symfony\Component\HttpFoundation\Response;

class IdempotencyConflictException extends DomainException
{
    public function __construct(string $message = 'Idempotency key was reused with a different payload.')
    {
        parent::__construct($message, Response::HTTP_CONFLICT);
    }
}
