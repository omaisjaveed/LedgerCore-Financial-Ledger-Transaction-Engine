# Phase 4 — Money Transfer Engine

## What it does

Moves value from one wallet to another **atomically**:

1. Lock sender + receiver wallets (`lockForUpdate`, sorted by id)
2. Lock both ledger accounts (sorted by id)
3. Validate ownership, status, currency, balance, no self-transfer
4. Post balanced debit/credit journal via `LedgerPostingService`
5. Update cached `balance_minor` on both wallets
6. Commit — or roll back everything on any failure

## Why lock order matters

If Transfer A locks wallet 1 then 2, and Transfer B locks 2 then 1, MySQL can deadlock.

We always lock by **ascending id**, so concurrent transfers take locks in the same order.

## Liability account reminder

User wallets are liabilities:

- Debit sender → balance decreases
- Credit receiver → balance increases

## API

`POST /api/transfers` (auth required)

```json
{
  "from_wallet_id": 1,
  "to_wallet_id": 2,
  "amount_minor": 300000,
  "description": "Optional",
  "reference": "Optional unique ref"
}
```

## Not included yet

- Idempotency-Key (Phase 5)
- Concurrent stress suite beyond locking design (Phase 5 expands)
- Reversals (Phase 6)
