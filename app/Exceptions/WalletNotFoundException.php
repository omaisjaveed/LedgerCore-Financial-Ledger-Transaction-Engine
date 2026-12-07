<?php

namespace App\Exceptions;

use Symfony\Component\HttpFoundation\Response;

class WalletNotFoundException extends DomainException
{
    public function __construct(string $message = 'Wallet not found.')
    {
        parent::__construct($message, Response::HTTP_NOT_FOUND);
    }
}
