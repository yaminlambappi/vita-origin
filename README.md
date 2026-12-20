# Vita-Origin

Beverage manufacturing ERP, operations platform and public website for Vita-Origin (water, electrolyte drinks, fruit juice). Built as a Vita-Origin client project on Laravel 12 + Blade, preserving the existing Metronic admin shell and storefront design system.

**Authoritative specification:** [`AGENTS.md`](AGENTS.md)  
**Implementation status:** [`docs/PROJECT_LEDGER.md`](docs/PROJECT_LEDGER.md)  
**Open decisions:** [`docs/REQUIREMENTS_REGISTER.md`](docs/REQUIREMENTS_REGISTER.md)  
**Architecture:** [`docs/ARCHITECTURE.md`](docs/ARCHITECTURE.md)

## What works today (vertical slice)

- Master data: organizations, sites, warehouses, UOMs, items, partners
- Procurement: draft → submit → approve → **partial goods receipt** into **quarantine**
- Inventory: immutable stock ledger, transfers, reservations (concurrency-safe)
- Manufacturing: versioned recipes, work orders, material issue, FG receipt, lot genealogy
- Quality: inspection disposition, QA release/block, mock recall trace
- Sales: confirm + reserve (FEFO), partial dispatch of **released** lots only, invoice
- Finance foundation: balanced double-entry journals (feature-flagged; not statutory)
- Public site: Vita-Origin CMS content (no invented nutrition/claims/prices)

## Local development

```bash
composer install
npm install && npm run build

cp .env.example .env
php artisan key:generate

# Use a dedicated database (never Vita-Origin production)
php artisan migrate --seed
php artisan storage:link

php artisan serve
```

Sign in at `/login` as `superadmin` / configured `SUPERADMIN_PASSWORD` (local default `password`).

Operations regression:

```bash
php artisan test tests/Feature/Operations
```

## Isolation rules

- Branch: `vita-origin`
- Database: `vita_origin` (see `.env.example`)
- Outbound AI, Gumroad, cloud credentials: disabled by default
- Do not push to Vita-Origin production without an approved Vita-Origin remote
