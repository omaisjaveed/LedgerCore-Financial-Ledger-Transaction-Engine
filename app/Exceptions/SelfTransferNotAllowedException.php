<?php

namespace App\Exceptions;

class SelfTransferNotAllowedException extends DomainException
{
    public function __construct()
    {
        parent::__construct('Self-transfers are not allowed.');
    }
}
