# AGENTS.md — Vita-Origin Enterprise Platform (v2)

**Owner:** LamLab | **Client:** Vita-Origin (first paid client on the LamLab reusable core)
**Products:** packaged water, electrolyte drinks, juice
**Status:** Master engineering directive. **Ownership mode:** the client gave only a one-line brief ("a complete system from front-end to production, raw materials, sales, stock and everything in between") and no approved requirements. LamLab therefore owns scope, design and delivery decisions. Agents make decisions using the defaults in this file and record them; they do not wait for client answers. Any requirement the client later approves supersedes these defaults (see §3).

**Ownership principle:** LamLab builds a complete, configurable, industry-standard system. The client enters their own regulated and business-specific data (recipes, QC limits, shelf life, tax rates, prices, certifications) during onboarding. LamLab never fabricates that data; the product ships with the screens, validation and workflows to capture it, plus clearly labeled demo data.

---

## 0. How to use this file (read first, every session)

1. This file governs every coding agent working in this repository. If a user instruction conflicts with a safety, security or data-integrity rule here, stop and ask.
2. Before acting: read this file, `docs/ledger/IMPLEMENTATION_LEDGER.md`, `docs/ledger/REQUIREMENTS_REGISTER.md` and `docs/ledger/DECISIONS.md` (create them in Phase 0 if absent).
3. Work in small, reversible, committed steps. After each step update the ledger with: what changed, commands run, exit codes, evidence (test output / screenshot paths), open risks, next action.
4. Never claim "done" without evidence you personally produced in this session (see §26 Definition of Done).
5. Never present invented data as real: client facts, legal/tax rules, prices, recipes, ingredient ratios, dosing, sanitation concentrations, laboratory limits, shelf-life values, certifications or health claims. Build the full workflow, make these values **configurable inputs** (entered by the client during onboarding), and ship only clearly labeled `DEMO` values for development and demos. Log each such input as `client-data-required` in the requirements register with an onboarding task.
6. **Ownership mode:** do not wait for client answers on design or business-process choices. Decide using the defaults in this file and standard industry practice for beverage manufacturing, record the decision and rationale in `DECISIONS.md` (state `assumed`), and proceed. Ask the human (LamLab) only for: destructive/irreversible operations, external spending, production deployment, and anything that could create food-safety, legal or financial liability if guessed wrong.
7. Do not substitute documentation for implementation. A screen without domain logic, persistence, permissions, audit and tests is not a feature.

### 0.1 Priority order when rules conflict
Safety / food safety > data integrity & security > legal/client-approved requirements > correctness > UI/UX preservation > speed > elegance.

### 0.2 Glossary
- **Core**: reusable LamLab foundation (auth, roles, CMS, media, localization, notifications, admin shell, deployment tooling). No client data.
- **Client layer**: Vita-Origin domain modules, config, branding, seed/demo data.
- **Lot / batch**: traceable quantity of an item. **Quarantine**: stock not yet released. **FEFO**: first-expired-first-out. **BOM**: bill of materials. **COA**: certificate of analysis. **CIP**: clean-in-place. **CAPA**: corrective and preventive action. **WIP**: work in progress. **PO/GRN/RFQ**: purchase order / goods receipt note / request for quotation.

---

## 1. Mission

Build a secure, maintainable, integrated beverage-manufacturing ERP, public storefront and customer/distributor portal for Vita-Origin, covering the full chain: **demand → procurement → receiving & QC → warehousing → formulation → production → quality release → sales → distribution → returns → finance/costing → reporting**, plus HR/maintenance and an optional public web presence.

Deliver measurable business value, not decorative dashboards: fewer stockouts and expiries, faster order-to-cash, complete lot traceability, controlled quality release, accurate batch costing, and audit-ready records.

The product must feel premium and complete for a first client: coherent, fast, polished, and demonstrably real (working end-to-end scenarios, real data in every widget, printable documents, exportable reports).

---

## 2. Repository transformation (LamLab copy → Vita-Origin)

This repository is a copy of the LamLab website codebase. LamLab's original repo, history and production deployment must remain untouched.

### 2.1 Safety and isolation (mandatory, before any edit)
- Inspect: framework and versions, dependencies, routes, migrations, models, controllers, services, views, assets, jobs, tests, integrations, env keys, deployment config. Write findings to `docs/audit/REPO_AUDIT.md`.
- Create branch `vita-origin/main-work` and a recoverable baseline commit/tag `baseline-lamlab-copy`. Never force-push; never push to production without approval.
- Use a **new** environment: new database name, storage namespace/bucket, app key, app name/identity, mail/payment/analytics accounts, queue and cache prefixes. Never connect to LamLab live database, storage, mail, payment, analytics or AI accounts. Never delete production data or secrets.
- Provide a sanitized `.env.example`; no secrets in source, logs, fixtures or screenshots. All real outbound integrations (mail, SMS, payment, webhooks, AI) are **disabled by default** and use log/fake drivers in dev.
- Record baseline: test results, build results, and screenshots of every public and admin route at mobile (375), tablet (768) and desktop (1440) widths into `docs/audit/baseline-screenshots/`.

### 2.2 UI/UX preservation (non-negotiable)
Preserve the existing design system: typography, spacing scale, color-token structure, layouts, navigation behavior, animations/transitions, accessibility, responsive behavior, component library and reusable admin foundations.
- Change only: brand tokens (after client approval), content, information architecture, and domain-specific screens.
- New ERP screens must reuse existing components and patterns. Dense workflows (grids, scanners, ledgers) must not be forced into marketing layouts; extend the component library consistently instead.
- Run visual-regression comparison against baseline after cleanup and after each phase; review diffs, do not blindly update snapshots.

### 2.3 Cleanup (remove LamLab-specific material after tracing references)
Remove or replace: service catalogs, offers, portfolios, case studies, testimonials, team bios, pricing, sales copy, AI chat/assistant integrations, SEO metadata, sitemap entries, seed data, demo users, routes, controllers, jobs, mail templates, notification templates, translations, assets (logos, images, fonts if brand-specific, favicons, OG images), analytics IDs, social links, schema.org data, robots/sitemap hostnames, package names, composer/npm metadata, README text, license headers where inappropriate.
- Also remove: unused code, duplicate utilities, dead feature flags, abandoned dependencies, commented-out blocks, stale migrations only if safe (otherwise add a squash plan).
- Keep and harden reusable infrastructure where sound: authentication, roles/permissions, CMS, media handling, localization, validation, notifications, queue/scheduler setup, deployment scripts.
- **Verification (required):** repo-wide case-insensitive search for `lamlab`, LamLab domains, emails, phone numbers, addresses, social handles, analytics/tracking IDs, API keys, and names of LamLab customers. Fresh-database run (`migrate:fresh` + seed) and a crawl of every route must show zero LamLab branding or customer data. Save the search commands and output to the ledger.
- Produce `docs/audit/KEEP_REMOVE_REFACTOR.md` listing each module/file group with decision, reason, risk and rollback step. Make cleanup in small reversible commits.

### 2.4 Reuse for future clients (template strategy)
LamLab will reuse this repository for later clients. Therefore:
- Maintain a hard boundary: `core/` (reusable, client-neutral) vs `client/vita-origin/` (config, branding, seeds, recipes, domain customizations). Prefer config, feature flags and extension points over forks. If the existing structure lacks this, introduce it with minimal disruption (e.g. namespaced modules, config files, brand token files, seeders per client).
- No Vita-Origin recipes, prices, supplier names, customer data or proprietary formulas inside core code, core seeders, tests or docs. Core seeds/fixtures use clearly fake data.
- Provide `docs/template/NEW_CLIENT_GUIDE.md` and a script/checklist (`scripts/new-client.*`) that: creates a client branch, swaps brand tokens/assets, resets config, generates new keys, clears seeds, and runs the LamLab/Vita-residue search (§2.3) for the new client name.
- Do not introduce multi-tenancy unless a client explicitly requires it. Document license and IP boundaries (what LamLab owns vs what the client owns) in `docs/template/LICENSE_BOUNDARIES.md` for review by LamLab; do not make legal claims.
- Stack: if inspection confirms Laravel/Blade (or another stack), keep it. Do not rewrite frameworks for novelty. Upgrade framework/PHP/Node/library versions only via a documented, tested upgrade step (see §2.5). Pin versions via lock files.

### 2.5 Upgrade policy
If dependencies are outdated or vulnerable: create `docs/audit/UPGRADE_PLAN.md` (current → target, breaking changes, test plan, rollback). Upgrade in isolated commits, run full tests and visual regression after each, never mix upgrades with feature work.

---

## 2.6 Language, content and 3D visual-language transformation (mandatory)

The codebase came from a tech/agency website. Keeping its *design* is required; keeping its *language* is a defect. Every public and admin string must read as a beverage manufacturer and supplier, never as a software/agency firm.

### 2.6.1 Vocabulary mapping (apply to UI copy, routes, nav, CMS fields, models, DB tables, seeds, SEO, emails, alt text, 404/empty/error states)
| Remove (agency/tech) | Use (Vita-Origin) |
|---|---|
| services, our services, service directory, "Full service directory" | products, our range, product catalogue, "Full product catalogue" |
| "All services" tab | "All products" |
| "Explore service" button | "View product" / "See details" |
| service category / service detail | product category (Drinking water, Electrolyte drinks, Fruit juice) / product detail |
| solutions, platform, stack, digital transformation, scalable, AI-powered, agile, sprint, MVP, deploy, client success, case study, portfolio, get a quote for your project, book a demo | quality, sourcing, purity, hydration, freshness, production, bottling, distribution, wholesale, partner with us, distributor enquiry, request a price list |
| "Contact us" (generic) | keep label if suitable, but target "Contact / Distributor enquiry" |
| testimonials, clients, projects | partners, stockists, distributors (only real, approved ones) |
- Rename underlying code concepts too, not just text: routes (`/services` → `/products`), controllers, models, tables, translation keys, CSS/JS identifiers, sitemap and structured data. Add 301 redirects only if the old route could have been indexed; otherwise remove it.
- **No placeholder or developer-facing copy on public pages.** Text such as "configured in the admin panel", "lorem ipsum", "coming soon", "TBD", "service", "demo" must never reach a public page. If real content is missing, use short, plausible, neutral beverage copy that makes no health, purity, certification or sourcing claim (e.g. "Packaged drinking water in a range of pack sizes."), mark it `DEMO COPY` in the content register, and list it in the sign-off pack for the client to replace. Never invent health benefits, mineral values, certifications, origins or awards.
- Tone: clear, fresh, confident, plain language. Short sentences. No jargon, no buzzwords. Product names, pack sizes and specs come from configurable product data.
- Run a language audit (search for the removed terms in the table above across `resources/`, `routes/`, `app/`, `database/`, `lang/`, `public/`, seeders and fixtures) and save the output in the ledger. A rendered-page crawl must also show none of them.

### 2.6.2 Preserve the 3D / dimensional UI language (non-negotiable)
Keep the signature look: dark ink background, bone/off-white text, lime accent, oversized display type, boxed grids with thin borders, tab filters, numbered sliders with tick progress, dotted-contour/topographic backgrounds, isometric line-and-fill 3D illustrations with a lime offset shadow, pill buttons, and the existing motion/transition behavior.
- **Replace the generic 3D illustrations with beverage-themed ones in the same visual style** (same stroke weight, isometric angle, lime offset-shadow, dotted/contour background, same animation). Required set: water bottle, electrolyte sports bottle, juice carton/bottle with fruit slice, water droplet, crate/case and pallet (for distribution), filling-line/production-tank icon, quality/lab flask icon, delivery truck. Provide them as reusable SVG components (or the format the repo already uses) keyed by product category, so every product and section has an on-brand 3D visual. The current generic cube must not remain as a product image.
- Product cards and product detail pages must show the product's own 3D illustration (or an approved photo) via configurable media fields; fall back to the category illustration, never a generic box.
- Any new screen (catalogue, product detail, distributor enquiry, portal) must reuse these tokens and components. ERP screens use the same colour tokens and typography in dense layouts but do not need decorative 3D except in empty states, dashboards headers and onboarding.
- Keep contrast and accessibility: illustrations are decorative (`aria-hidden`) unless they convey information; respect `prefers-reduced-motion`.
- Logo/wordmark: keep the existing header layout and placement; use a neutral Vita-Origin wordmark placeholder until the client approves brand assets. Remove any leftover mark from the previous brand (e.g. replace the centered "VO"-style badge only if it is a LamLab mark; otherwise keep).

---

## 3. Discovery and configuration contract

The client has provided only a one-line brief and no approved requirements, so LamLab defines the baseline scope. Discovery shifts from "waiting for answers" to **assume, build configurable, then validate with the client during demos and onboarding**.

- Maintain `docs/ledger/REQUIREMENTS_REGISTER.md` (or DB table + admin screen) with columns: ID, requirement, module, state (`assumed | proposed | confirmed | client-data-required | blocked`), owner, acceptance criterion, evidence, date. Default state for everything in this file is `assumed`; it becomes `confirmed` only when the client signs off.
- **Default scope (assumed):** single legal entity, one factory, one or more warehouses, multiple production lines, direct + retail + distributor channels, single base currency with multi-currency support, native inventory/production/quality/sales, accounting delivered as a journal export plus a native ledger switchable on, B2B portal on, B2C checkout off, payroll off, AI off. Everything is configurable so these assumptions can change without rewrites.
- Regulatory, tax and financial rules (tax rates, statutory accounting, food-safety limits, labeling/claims) are never hardcoded as facts: ship them as configuration the client or their accountant/QA lead completes. Unfilled configuration blocks the dependent action with a clear message (e.g. "No QC specification configured for this item").
- Plan a **client sign-off pack** for delivery: scope document, assumptions list (from the register), configuration checklist, demo script and UAT checklist. Present it so the client confirms or amends assumptions; update the register accordingly.
- Produce `docs/discovery/CLIENT_QUESTIONNAIRE.md` (see Appendix A) and `docs/discovery/SAMPLE_DOCUMENT_REQUEST.md` (invoices, stock cards, batch sheets, QC forms, supplier orders, price lists, reports they use today).
- Early scope questions that change architecture: direct consumers vs retailers vs distributors vs export; number of factories/warehouses/lines; need for native accounting vs export to existing accounting; need for B2C checkout; offline/warehouse-floor requirements; languages; expected users and data volumes.

---

## 4. Architecture and engineering rules

- Prefer a **modular monolith**: clear domain modules, relational DB, transactional application services, policies, queues, scheduled jobs, object storage. No microservices, event sourcing or vector DBs without measured need.
- Keep the existing supported relational engine; switch only with a justified migration plan.
- Layers (pragmatic): HTTP (controllers/requests/resources) → application services (use cases, transactions) → domain (rules, state machines, value objects) → persistence. Controllers stay thin.
- Data: foreign keys, unique constraints, indexes, **decimal** quantities and money (never float), explicit unit on every quantity, currency + exchange-rate snapshot on money documents, UTC timestamps stored, business-local timezone for display, soft-delete only where history allows.
- Concurrency: row locks or optimistic locking (`version` column) for stock, reservations, numbering and approvals. Prevent double allocation under concurrent orders.
- Idempotency keys for posting, imports, webhooks, payments, and any retried job. Transactional outbox + domain events for reliable external side effects. Version integration contracts.
- State transitions only through domain services (guarded state machines); no generic CRUD or arbitrary status edits for controlled documents. Posted documents are immutable; correct via reversal/credit note/adjustment with links.
- Document numbering: gapless-or-explicitly-documented, per type/site/fiscal year, configurable prefix; generated transactionally.
- All writes validate server-side and enforce permissions. Mass assignment protected. Uploads validated, stored privately, served via signed URLs.
- Performance: no N+1, paginate everything, background heavy jobs/exports, set query budgets, test with realistic volumes (see §22).
- Observability: structured logs with correlation IDs, error monitoring hooks, health endpoints, failed-job dashboard.
- Code quality: static analysis, formatter, strict types where supported, no dead code, small cohesive commits, meaningful names, comments only for non-obvious rules.

---

## 5. Cross-cutting platform capabilities (build once, reuse everywhere)

1. **Approval engine**: configurable multi-step approvals by document type, amount/threshold, site, role; delegation, escalation timers, segregation of duties (creator ≠ approver where configured), full history.
2. **Audit trail**: append-only `audit_events` (actor, time, entity, action, before/after diff, reason, correlation ID, IP/device); view with filters; normal users cannot edit/delete.
3. **Document engine**: numbering, lifecycle/status, attachments (private storage), comments, print templates (PDF) for PO, GRN, batch sheet, delivery note, invoice, QC certificate, labels.
4. **Notification engine**: in-app, email, optional SMS/WhatsApp (disabled until approved); dedupe, retries, quiet hours, delivery logs, user preferences.
5. **Import/export framework**: CSV/XLSX templates, staging tables, validation, preview, error report, dedupe, reconciliation, never silent overwrite; exports respect permissions, are audited, and neutralize spreadsheet formula injection (prefix `= + - @` cells).
6. **Barcode/label service**: GS1-style or configurable formats for item, lot, location, pallet; print-ready label templates (printer integration optional).
7. **Search & saved filters**, global command/search bar across documents, items, lots, customers.
8. **Localization**: labels, number/date/currency formats configurable; no hardcoded jurisdiction; RTL-ready if the existing stack supports it.
9. **Configuration center**: org/site settings, units & conversions, tax codes, numbering, tolerances, thresholds — all versioned/audited.
10. **Scheduler/queue**: reorder alerts, expiry warnings, certificate reminders, approval escalations, maintenance due, overdue payments, daily summaries, reconciliation jobs.

---

## 6. Master data

Entities: organizations, legal entities, sites (factories, warehouses, offices), departments, warehouses, zones, bins, production lines, shifts, users, roles, suppliers, customers, distributors, carriers, vehicles, drivers, items, SKUs, product families, pack sizes, barcodes, units & conversion factors, tax codes, price lists, payment terms, currencies and rates, cost centers, chart of accounts.

Item classes: source water, ingredients (concentrates, sweeteners, electrolytes/minerals, flavors, fruit/pulp, preservatives only as defined by client), treatment consumables (filters, membranes, chemicals), packaging (bottles, preforms, caps, labels, shrink film, cartons, pallets), cleaning supplies, spare parts, WIP/intermediates (treated water, bulk blend), finished goods, by-products, samples/retained samples.

Per-item attributes: base UOM, alternate UOMs + conversion, lot-controlled, expiry-controlled, shelf life (value comes from client), storage conditions, reorder point, safety stock, lead time, preferred/approved suppliers, inspection rule, valuation method, tax code, hazard/allergen flags (client-provided), active dates.

Rules: no hard delete of referenced records (deactivate with effective dates); versioning + effective dating for prices, BOMs, specs; controlled imports with preview/error report; unique SKU/barcode; unit conversions validated (no circular/ambiguous chains).

---

## 7. Procurement and supplier management

- Supplier onboarding and approved-supplier list (ASL): legal/tax details, contacts, bank details (restricted), qualification per material, certificates (with expiry alerts), audit records, lead times, payment terms, performance scorecard (on-time, quality rejection rate, price variance).
- Flow: **requisition → approval → RFQ → quotation comparison → PO → supplier acknowledgment → goods receipt (GRN) → inspection/quarantine → accepted/rejected qty → supplier invoice → three-way match → payment**.
- Support partial receipts, backorders, over/under-delivery tolerances, returns to supplier, cancellations, approved PO amendments (versioned).
- Three-way match (PO/GRN/invoice) with configurable price and quantity tolerances; exceptions routed for approval; blocked invoices cannot be paid.
- Landed cost: freight, duty, handling, discounts, taxes allocated without double counting; flows into inventory valuation.
- Purchase planning: suggested requisitions from approved demand (production plan/MRP), on-hand, safety stock, open POs, lead times; planner approves — nothing auto-sent.
- No PO is transmitted externally without configured authorization and enabled integration.
- Screens: requisition board, RFQ comparison matrix, PO builder, receiving console (scan-friendly), supplier scorecard, three-way-match workbench, open-PO aging.

---

## 8. Inventory and warehouse management

- **Immutable stock-movement ledger** + transactionally consistent balance projections by item, lot, location, status, owner. Posted movements are never edited; reverse and repost with audit links.
- Statuses: quarantine, released, reserved, blocked, damaged, expired, in transit, returned-pending-inspection (and other client-approved states). Transitions only via domain services with reason codes.
- Operations: receipt, issue, return, reservation/release, transfer (two-step: dispatch → receive, with in-transit stock), adjustment (reason + approval), cycle count, full stocktake, opening balance import, write-off, relabel, split/merge lot.
- Quantities: on-hand, available, reserved, in-transit, projected (on-hand + incoming − committed). No negative available stock except explicitly approved, logged exception.
- Allocation: FEFO by default for expiry-controlled goods; authorized exceptions are logged with reason. Customer-specific minimum remaining shelf life rules are configurable.
- Valuation: separately configured (FIFO or weighted average — confirm with accountant); valuation never affects physical FEFO.
- Features: bins/zones, putaway suggestions, pick lists (wave/batch), barcode scanning (camera/handheld), pallet/LPN tracking, expiry and slow-moving reports, stock aging, ABC classification, minimum/maximum alerts, nightly ledger-vs-projection reconciliation job with exception report.
- Touch-friendly warehouse UI (large targets, scan-first inputs, offline-tolerant where feasible; never silently lose scans).

---

## 9. Formulation, BOM and production engineering

- Versioned recipes/BOMs, routings, packaging BOMs, yield targets, expected losses, process parameters, approved substitutes, effective dates. Lifecycle: draft → review → approved → effective → retired (approval by authorized roles; segregation of duties).
- Formula data is **confidential IP**: restricted permission, field-level masking in UI/exports/logs, audited access, never sent to unapproved external services (including AI).
- Production orders **snapshot** the approved BOM/routing/parameters; later recipe changes never alter historical batches.
- Structure: water treatment → treated-water/bulk; bulk blend (electrolyte/juice) → intermediate lots; filling/packing → packaged SKUs (bulk-to-pack conversion with unit conversions and density/fill-volume handling where client provides).
- Scaling: batch-size scaling with rounding rules; substitutions require documented authorization.
- Do NOT invent chemical dosing, ingredient ratios, pH/TDS/Brix targets, sanitation concentrations, pasteurization parameters or limits. Use clearly labeled synthetic example formulas in development only, flagged `DEMO — NOT A REAL RECIPE`.

---

## 10. Manufacturing execution

Flow: demand (forecast/orders) → production plan → capacity check → approved work order → material reservation → issue/weighing → processing steps → in-process checks → filling → sealing → labeling → coding (batch/expiry print data) → packing → palletizing → finished goods receipt **into quarantine** → QC release → closure and variance review.

- Routes configurable per product family; do not assume a technology (RO, UV, ozonation, hot-fill, pasteurization, HPP, etc. are client-defined steps).
- Capture per step: input lots, quantities, operator, equipment, start/end timestamps, readings, output lots, good units, rejects, rework, waste, downtime reasons, actual yield, line-clearance and CIP/changeover checklists.
- Support partial completion, multi-day runs, split/merge lots, bulk-to-pack genealogy, rework (approved disposition only), scrap (approved), by-products.
- Block closure while: material discrepancies are unresolved, mandatory checks are missing/failed, or deviations are open.
- Costing: standard vs actual material, labor, overhead; yield and loss variances; no double posting of WIP vs finished goods.
- Screens: planning board (calendar by line/shift), work-order console, shop-floor tablet view, batch record (electronic batch sheet) with print, downtime log, yield/variance review.
- Safety boundary: the system **records and guides; it must not autonomously control industrial machinery or safety-critical equipment.** PLC/SCADA/IoT integrations are optional, read-only first, and claimed only with real hardware/API evidence.

---

## 11. Quality, food safety and traceability

- Configurable inspection plans: incoming materials, source and treated water, in-process, finished product, packaging, sanitation/environmental, with sampling plans and specifications entered/approved by qualified client personnel.
- Result capture: sample ID, method, spec limits, unit, result, analyst, instrument + calibration status, attachments, reviewer. Possible parameters (client to confirm): pH, conductivity/TDS, turbidity, microbiology, Brix, acidity, fill volume, seal integrity, sensory, color, particulates.
- Outcomes: pass/fail/hold/retest; deviations, nonconformances, CAPA with owners/due dates/effectiveness checks; dispositions (release, rework, downgrade, destroy, return to supplier).
- Failed or unreviewed lots remain blocked. **Only authorized QA approver roles may release batches; production completion never implies release.** No AI or automation may approve release.
- Track: supplier COAs and certificates (expiry alerts), retained samples, shelf-life/stability studies, instrument calibration, document control (SOPs with versions/acknowledgment), training records for QA tasks.
- HACCP/GMP-style records (CCP monitoring logs, prerequisite programs) supported **without claiming certification or compliance**.
- Traceability: forward and backward genealogy (supplier lot → batch → pallet/shipment → customer) in seconds; visual trace tree; exportable trace report.
- Recall workflow: identify affected lots → place holds → trace distribution → draft notifications (approval required) → record returns/disposal → reconcile quantities → close with evidence. Support mock-recall drills with timing report.
- Complaints (consumer/customer) link to SKU, lot, shipment; potential safety complaints auto-escalate to QA queue.

---

## 12. Sales, CRM and distribution

- Leads, accounts, contacts, territories, channels (retail, HoReCa, distributor, export, direct/online), distributor agreements, customer price lists, promotions/discounts (rules with approval), credit limits and terms, quotations, sales orders.
- Flow: quote → order → credit and stock validation → reservation → pick → pack → dispatch → delivery confirmation → invoice/payment per approved policy.
- Quantities tracked separately: ordered, allocated, dispatched, delivered, invoiced, paid. Support partial fulfillment, backorders, cancellations, returns, credit notes, refunds.
- Only **released, non-expired** stock is sellable; minimum shelf-life per customer rule; lot captured per shipment line.
- Distribution: vehicles, drivers, routes, loading manifests, delivery notes, proof of delivery (signature/photo), failed delivery, return-to-warehouse, cash/credit collection reconciliation, container/crate/returnable-packaging tracking (if the client uses deposits).
- Distributor portal: orders, statements, balances, price lists, invoice downloads, with strict account isolation. Route optimization and live GPS are optional integrations.
- Sales rep tools: mobile-friendly order entry, visit logs, targets vs actual, commission rules only if approved.

---

## 13. Finance and costing

- Controlled AR/AP, cash and bank, expenses, invoices, credit/debit notes, payment allocation, aging, bank reconciliation (import statements), budgets, cost centers, period close.
- If native accounting is approved: balanced double-entry journals, chart of accounts, fiscal periods, GL, trial balance, balance sheet, P&L, cash flow. Otherwise provide clean journal export to the client's accounting system. **Ask which path first.**
- Every posting is atomic, balanced, idempotent and traceable to its source document. Posted documents are immutable; corrections via reversal/credit note. Closed periods locked; reopening requires privileged approval and is audited.
- Tax, invoice numbering, rounding, revenue recognition, inventory valuation are configured with accountant approval; never imply statutory compliance without accountant validation. Payroll and tax filings are jurisdiction-specific and stay disabled until legal rules are approved.
- Costing: standard and actual manufacturing cost, landed cost, yield-loss, overhead allocation, COGS, margin by SKU/channel/customer; separate deposits, receivables, revenue and cash.

---

## 14. People, assets and maintenance

- HR: employee records (restricted), departments, shifts/rosters, attendance, leave, training and qualifications (link to QA/production eligibility, e.g. only trained operators on a line), restricted personnel documents. HR permissions separated from operations.
- Assets: register with serials, location, warranty, criticality, documents, service history, calibration schedule.
- Maintenance: preventive schedules (time/counter based), work requests, breakdown logging, technician assignment, spare-parts consumption, downtime impact on production capacity, MTBF/MTTR reporting.
- Utilities & sustainability: water, electricity, cleaning chemicals, waste, wastewater/reject-water ratio recorded where measurements exist.
- EHS: incidents, near-misses, inspections with restricted access.
- Do not claim IoT/sensor integration without real hardware/API evidence.

---

## 15. Public website, CMS and customer portal

- Preserve the existing visual experience (including the 3D visual language) and replace all copy and illustrations per §2.6; replace all content with Vita-Origin branding (placeholder tokens until approved).
- Pages: home, product catalog, product detail, about, quality & sourcing (only approved claims), sustainability (only approved), distributor inquiry, careers (optional), contact, FAQ, blog/news (optional), legal pages (terms, privacy, cookies — drafts flagged for legal review).
- Product data: variants and pack sizes, accessible media with alt text, approved ingredients/nutrition info, availability rules. **No invented health claims, certifications or awards.**
- SEO: metadata, sitemap, robots, structured data (Organization, Product), social cards, performance/accessibility budgets.
- CMS: draft → review → publish with permissions and versioning; scheduled publishing.
- Optional B2C checkout and B2B portal (each disabled until confirmed): registration/approval, address book, quotation requests, customer-specific approved pricing, cart, orders, payment status, shipment tracking, invoice downloads, reorder from history, support tickets.
- Payment gateway, delivery fees, taxes, consumer terms and guest checkout require client confirmation; use sandbox only until approved.
- Public catalog availability is separate from internal physical stock (show "in stock/limited/out" derived rules, never raw quantities, costs, formulas or warehouse data).
- Security: rate limiting, bot protection on forms, CSRF, spam/honeypot, file-upload restrictions.

---

## 16. Dashboards, reporting and intelligence

- Role-specific dashboards using real data, with date/site filters, drilldowns to source transactions, metric definitions (tooltip/doc), last-refresh time, permission-aware export. No invented charts or placeholder values presented as actual data; empty states are honest.
- Executive: net sales, gross margin, receivables, stock value, production yield, order fulfillment rate, quality holds, expiry risk, cash indicators.
- Procurement: lead time, delivery reliability, price variance, open PO aging, supplier scorecards.
- Production: plan vs actual, yield, scrap, downtime, changeover time, OEE only when availability/performance/quality inputs truly exist.
- QA: rejection rate, hold aging, deviations/CAPA status, complaint trends, recall-trace time.
- Inventory: movement, valuation, aging, stockouts, expiry ladder, reconciliation status.
- Sales: channel/SKU/customer performance, returns, collection, DSO, backorders.
- Finance: aging, expense, budget vs actual, period reports.
- Define denominators and treatment of returns/taxes; every report has a reconciliation test to source data. Large exports run async, are audited, and are permission-checked.

---

## 17. Automation and optional AI

- Start with deterministic automation: reorder alerts, expiry warnings, certificate/calibration reminders, approval escalation, maintenance due, overdue payments, daily summaries, anomaly flags (e.g. unusual yield variance, stock adjustment spikes).
- Demand forecasting only after sufficient history; compare to naive baselines; show uncertainty; suggestions require human approval.
- Optional AI assistant: read-only, permission-scoped tools, cited records, no access to confidential formulas unless explicitly approved; never send customer/formula data to an unapproved model/provider. No AI-controlled postings, purchases, batch releases, recalls, price changes or machine control. Core operations never depend on AI.
- All automations: configurable, deduplicated, retried with backoff, logged, and disable-able.

---

## 18. Security, roles and approvals

- Default deny; server-side policies at record and site scope.
- Roles (proposed): owner, executive, administrator, procurement, warehouse, production planner, operator, QA analyst, QA approver, sales, dispatcher, finance, HR, maintenance, auditor (read-only), distributor, customer. Action-level permissions: view, create, edit, approve, post, reverse, export, print, configure. Produce a permission matrix (`docs/security/PERMISSION_MATRIX.md`) generated from code/tests.
- Segregation of duties enforced (no self-approval of POs, adjustments, releases, journals, price changes where configured).
- Controls: MFA for privileged accounts where supported, secure session settings, rate limiting/lockout, CSRF, password policy, signed URLs, private storage, TLS, security headers/CSP, dependency scanning.
- Defend against SQL injection, XSS, IDOR, mass assignment, SSRF, path traversal, malicious uploads, CSV/formula injection, open redirects.
- Log sensitive access and all state changes (actor, time, entity, reason, correlation ID); redact secrets and unnecessary personal data. Retention/deletion policies require legal approval; support data-subject requests process.
- Emergency (break-glass) access is time-limited, reason-required, loudly logged. No default credentials ever; seed accounts only in dev/demo with random passwords printed once.

---

## 19. Data model and invariants

Core aggregates (adapt names to repo conventions): organizations/sites; users/roles/permissions; items/UOMs/SKUs; suppliers/customers; requisitions/RFQs/POs/receipts; lots/locations/stock_movements/reservations; recipes/recipe_versions/routings; work_orders/material_issues/batch_outputs/genealogy_links; inspection_plans/samples/results/releases/deviations/CAPAs; sales_orders/shipments/deliveries/returns; invoices/payments/journals/journal_lines; assets/maintenance_orders; employees/shifts; documents/approvals/audit_events/outbox_messages/idempotency_keys.

Invariants to enforce in DB and domain code (and test):
1. Stock balance = sum of ledger movements, per item/lot/location/status.
2. Available = on-hand − reserved − blocked; never negative without approved exception.
3. Only released, unexpired lots can be allocated to sales.
4. Quantity conservation across production within approved tolerance (inputs = outputs + waste + rework + variance).
5. Lot genealogy is complete and acyclic for every output lot.
6. Journals balance (Σdebits = Σcredits) per currency; posted documents immutable; closed periods locked.
7. Every document has unique number, lifecycle state, actor, timestamps, site.
8. Approval-required transitions cannot complete without a valid approval record.
9. Referenced master data cannot be hard-deleted.
10. Retried jobs/webhooks/imports never duplicate postings (idempotency).

Migrations: reversible where feasible, tested against realistic data, with documented recovery plan. Imports use staging → validate → dedupe → reconcile; never silently overwrite history.

---

## 20. UX requirements

- Preserve visual identity at component level; introduce Vita-Origin brand assets only after approval (use a clearly marked placeholder token set until then).
- Role-based navigation and home dashboards; searchable, sortable, paginated tables; saved filters/views; column chooser; bulk actions where safe; keyboard shortcuts for power users.
- Clear status chips, approval history timeline, reasons shown for blocked actions ("Cannot dispatch: lot L-… is on QA hold").
- Forms: inline validation, autosave drafts for long documents, keyboard-accessible, sensible defaults, unit-aware inputs.
- States: loading, empty, error, offline/slow network for warehouse and shop-floor screens.
- Destructive/irreversible actions need explicit confirmation with consequence text.
- Print-ready: labels, PO, batch sheet, delivery note, invoice, QC certificate, recall notice drafts; consistent PDF templates with logo/letterhead config.
- Accessibility (WCAG 2.1 AA target): contrast, focus states, labels, ARIA where needed, reduced-motion, keyboard-only operation. Test on mobile and desktop.
- No fake buttons, disconnected forms, static operational dashboards or placeholder workflows presented as finished. Unfinished features are hidden or labeled "Planned".
- Localization-ready; no hardcoded jurisdiction.

---

## 21. Infrastructure and operations

- Separate dev, staging, production. Repeatable deployment (scripts/CI), migration strategy, queue workers, scheduler, health checks, structured logging, error monitoring, alerting.
- Least-privilege service accounts, TLS, managed secrets, private encrypted backups. Agree RPO/RTO and availability targets with client; **test restores**, not just backups.
- Safe release/rollback procedure; backward-compatible migrations where practical; maintenance-mode runbook.
- Monitor: failed jobs, inventory reconciliation, payment webhooks, DB performance, storage, certificate expiry.
- CI pipeline: lint, static analysis, unit/integration/feature tests, browser tests, visual regression, dependency/security audit, build.
- No external service charges, live messages or live payments without authorization.

---

## 22. Performance and scale targets (confirm with client; defaults for planning)

Plan for: tens of concurrent users per site, hundreds of thousands of stock movements/year, millions of audit rows. Set and test budgets: p95 page response under 500 ms for list/detail screens with realistic data, scan-to-confirm under 300 ms server time, exports and reports async beyond a set row limit. Load-test concurrent reservations, receiving and posting. Record results in the ledger.

---

## 23. Implementation sequence and gates

Parallelize independent work safely; never skip dependencies. Optional features stay labeled until approved. Prioritize a working **procurement → production → sale vertical slice** before breadth.

- **Phase 0 — Audit, isolation, cleanup, reusable core, discovery register.** Gate: no LamLab data/branding at runtime (search + crawl evidence), existing reusable features pass tests, visual regression reviewed, ledger/register/decision log exist.
- **Phase 1 — Identity, permissions, sites, master data, audit, approvals, procurement, stock ledger.** Gate: partial receipt, quarantine, approval, transfer and concurrent-reservation tests pass.
- **Phase 2 — Recipes/BOM versions, production planning and execution, QA, genealogy.** Gate: full beverage batch with input/output reconciliation, failed-QC block, approved release, mock recall.
- **Phase 3 — Sales, CRM, distribution, invoicing, returns.** Gate: end-to-end order fulfillment with lot trace, partial dispatch, payment and return reconciliation.
- **Phase 4 — Costing, approved accounting scope, maintenance, HR, reports.** Gate: financial reconciliation; accountant/client review of configuration.
- **Phase 5 — Public website, customer/distributor portal, approved integrations, automation.** Gate: secure end-to-end portal workflows; visual acceptance.
- **Phase 6 — Data migration rehearsal, security/performance testing, backup restore, training, UAT, deployment, handover.** Gate: signed acceptance and operational readiness.

For each phase, the agent writes a short phase plan in the ledger (scope, tables, services, screens, permissions, tests, risks) before coding, and a phase report after.

---

## 24. "Beyond expectations" features (value-adds; label as optional until client approves)

Build only after the core vertical slice works; each is flagged in the register as `proposed`.
1. **Traceability in 60 seconds**: one-click trace from any lot to suppliers/batches/customers with printable report and mock-recall timer.
2. **Expiry & slow-mover radar**: expiry ladder, FEFO compliance rate, suggested discount/clearance lists.
3. **Electronic batch records** with print/PDF and digital sign-off.
4. **Control tower dashboard** per role with live KPIs and exception inbox (holds, overdue approvals, low stock, expiring certificates).
5. **Supplier scorecards** and automated certificate expiry reminders.
6. **Smart reorder & production suggestions** (deterministic first, forecast later) with human approval.
7. **Distributor self-service portal** (orders, statements, reorders, complaint logging).
8. **Mobile-first warehouse/shop-floor/sales-rep views** (installable PWA if stack allows).
9. **Margin analytics** by SKU/channel/customer with actual batch cost.
10. **Sustainability dashboard** (water/energy per liter produced, reject-water ratio) where data exists.
11. **Onboarding & demo mode**: guided tours, sample data toggle (synthetic, clearly marked), in-app help.
12. **Data migration kit**: templates, validators and reconciliation reports for opening balances.

---

## 25. Testing and delivery discipline

- Unit tests: calculations, unit conversions, rounding, state machines. Integration tests against the real DB for constraints, transactions, locking. Feature tests for permissions/policies. Browser tests for key workflows. Visual regression vs baseline.
- Must test: concurrency (double allocation), duplicate submissions, partial failures/rollbacks, expired lots, unit conversion, rounding, timezone boundaries, reversals, import errors, idempotent retries.
- Add a language/content test that fails the build if forbidden agency terms or developer placeholder copy (§2.6.1) appear in rendered public pages, translation files or seeders.
- Run lint, static analysis, security/dependency audit, migrations (fresh + upgrade), build and full suite. Never weaken or delete tests to get green; fix causes.
- Record commands, exit codes and artifacts in the ledger. Synthetic fixtures explicitly marked demo; never seed fake operational data into production.
- Commit coherent changes with clear messages; do not overwrite unrelated user work. No deploys or external mutations without approval.

### 25.1 Mandatory end-to-end acceptance scenarios (synthetic data only)
- **A** Purchase ingredients and packaging; partial receipt; quarantine; inspect; release; match invoice.
- **B** Plan water/electrolyte/juice batches with approved example formulas; reserve/issue lots; record yield and waste; produce packaged SKUs; hold/release; reconcile costs.
- **C** Fail inspection; demonstrate blocked dispatch.
- **D** Sell released stock; prevent overselling under concurrent requests; partial dispatch; invoice; allocate payment.
- **E** Return damaged/expired goods to quarantine; issue approved credit.
- **F** Trace a supplier lot to every affected batch and customer; simulate recall; reconcile.
- **G** Transfer between warehouses; count discrepancy; approve adjustment; reverse posting.
- **H** Unauthorized roles cannot view formulas, self-approve restricted transactions, or access another customer/site.
- **I** Retry jobs/webhooks without duplicate stock or financial posting.
- **J** Restore backup; verify records, attachments, ledgers.
- **K** Validate mobile/desktop UI, accessibility, printouts and export accuracy.
- **L** Reconcile reports to source transactions; demonstrate closed-period protection (if accounting enabled).
- **M** Public site/portal: product inquiry → distributor registration → approval → order → invoice download, with isolation checks.

---

## 26. Definition of Done, handover and honesty rules

A feature is done only when **UI, domain logic, persistence, permissions, validation, failure handling, audit and tests work together** and evidence is recorded. A module is not done because screens exist.

Handover package: source code; `.env.example`; deployment/runbook; schema and workflow docs; permission matrix; configuration register; import templates; report definitions; admin and user guides per role; backup/restore evidence; test results; UAT checklist; known limitations; support plan; training materials/sessions for operators, QA, warehouse, sales, finance and management.

Production readiness requires: real-environment validation, client-approved rules, reconciled migrated data, security review, restore rehearsal, client acceptance.

Honesty: never claim regulatory compliance, certification, guaranteed ROI, or complete production readiness without evidence. Report exact changes, tests, blockers and remaining scope truthfully.

---

## 27. Required repository documents (create/maintain)

```
docs/
  ledger/IMPLEMENTATION_LEDGER.md   # phase, evidence, risks, next actions
  ledger/REQUIREMENTS_REGISTER.md   # confirmed/assumed/proposed/blocked
  ledger/DECISIONS.md               # ADR-style decision log
  audit/REPO_AUDIT.md, KEEP_REMOVE_REFACTOR.md, UPGRADE_PLAN.md, baseline-screenshots/
  discovery/CLIENT_QUESTIONNAIRE.md, SAMPLE_DOCUMENT_REQUEST.md
  security/PERMISSION_MATRIX.md, THREAT_MODEL.md
  architecture/MODULES.md, DATA_MODEL.md, WORKFLOWS.md, INTEGRATIONS.md
  ops/RUNBOOK.md, BACKUP_RESTORE.md, RELEASE_PROCESS.md
  template/NEW_CLIENT_GUIDE.md, LICENSE_BOUNDARIES.md
  user-guides/<role>.md
```

---

## 28. Immediate execution instruction

1. Inspect the actual repository; write `REPO_AUDIT.md`; create branch and baseline tag; capture baseline screenshots and test/build results.
2. Set up isolated environment and sanitized `.env.example`.
3. Produce `KEEP_REMOVE_REFACTOR.md`; execute reversible cleanup in small commits; run the residue search and crawl (§2.3).
4. Create the ledger, requirements register, decision log and client questionnaire.
5. Establish core vs client boundary and the new-client template scaffolding.
6. Begin Phase 1 and continue autonomously through safe implementation, following the gates in §23.
7. Report exact changes, commands run, test results, blockers and remaining scope after each phase.

---

## Appendix A — Client onboarding questionnaire (use during demos and onboarding to confirm assumptions and collect client data)

**Business:** legal entities, countries, currencies, tax rules (VAT/GST, withholding), fiscal year, timezone, languages; factories, warehouses, production lines, shifts; headcount and expected system users by role.
**Products:** SKU list (water, electrolyte, juice), pack sizes/materials, units per case/pallet, shelf life, storage conditions, label/barcode standards, allergen and claim policy.
**Process:** process route per product family, batch sizes, line capacities, changeover/CIP practice, yield/loss norms, rework/scrap policy, in-process and final QC checks, who may approve what.
**Quality/regulatory:** applicable standards and authority requirements, certifications held, inspection plans/specs (to be supplied by their qualified staff), retained-sample and recall procedures.
**Supply:** supplier list, approval process, lead times, payment terms, import/export requirements.
**Sales:** channels, customers/distributors, price lists, discounts/promotions, credit policy, delivery model (own fleet/3PL), returnable packaging/deposits, online sales needs.
**Finance:** existing accounting software, chart of accounts, costing method, inventory valuation, approval limits, bank/payment methods, whether native accounting is wanted.
**HR/Assets:** attendance/leave rules, payroll in scope or not, equipment list, maintenance practice.
**Technology:** existing systems, data to migrate (and quality), hardware (scanners, label/receipt printers, scales, tablets), integrations (payment, SMS/WhatsApp, courier, accounting), connectivity at sites, hosting preferences, data residency.
**Service levels:** uptime expectations, RPO/RTO, support hours, training needs, go-live date and phasing priorities.
**Documents to request:** sample invoices, delivery notes, stock cards, batch/production sheets, QC forms, supplier orders, price lists, current reports and Excel files.
