<?php

namespace App\Exceptions;

use Symfony\Component\HttpFoundation\Response;

class WalletAccessDeniedException extends DomainException
{
    public function __construct(string $message = 'You are not allowed to access this wallet.')
    {
        parent::__construct($message, Response::HTTP_FORBIDDEN);
    }
}
