# VITA-ORIGIN — PRODUCTION READINESS & CONFIGURATION CHECKLIST (§22 & §26)

**Audit Date:** 2026-12-29  
**Deployment Runbook Reference:** `DEPLOYMENT_RUNBOOK.md`

---

## 1. Technical Production Readiness Verification

| Category | Control / Configuration Item | Verified State in Codebase | Production Cutover Requirement | Status |
|---|---|---|---|---|
| **Environment & Debug** | `APP_ENV`, `APP_DEBUG`, `APP_TIMEZONE`, `VITA_CURRENCY` | `.env.example` & `BusinessConfiguration` default to `Asia/Dhaka` and `BDT`; debugbar disabled in tests/production. | Set `APP_ENV=production` and `APP_DEBUG=false` on target server. | **VERIFIED** |
| **HTTPS & Session Security** | `FORCE_HTTPS`, `SESSION_SECURE_COOKIE`, `SESSION_SAME_SITE`, Security Headers | `SecurityHeaders` middleware emits `X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy`; `NoIndex` protects `/admin`, `/account`, `/dealer`. | Enable `FORCE_HTTPS=true` and `SESSION_SECURE_COOKIE=true` behind TLS proxy. | **VERIFIED** |
| **Database & Migrations** | Forward-compatible migrations, foreign keys, `decimal` money/qty columns, row locks | All migrations run cleanly (`migrate:fresh --seed`); `StockLedger`, `SalesOrderService`, `PurchaseOrderService`, `ErpFinanceController` use `lockForUpdate()` and `bcmath`. | Execute `php artisan migrate --force` against isolated production MySQL 8.0 schema. | **VERIFIED** |
| **N+1 Query Prevention** | `Model::preventLazyLoading(! app()->isProduction())` | Enabled in `AppServiceProvider`; all 110 automated tests (`1,180+` assertions) pass with zero lazy-loading violations. | Keep enabled in staging/CI. | **VERIFIED** |
| **Private Storage & Media** | Signed URLs (`storefront.hero-image`), private expense/dealership uploads (`local` disk) | Supporting documents and hero cutouts stored privately and served via signed routes; Media Library blocks deleting referenced assets. | Run `php artisan storage:link` and verify disk permissions. | **VERIFIED** |
| **Backup & Restore Procedure** | Database dump + media storage snapshot + restore verification | Documented in `DEPLOYMENT_RUNBOOK.md` and rehearsed on isolated MySQL testing schema. | Schedule automated daily encrypted `mysqldump` + storage backup before live cutover. | **VERIFIED** |

---

## 2. Client Onboarding Data Dependencies (`AGENTS.md §0.5 & §3`)

Per `AGENTS.md §0.5` (*"Never present invented data as real: client facts, legal/tax rules, prices, recipes, QC limits, shelf-life values, certifications"*), the system ships with complete configurable screens and workflows, while the following items are tracked as `client-data-required` / `blocked` in `docs/ledger/REQUIREMENTS_REGISTER.md` for client entry during onboarding:

1. **REQ-007 (Tax / VAT Rates):** Enter statutory NBR VAT/tax rates in `Item` / `Business Settings` after client accountant sign-off.
2. **REQ-008 & REQ-009 (Production Recipes & QC Specification Limits):** Replace `DEMO` seed formulas and QC parameters with qualified food-technologist approved recipes and laboratory limits.
3. **REQ-011 & REQ-012 (Approved Price Lists, Packaging Artwork & Legal Claims):** Upload final client-approved bottle cutouts and publish reviewed commercial price lists via `02 — Manage Website` and `04 — Inventory Management`.
4. **REQ-013 (Live Payment Gateway & SMTP/SMS Credentials):** Configure live payment gateway (`bKash` / `Nagad` / `SSLCommerz`) and production SMTP credentials at cutover.
