# Phase 2 — Wallet & Account Management

## What this phase adds

Users can create wallets, read their own balances, and change wallet status. Every new wallet gets a matching **liability** ledger account in the same DB transaction.

## Important rules

1. New wallets always start at `balance_minor = 0`
2. `balance_minor` is **not mass-assignable** — no arbitrary balance updates via request/create arrays
3. One wallet per user per currency (DB unique + service check)
4. Users may only view/update their own wallets (`WalletPolicy` + `WalletAccessService`)
5. Status transitions:
   - `active` → `suspended` | `closed`
   - `suspended` → `active` | `closed`
   - `closed` → (terminal, no reopen)
6. Ledger account status mirrors wallet status

## Endpoints (auth required)

| Method | Path | Purpose |
|--------|------|---------|
| GET | `/api/wallets` | List own wallets |
| POST | `/api/wallets` | Create wallet + ledger account |
| GET | `/api/wallets/{id}` | Wallet details |
| GET | `/api/wallets/{id}/balance` | Cached balance |
| PATCH | `/api/wallets/{id}/status` | Change status |

Example create body:

```json
{ "currency": "PKR" }
```

## Architecture

- Controllers stay thin
- Business rules live in `app/Services/Wallets/*`
- Validation in Form Requests
- Authorization in `WalletPolicy`
- Domain errors as typed exceptions under `app/Exceptions`

Balance cache remains a cache. Ledger posting/transfers arrive in Phases 3–4.
