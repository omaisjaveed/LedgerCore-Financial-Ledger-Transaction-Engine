# Phase 3 — Double-Entry Ledger Engine

## Purpose

Central posting service that is the **only** supported way to create journal transactions and ledger entries.

## Lifecycle

```
pending ──commit/post──► posted
   │
   └──fail─────────────► failed
```

- **pending** — balanced journal waiting to be finalized
- **posted** — immutable financial truth
- **failed** — not part of balances; kept for audit (`metadata.failure_reason`)

## Core API

```php
$ledger = app(LedgerPostingService::class);

// Atomic create + post
$txn = $ledger->post(PostJournalCommand::make(
    reference: 'TXN-...',
    currency: CurrencyCode::PKR,
    lines: [
        PostingLine::debit($fromAccountId, 300000),
        PostingLine::credit($toAccountId, 300000),
    ],
    description: 'Transfer',
    metadata: ['type' => 'wallet_transfer'],
));

// Or draft then commit/fail
$pending = $ledger->createPending(...);
$ledger->commit($pending);
$ledger->fail($pending, 'reason');
```

## Validations before post

1. At least 2 lines
2. Each `amount_minor >= 1` (positive integer only)
3. `SUM(debits) === SUM(credits)`
4. All accounts exist and are `active`
5. Every account currency matches journal currency
6. Reference is unique

Failure ⇒ exception + full DB rollback (no partial journal).

## What Phase 3 does NOT do

- Does not update `wallets.balance_minor` (Phase 4 transfer engine)
- Does not expose public transfer API yet
- Does not implement reversals (Phase 6)
