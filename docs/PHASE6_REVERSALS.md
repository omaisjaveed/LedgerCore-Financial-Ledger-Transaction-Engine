# Phase 6 — Transaction Reversal

## Rule

Never delete or edit a posted journal. Create a **new compensating journal**.

## Linkage

`ledger_transactions.reverses_ledger_transaction_id`

- Unique → at most one reversal per original
- Original rows stay untouched

## Transfer reverse side effects

If original metadata `type=wallet_transfer`:

1. Lock wallets
2. Ensure receiver still has the amount
3. Restore caches: sender `+= amount`, receiver `-= amount`
4. Post flipped debit/credit lines

## API

`POST /api/transactions/{id}/reverse`

```json
{ "reason": "optional", "reference": "optional unique ref" }
```
