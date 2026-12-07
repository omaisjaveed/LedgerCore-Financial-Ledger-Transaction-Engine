# Phase 8 — REST API + Sanctum

## Purpose

Expose the ledger engine over a consistent JSON REST API with token auth, policies, pagination, and rate limits.

## Auth (Sanctum)

| Method | Path | Auth | Notes |
|--------|------|------|-------|
| POST | `/api/auth/register` | Public | Returns Bearer token |
| POST | `/api/auth/login` | Public | Returns Bearer token |
| POST | `/api/auth/logout` | Bearer | Deletes current token |
| GET | `/api/auth/me` | Bearer | Current user |

Header: `Authorization: Bearer {token}`

## Envelope

Success:

```json
{ "success": true, "message": "...", "data": { } }
```

Error:

```json
{ "success": false, "message": "...", "errors": null }
```

Validation errors include Laravel `errors` map. Domain failures use HTTP 4xx with the same envelope.

## Endpoints

| Method | Path | Notes |
|--------|------|-------|
| GET | `/api/wallets` | Own wallets |
| POST | `/api/wallets` | Create (one per currency) |
| GET | `/api/wallets/{id}` | Detail + ledger account |
| GET | `/api/wallets/{id}/balance` | Cache balance (minor units) |
| PATCH | `/api/wallets/{id}/status` | `active` / `suspended` / `closed` |
| POST | `/api/transfers` | Optional `Idempotency-Key` header |
| GET | `/api/transactions` | Paginated history (participant only) |
| GET | `/api/transactions/{id}` | Detail + entries |
| POST | `/api/transactions/{id}/reverse` | Compensating journal |
| GET | `/api/transactions/{id}/entries` | Paginated entries |
| GET | `/api/ledger-entries/{id}` | Single entry |
| GET/POST | `/api/reconciliations` | Detect-only runs |
| GET | `/api/reconciliations/{id}` | Run + findings |

## Rate limits

| Limiter | Scope |
|---------|--------|
| `auth` | 10/min per IP (register/login) |
| `api` | 60/min per user/IP |
| `transfers` | 20/min per user (on top of `api`) |

## Policies

- **Wallet**: owner only for view/update
- **LedgerTransaction**: participant can view; sender/actor can reverse

## Money

All amounts are integer **minor units** (PKR paisa). No floats.

## Status codes (common)

| Code | When |
|------|------|
| 200 | OK / idempotent replay |
| 201 | Created |
| 401 | Missing/invalid token |
| 403 | Policy denied |
| 409 | Idempotency conflict / already reversed |
| 422 | Validation or domain rule |
| 429 | Rate limited |
