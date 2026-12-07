<?php

namespace App\Enums;

enum ReconciliationFindingCode: string
{
    case WalletBalanceMismatch = 'WALLET_BALANCE_MISMATCH';
    case MissingLedgerAccount = 'MISSING_LEDGER_ACCOUNT';
    case UnbalancedJournal = 'UNBALANCED_JOURNAL';
    case EmptyPostedJournal = 'EMPTY_POSTED_JOURNAL';
    case JournalCurrencyInconsistency = 'JOURNAL_CURRENCY_INCONSISTENCY';
    case InvalidEntryAmount = 'INVALID_ENTRY_AMOUNT';
}
