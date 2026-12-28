# Repository Audit — Vita-Origin (Phase 0)

**Date:** 2026-12-20  
**Auditor:** LamLab coding agent (this session)  
**Source:** Copy of LamLab website codebase, transformed toward Vita-Origin ERP  
**Git at audit start:** No `.git` directory present — repository was re-initialized in this session for `baseline-lamlab-copy` / `vita-origin/main-work`

---

## 1. Stack and versions

| Layer | Version / notes |
| --- | --- |
| PHP (host) | 8.4.27 |
| PHP (composer) | `^8.2` |
| Laravel | 12.0.1 |
| Livewire | 3.6.0 (package present; **no** `app/Livewire` components) |
| Vite | 5.3.1 |
| Tailwind CSS | 3.4.4 |
| Pest | 3.7.4 |
| Frontend | Blade + Vite + Tailwind (no Vue/React) |
| Admin UI | Metronic-style theme under `public/theme/` |
| Composer name | `vita-origin/vita-origin` |

### Key production packages

- Auth/API: `laravel/sanctum`
- Media/settings/audit: `spatie/laravel-medialibrary`, `spatie/laravel-settings`, `spatie/laravel-activitylog`
- Docs/export: `barryvdh/laravel-dompdf`, `mpdf/mpdf`, `maatwebsite/excel`
- Storage: AWS S3 + Google Cloud Storage Flysystem adapters
- Optional integrations present but disabled: `kreait/laravel-firebase`, Gemini/chatbot config hooks
- Admin tables: `yajra/laravel-datatables`

### Dev tooling

Pint, Larastan, Duster, PHP_CodeSniffer, CaptainHook, Husky, Debugbar, IDE Helper, PHPInsights, Breeze (scaffolding ancestry)

---

## 2. Directory map

| Path | Role |
| --- | --- |
| `app/` | Models, HTTP, Domain ERP services, Jobs/Mail, Services, Settings, Support |
| `app/Domain/{Finance,Inventory,Manufacturing,Procurement,Quality,Sales,Shared}/` | Vita ERP domain services (state machines / invariants) |
| `resources/views/{admin,agency,commerce,content,operations,storefront}/` | Blade surfaces |
| `routes/{web,api,auth,console}.php` | HTTP + schedule |
| `config/` | Includes `vita.php`, `firebase.php`, `storefront_launch.php`, `offers.php` |
| `database/{migrations,seeders,factories,content}/` | Schema + DEMO content |
| `tests/{Feature,Unit}/` | Pest suites |
| `deploy/`, `docker/` | Ops packaging (Vita-named) |
| `docs/` | Mixed: older studio launch notes + newer ERP ledger drafts |
| `public/` | Built assets, Metronic, brand images, leftover studio media |

**Absent at audit start:** `docs/ledger/`, `docs/audit/REPO_AUDIT.md`, `docs/discovery/`, formal `core/` vs `client/vita-origin/` package boundary (conceptual only in `docs/ARCHITECTURE.md`).

---

## 3. Routes (summary)

### Admin (`/admin`, auth + permission middleware)

- Dashboard, users, CMS (pages, FAQs, posts, testimonials, enquiries, newsletter, settings)
- **Agency/studio leftover:** studio-settings, studio-studies, offers, services, service-categories, project-leads, portfolio-* 
- **Operations (ERP):** items, partners, purchase-orders (+ submit/approve/receive), stock-balances, lots (+ release/block), recalls
- Admin console: menus, permissions, user-roles, system-info

### Public storefront

| Route | Purpose |
| --- | --- |
| `/` | Home |
| `/blog`, `/services`, `/offers`, `/start`, `/faq`, `/contact` | Public marketing / enquiry (services+offers reused as beverage catalog presentation) |
| CMS pages | about, support, licensing, privacy-policy, terms, refund-policy, delivery-policy, how-we-work |
| SEO | sitemap, robots, llms |
| Legacy redirects | products/bundles/checkout → `/`; portfolio → about; demos → services |

### Auth / API

- Breeze-style login/password routes; `fake-login` present (dev)
- Sanctum API: login + authenticated profile routes

### Schedule (`routes/console.php`)

`permissions:sync`; `catalog:publish-scheduled`; queue/sanctum/activitylog pruning

---

## 4. Models

### Keep (platform)

`User`, `Role`, `RoleUser`, `Permission`, `Menu`, CMS primitives (`Page`, `Faq`, `Post`, `Testimonial`, `ContactEnquiry`, `NewsletterSubscriber`, …)

### Keep / harden (Vita ERP)

`Organization`, `Site`, `Warehouse`, `WarehouseBin`, `UnitOfMeasure`, `Item`, `ItemUomConversion`, `Partner`, `DocumentSequence`, procurement/inventory (`PurchaseOrder*`, `GoodsReceipt*`, `Lot`, `Stock*`), manufacturing/quality (`Recipe*`, `WorkOrder*`, `Inspection*`, `LotGenealogy`), sales (`SalesOrder*`, `Shipment*`, `SalesInvoice*`), finance foundation (`GlAccount`, `FiscalPeriod`, `Journal*`)

### Remove or quarantine (LamLab agency / digital commerce)

`StudioSetting`, `StudioOffer`, `OfferTier`, `StudioStudy`, portfolio models, `Service`/`ServiceCategory` (or refactor to product catalog), Gumroad/commerce order stack (`Product*`, `Bundle`, `Order*`, `Discount*`, `WebhookEvent`, …)

---

## 5. Migrations (41 app migrations)

1. Laravel platform: users, cache, jobs, Sanctum, roles/permissions/menus, OTPs, activity_log  
2. Commerce/catalog/content/agency (Nov–Dec 2026 LamLab-era)  
3. Vita operations vertical slice: `2026_03_20_100000` … `100400` (master data → procurement/inventory → manufacturing/quality → sales → finance)

Note: operations migration timestamps (`2026_03_20_*`) sort **before** several Nov/Dec content migrations alphabetically by filename year-month — verify migrate order is intentional.

---

## 6. Controllers / jobs / mail

- Controllers: AdminConsole, Agency (10), Operations (ERP), Content, Storefront (active + many unrouted leftovers), Commerce (unrouted), Auth, Api, Webhooks/Gumroad
- Jobs: Gumroad webhook processing, customer mail, product update notifications
- Mail: order/purchase, contact, project lead, newsletter, login link
- No `app/Notifications/` namespace; `NotificationService` used instead

---

## 7. Seeders / tests

- `DatabaseSeeder` — roles/menus/permissions + storefront content; ops menus present
- `OperationsDemoSeeder` — synthetic `DEMO` org/site/warehouses/items
- `VitaOriginCatalogSeeder` — beverage catalog via services/offers tables
- Factories: commerce/CMS oriented; **no ERP model factories yet**
- Operations Pest: `ProcurementStockLedgerTest`, `ManufacturingQualityTest`, `RecallAndJournalTest`, `SalesFulfillmentTest`
- Storefront/Admin tests still cover studio offers, chatbot, assistant (legacy)

---

## 8. Environment / integrations

`.env.example` already Vita-isolated:

- `DB_DATABASE=vita_origin`, `CACHE_PREFIX=vita_origin`
- `MAIL_MAILER=log`, from `noreply@vita-origin.local`
- Feature flags: checkout/portal/native ledger off; assistant/chatbot off; empty Gemini/GCS/AWS/Firebase/SMS keys
- Local `.env` (not committed): `APP_NAME=Vita-Origin`, `DB_DATABASE=vita_origin`, `MAIL_MAILER=log`

**Rule:** never point this tree at LamLab production DB/storage/mail/payment/analytics.

---

## 9. Branding / residue

| Check | Finding |
| --- | --- |
| String `lamlab` (excl. vendor/node/storage/AGENTS) | Essentially only `AGENTS.md` + test assertion `assertDontSeeText('LamLab')` |
| Public logo | `public/img/logo.svg` labeled Vita-Origin |
| Leftover media | `public/img/studies/*`, `public/img/threads/*`, `public/video/intelligence-engineered.mp4`, `public/_lab/`, `public/demos/` |
| Structural residue | Agency admin routes/views, Gumroad services, studio assistant/chatbot classes, Hyperdimension docs |

---

## 10. Prior work vs Phase 0 gate

Previous flat docs (`docs/PROJECT_LEDGER.md`) claimed Phases 1–3 domain tests pass. That ERP vertical slice **exists in code**, but Phase 0 gate from AGENTS.md §23 is **not** fully met:

- No recoverable `baseline-lamlab-copy` tag (no git at session start)
- No `docs/audit/REPO_AUDIT.md` / `KEEP_REMOVE_REFACTOR.md` / baseline screenshots tree
- No formal ledger/decisions/discovery pack under required paths
- Agency/studio/commerce surfaces still present
- No hard `core/` vs `client/vita-origin/` boundary or new-client scripts

This audit starts a clean Phase 0 completion path without discarding the existing Domain ERP work.

---

## 11. Baseline capture plan (this session)

1. Re-init git → commit frozen tree → tag `baseline-lamlab-copy` → branch `vita-origin/main-work`
2. Record `php artisan test` / `npm run build` / lint outputs under `docs/audit/evidence/`
3. Screenshot public + admin routes at 375 / 768 / 1440 → `docs/audit/baseline-screenshots/`
4. Produce KEEP/REMOVE plan and execute reversible cleanup commits
5. Residue search + route crawl evidence into ledger

---

## 12. Risks

| Risk | Mitigation |
| --- | --- |
| Removing agency tables breaks storefront catalog that currently maps products→services/offers | Refactor catalog to client content layer before hard-deleting tables; or keep tables renamed conceptually until product module exists |
| Legacy Pest suites fail after cleanup | Rewrite/retire studio tests; keep Operations suite green |
| Ops migration order quirks | Document; add regression migrate:fresh evidence |
| No git history from LamLab original | Baseline tag is the recoverable restore point for this copy only |

## 2026-12-27 · Home hero inspection

At bdc1e4c, the CMS showed three fixed thumbnails. The home Blade view loaded the matching bundled WebP files directly. The liquid renderer reads the same image for its silhouette and texture. Inventory uploads are separate. The existing CMS update route is permission checked and records revisions. Testing uses a separate socket-only MySQL instance, private temporary storage and array mail.

### 2026-12-27 · Bottle reuse
At 93ecb2c the hero alone resolved the published upload. Moments, the footer, catalogue, customer and dealer screens, login and cart JSON built direct WebP URLs. Product gallery paths can also contain a bundled image. Preserve library originals and resolve family defaults at display time.
