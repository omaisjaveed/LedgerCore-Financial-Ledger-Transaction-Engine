# Phase 9 — Admin Dashboard

## Purpose

Session-based Blade + Tailwind admin console for operators. API tokens (Sanctum) remain for programmatic access; the admin UI uses the `web` guard + `admin` role.

## Access

| Item | Value |
|------|--------|
| URL | `/admin/login` |
| Demo admin | `admin@ledgercore.test` / `password` |
| Middleware | `auth` + `admin` |

Regular users cannot open admin pages (403). Guests are redirected to login.

## Pages

1. Overview — totals, volume, failed/posted/reversed counts, recent activity, recon alerts  
2. Users  
3. Wallets  
4. Ledger accounts  
5. Transactions (+ detail with entries)  
6. Ledger entries  
7. Reversals  
8. Reconciliation reports (+ run from UI)  
9. Audit logs  

## Role model

`users.role` enum: `user` | `admin`

## Audit logs

Table `audit_logs` stores action, actor, entity, IP, and non-secret context.  
Phase 9 logs admin login/logout and admin-triggered reconciliation runs. Phase 10 expands coverage across financial services.

## Styling

- Tailwind theme: ink (teal-charcoal) + brass accent, Fraunces + Source Sans 3  
- Vite build preferred (`npm install && npm run build`)  
- CDN Tailwind fallback when `public/build/manifest.json` is missing (XAMPP-friendly)

## Money display

Admin screens format via `money_major()` helper (integer paisa → major string). No floats.
