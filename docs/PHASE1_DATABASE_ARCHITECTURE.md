# Phase 1 — Database Architecture & Double-Entry Primer

## Goal

Build the financial foundation for LedgerCore: wallets, ledger accounts, journal transactions, and immutable ledger entries — all using integer minor units (paisa for PKR).

## Why double-entry?

A wallet balance alone can lie (bugs, partial updates, race conditions).

A **ledger** records every movement as a journal:

- At least one **debit** line
- At least one **credit** line
- For a posted journal: `SUM(debits) === SUM(credits)`

Example — Ali sends Rs. 3,000 to Ahmed:

| Account | Direction | Amount (paisa) |
|---------|-----------|----------------|
| Ali wallet liability | debit | 300000 |
| Ahmed wallet liability | credit | 300000 |

User wallets are **liability** accounts: the system owes the user that money.

- Credit liability → user balance increases
- Debit liability → user balance decreases

## Source of truth vs cache

| Layer | Role |
|-------|------|
| `ledger_entries` | Financial source of truth |
| `wallets.balance_minor` | Cached balance for fast reads; must stay reconcilable with the ledger |

Never change `balance_minor` without corresponding ledger entries (enforced in later phases).

## Schema

```
users
  └── wallets (user_id + currency UNIQUE)
        └── ledger_accounts (one liability account per wallet/currency)
              └── ledger_entries
                    └── ledger_transactions (journal header, unique reference)
```

### `wallets`

- `currency` — ISO-like code (`PKR`)
- `balance_minor` — bigint cache in paisa
- `status` — `active` | `suspended` | `closed`

### `ledger_accounts`

- Linked to a wallet (nullable for system accounts such as opening clearing)
- `type` — `asset` | `liability` | `equity` | `revenue` | `expense`
- `code` — unique stable identifier
- `currency`, `status`

### `ledger_transactions`

- Journal header
- Unique `reference`
- `status` — `pending` | `posted` | `failed`
- Single `currency` for the whole journal
- `metadata` JSON for non-financial context
- `posted_at` when status becomes posted

### `ledger_entries`

- Journal lines (many per transaction)
- `direction` — `debit` | `credit`
- `amount_minor` — always positive unsigned bigint
- `currency` — must match parent transaction (validated in posting engine later)
- No `updated_at` — entries are append-only after posting
- Model guards block updates; posted entries cannot be deleted

## Financial invariants (Phase 1 foundation)

1. Money is integer minor units — never floats
2. Each journal can have multiple entries
3. Posted journals must balance (checked in tests; posting service in Phase 3)
4. One currency per journal
5. Unique transaction references
6. Posted entries are immutable
7. Wallet balances are caches, not the ledger itself

## Demo seed (`LedgerDemoSeeder`)

1. Ali opens with Rs. 10,000 (1,000,000 paisa)
2. Ahmed opens with Rs. 5,000 (500,000 paisa)
3. Opening balances are themselves balanced journals against `SYSTEM-OPENING-CLEARING-PKR`
4. Transfer journal `TXN-ALI-TO-AHMED-3000` posts debit Ali / credit Ahmed for 300,000 paisa
5. Cached balances become Ali 700,000 and Ahmed 800,000

## What Phase 1 does **not** include

- Transfer API / posting service (Phases 3–4)
- Idempotency & concurrency locks (Phase 5)
- Reversals (Phase 6)
- Reconciliation reports (Phase 7)
- Sanctum APIs / admin UI (Phases 8–9)
