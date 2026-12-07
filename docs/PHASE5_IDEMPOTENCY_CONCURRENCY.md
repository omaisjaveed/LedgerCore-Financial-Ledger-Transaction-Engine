# Phase 5 — Idempotency & Concurrency

## Idempotency

Header: `Idempotency-Key`

Scoped by: `(user_id, operation=transfers, key)` — unique in DB.

| Case | Result |
|------|--------|
| New key | Run transfer, store hash + ledger id, HTTP 201 |
| Same key + same payload | Replay original result, HTTP 200, `replayed=true` |
| Same key + different payload | HTTP 409 Conflict |

Payload hash includes: `from_wallet_id`, `to_wallet_id`, `amount_minor`, `description`, `reference`.

## Concurrency

1. Idempotency row locked with `lockForUpdate` when claimed
2. Wallets locked in ascending id order
3. Ledger accounts locked in ascending id order
4. Balance check happens **after** locks (no TOCTOU double-spend)

Concurrent workers (`tests/Concurrent/transfer_worker.php`) verify MySQL row locks under parallel PHP processes.
