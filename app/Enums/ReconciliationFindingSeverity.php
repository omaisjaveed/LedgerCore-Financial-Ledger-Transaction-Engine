<?php

namespace App\Enums;

enum ReconciliationFindingSeverity: string
{
    case Info = 'info';
    case Warning = 'warning';
    case Error = 'error';
}
