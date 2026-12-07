# Phase 7 — Reconciliation Engine

## Purpose

Compare **ledger truth** vs **wallet cache**, and scan posted journals for integrity issues.

**Never** silently rewrites ledger history. It only reports.

## Checks

| Code | Meaning |
|------|---------|
| `WALLET_BALANCE_MISMATCH` | cache ≠ ledger-derived balance |
| `MISSING_LEDGER_ACCOUNT` | wallet has no account |
| `UNBALANCED_JOURNAL` | posted journal debits ≠ credits |
| `EMPTY_POSTED_JOURNAL` | posted journal with no entries |
| `JOURNAL_CURRENCY_INCONSISTENCY` | mixed/mismatched currencies |
| `INVALID_ENTRY_AMOUNT` | non-positive amount |

## Liability wallet math

`ledger_balance = SUM(credits) - SUM(debits)` for **posted** entries only.

## API

- `POST /api/reconciliations` — run
- `GET /api/reconciliations` — list
- `GET /api/reconciliations/{id}` — report + findings
