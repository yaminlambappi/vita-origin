# Vita-Origin — Modular Monolith Boundaries

## Layers

1. **Core (reusable)** — `app/` foundations shared across Vita-Origin client projects:
   - Auth, users, roles, permissions, menus
   - Settings, media, notifications, activity log
   - Admin shell (Metronic/Blade), validation, datatables helpers
   - CMS primitives (pages, FAQs, posts, enquiries, newsletter)
   - Deployment, queues, logging

2. **Business modules (domain)** — `app/Domain/*` + thin HTTP adapters:
   - MasterData, Procurement, Inventory, Manufacturing, Quality
   - Sales, Distribution, Finance, Maintenance, People
   - Domain services own state transitions and invariants
   - No Vita-Origin marketing concepts here

3. **Client identity (Vita-Origin)** — branding and configuration only:
   - `database/content/vita-origin.content.json`
   - `config/vita.php`, public brand assets
   - Site copy, product catalog presentation, enquiry types
   - Client-specific feature flags (never hard-code formulas)

## HTTP layout

- `App\Http\Controllers\*` — thin controllers
- `App\Http\Controllers\Operations\*` — ERP admin surfaces
- `App\Http\Controllers\Storefront\*` — public site
- `App\Http\Controllers\Content\*` — CMS admin

## Persistence rules

- Decimal quantities and money; never float for stock or accounting
- Immutable `stock_movements`; balances are projections
- Document numbers + optimistic / row locks for competing stock ops
- Idempotency keys on posting operations
- Posted documents corrected via reverse + repost

## Template extraction

Future clients start from Core + empty Domain stubs, not a clone of Vita-Origin formulas or data. Document extraction steps at handover (Phase 6).
