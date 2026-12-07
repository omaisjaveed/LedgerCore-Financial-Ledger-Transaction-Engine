# LedgerCore — Final Technical Report

## What this project is

A **simulated** financial ledger & wallet engine (no real banks/payments). Money is stored as **integer paisa** (PKR × 100). The **ledger journal** is the source of truth; wallet `balance_minor` is a cache updated only with balanced postings.

## Architecture (simple)

```
API (Sanctum) / Admin (session)
        ↓
 Controllers (thin) → Form Requests → Policies
        ↓
 Services (transfer, reverse, post, reconcile, idempotency)
        ↓
 MySQL: wallets · ledger_accounts · ledger_transactions · ledger_entries
         + idempotency_keys · reconciliation_* · audit_logs
```

### Financial invariants

1. No floats for money  
2. Never change balance without ledger entries  
3. Posted journal: total debits = total credits  
4. Posted entries/journals are not edited or deleted — reverse with a new journal  
5. One currency per journal  
6. Concurrent transfers lock wallets in sorted id order  

## How to run locally (XAMPP)

```bash
composer install
cp .env.example .env   # if needed
php artisan key:generate
# set DB_* to MySQL database ledgercore
php artisan migrate --seed
php artisan serve
```

- Admin UI: `http://127.0.0.1:8000/admin/login`  
  - `admin@ledgercore.test` / `password`  
- API: `POST /api/auth/login` then `Authorization: Bearer {token}`  
- Demo users: `ali@ledgercore.test`, `ahmed@ledgercore.test` / `password`  
- Tests: `php artisan test`  
- Optional CSS build: `npm install && npm run build` (CDN fallback works without it)

## Limitations

- Simulated balances only — not a payment processor  
- No Redis; rate limits / queues use default drivers  
- User-facing Blade portal not built (API + admin only)  
- Multi-currency wallets exist per user, but FX conversion is out of scope  
- Tailwind local build may need working npm network  

## Admin tabs — simple meaning

| Tab | Simple words |
|-----|----------------|
| **Overview** | Home page: kitne users/wallets, kitna paisa move hua, recent activity, recon alerts |
| **Users** | Kon-kon se log registered hain (password nahi dikhta) |
| **Wallets** | Har user ke purses — balance (cache) + status (active/suspended/closed) |
| **Ledger accounts** | Accounting books linked to wallets (liability accounts) |
| **Transactions** | Journals: har transfer/opening ek balanced record |
| **Ledger entries** | Har journal ke debit/credit lines (immutable) |
| **Reversals** | Galat transfer undo — naya opposite journal, purana delete nahi |
| **Reconciliation** | Check: cache vs ledger match? Broken journals? Sirf report, auto-fix nahi |
| **Audit logs** | Kaun ne kya important kaam kiya (login, transfer, reverse, recon…) |

## Phases delivered

1 DB architecture → 2 Wallets → 3 Ledger engine → 4 Transfers → 5 Idempotency/concurrency → 6 Reversals → 7 Reconciliation → 8 REST+Sanctum → 9 Admin dashboard → 10 Audit/security/final report
