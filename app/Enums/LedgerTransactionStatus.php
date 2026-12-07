<?php

namespace App\Enums;

enum LedgerTransactionStatus: string
{
    case Pending = 'pending';
    case Posted = 'posted';
    case Failed = 'failed';
}
