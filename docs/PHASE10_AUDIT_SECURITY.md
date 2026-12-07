# Phase 10 — Audit, Security & Final Testing

## Audit events

| Action | When |
|--------|------|
| `admin.login` / `admin.logout` | Admin session auth |
| `wallet.created` | New wallet |
| `wallet.status_changed` | Status transition |
| `transfer.completed` | Successful (non-replay) transfer |
| `transfer.reversed` | Compensating reversal posted |
| `reconciliation.completed` | Any recon run finished |

Context JSON never stores passwords or tokens.

## Security controls verified

- Sanctum for API; session + `admin` middleware for dashboard
- Policies for wallets/transactions; recon API admin-only
- `role` and `balance_minor` not mass-assignable
- Form Requests + DomainException JSON envelope
- Rate limits: auth / api / transfers
- Idempotency + row locks for concurrent transfers
- Posted ledger fields immutable; reversals are new journals
- Reconciliation detect-only

## Tests

Run: `php artisan test`

Critical coverage includes transfers, idempotency, concurrency, reversals, reconciliation, API auth, admin RBAC, and security hardening.
