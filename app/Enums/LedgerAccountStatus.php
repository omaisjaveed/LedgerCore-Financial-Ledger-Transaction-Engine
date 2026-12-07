<?php

namespace App\Enums;

enum LedgerAccountStatus: string
{
    case Active = 'active';
    case Suspended = 'suspended';
    case Closed = 'closed';
}
