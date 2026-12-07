<?php

namespace App\Enums;

enum ReconciliationRunStatus: string
{
    case Clean = 'clean';
    case IssuesFound = 'issues_found';
}
