<h1 align="center">LedgerCore</h1>
<h3 align="center">Financial Ledger &amp; Transaction Engine</h3>

<p align="center">
  <a href="#-tech-stack"><img src="https://img.shields.io/badge/PHP-8.2%2B-777BB4?style=flat-square&logo=php&logoColor=white" alt="PHP 8.2+"></a>
  <a href="#-tech-stack"><img src="https://img.shields.io/badge/Laravel-11-FF2D20?style=flat-square&logo=laravel&logoColor=white" alt="Laravel 11"></a>
  <a href="#-tech-stack"><img src="https://img.shields.io/badge/Auth-Sanctum-F05340?style=flat-square&logo=lumen&logoColor=white" alt="Sanctum"></a>
  <a href="#running-tests"><img src="https://img.shields.io/badge/Tests-PHPUnit-4F5B93?style=flat-square" alt="PHPUnit"></a>
  <a href="#license"><img src="https://img.shields.io/badge/License-MIT-green?style=flat-square" alt="License MIT"></a>
</p>

<p align="center">
A production-style double-entry ledger and wallet transaction engine built with <strong>Laravel 11</strong>, designed for financial integrity: atomic journal posting, idempotent transfers, reversals, and automated reconciliation.
</p>

---

## Features

- **Double-entry ledger engine** — every transaction posts balanced debit/credit journal entries (`UnbalancedJournalException` guards integrity)
- **Wallet management** — multi-currency wallets with lifecycle status transitions (`active`, `frozen`, `closed`) and ownership-based access control
- **Money transfers** — atomic wallet-to-wallet transfers with row-level locking to prevent race conditions
- **Idempotency** — client-supplied idempotency keys guarantee safe retries without duplicate transactions
- **Reversals** — full transaction reversal with linked reversal entries; a transaction can only be reversed once
- **Reconciliation** — scheduled reconciliation runs that compare wallet balances against ledger entries and report findings with severity levels
- **Audit logging** — immutable audit trail for all critical financial actions
- **Admin dashboard** — role-restricted (`EnsureUserIsAdmin`) admin views and endpoints
- **REST API** — Sanctum token authentication with rate limiting (`auth`, `api`, `transfers` throttles)

## Tech Stack

| Component | Choice |
|---|---|
| Framework | Laravel 11 (PHP ^8.2) |
| Authentication | Laravel Sanctum (personal access tokens) |
| Tests | PHPUnit 10 |
| Code style | Laravel Pint |

## Getting Started

### Requirements

- PHP >= 8.2
- Composer
- Node.js & npm (optional, for frontend assets)
- MySQL / SQLite

### Installation

```bash
git clone https://github.com/omaisjaveed/LedgerCore-Financial-Ledger-Transaction-Engine.git
cd LedgerCore-Financial-Ledger-Transaction-Engine

composer install
cp .env.example .env
php artisan key:generate

# configure DB credentials in .env, then:
php artisan migrate
php artisan db:seed --class=LedgerDemoSeeder   # optional demo data

php artisan serve
```

### Running Tests

```bash
php artisan test
```

## API Overview

All endpoints are prefixed with `/api` and (except auth) require a Sanctum bearer token.

### Auth

| Method | Endpoint | Description |
|---|---|---|
| POST | `/api/auth/register` | Register a user |
| POST | `/api/auth/login` | Login, receive API token |
| POST | `/api/auth/logout` | Revoke current token |
| GET | `/api/auth/me` | Current authenticated user |

### Wallets

| Method | Endpoint | Description |
|---|---|---|
| GET | `/api/wallets` | List wallets |
| POST | `/api/wallets` | Create a wallet |
| GET | `/api/wallets/{wallet}` | Wallet details |
| GET | `/api/wallets/{wallet}/balance` | Current balance |
| PATCH | `/api/wallets/{wallet}/status` | Change wallet status |

### Transfers & Transactions

| Method | Endpoint | Description |
|---|---|---|
| POST | `/api/transfers` | Wallet-to-wallet transfer (idempotent) |
| GET | `/api/transactions` | List ledger transactions |
| GET | `/api/transactions/{id}` | Transaction details |
| POST | `/api/transactions/{id}/reverse` | Reverse a transaction |
| GET | `/api/transactions/{id}/entries` | Journal entries of a transaction |
| GET | `/api/ledger-entries/{id}` | Single ledger entry |

### Reconciliation

| Method | Endpoint | Description |
|---|---|---|
| GET | `/api/reconciliations` | List reconciliation runs |
| POST | `/api/reconciliations` | Run a new reconciliation |
| GET | `/api/reconciliations/{id}` | Run details with findings |

## Domain Design

```
Wallet ── debits/credits ──> LedgerEntry ── belongs to ──> LedgerTransaction (journal)
                                                             │
                                        reversal_of ←───────┘ (self-reference, one reversal max)
                                       
ReconciliationRun ──> ReconciliationFinding   AuditLog   IdempotencyKey
```

Full phase-by-phase design documentation lives in [`docs/`](docs/):

- [Database Architecture](docs/PHASE1_DATABASE_ARCHITECTURE.md)
- [Wallet Management](docs/PHASE2_WALLET_MANAGEMENT.md)
- [Ledger Engine](docs/PHASE3_LEDGER_ENGINE.md)
- [Transfers](docs/PHASE4_TRANSFERS.md)
- [Idempotency & Concurrency](docs/PHASE5_IDEMPOTENCY_CONCURRENCY.md)
- [Reversals](docs/PHASE6_REVERSALS.md)
- [Reconciliation](docs/PHASE7_RECONCILIATION.md)
- [REST API](docs/PHASE8_REST_API.md)
- [Admin Dashboard](docs/PHASE9_ADMIN_DASHBOARD.md)
- [Audit & Security](docs/PHASE10_AUDIT_SECURITY.md)
- [Final Technical Report](docs/FINAL_TECHNICAL_REPORT.md)

## Author

**Omais Javeed** — [omaisjaveed7@gmail.com](mailto:omaisjaveed7@gmail.com)

[![GitHub](https://img.shields.io/badge/GitHub-%40omaisjaveed-181717?style=flat-square&logo=github)](https://github.com/omaisjaveed)
[![Email](https://img.shields.io/badge/Email-omaisjaveed7%40gmail.com-EA4335?style=flat-square&logo=gmail&logoColor=white)](mailto:omaisjaveed7@gmail.com)

## License

This project is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
