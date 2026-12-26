# AGENTS.md — Vita-Origin Enterprise Platform (v4 — Immersive Liquid Design)

**Owner:** LamLab | **Client:** Vita-Origin (first paid client on the LamLab reusable core)
**Products:** packaged water, electrolyte drinks, juice
**Status:** Master engineering directive. **Ownership mode:** the client gave only a one-line brief ("a complete system from front-end to production, raw materials, sales, stock and everything in between") and no approved requirements. LamLab therefore owns scope, design and delivery decisions. Agents make decisions using the defaults in this file and record them; they do not wait for client answers. Any requirement the client later approves supersedes these defaults (see §3).

**Ownership principle:** LamLab builds a complete, configurable, industry-standard system. The client enters their own regulated and business-specific data (recipes, QC limits, shelf life, tax rates, prices, certifications) during onboarding. LamLab never fabricates that data; the product ships with the screens, validation and workflows to capture it, plus clearly labeled demo data.

---

## Session contract — read before editing

This is the repository instruction file. Install it as AGENTS.md at the Vita-Origin project root. If the automatically supplied instructions are truncated, open the complete file from disk through the end marker. The phase plan (§23) appears first for quick access. The detailed system specification follows it.

**Default scope is one phase per request.** Follow §28 for start, resume, individual steps and verification. Work autonomously inside the selected scope. Stop after its evidence report. Never start the following phase just because tests passed. A request to revise this document alone does not authorize application changes.

1. Inspect the actual working tree, applicable instructions and §0 records. Preserve local changes. Identify existing implementations before adding new ones. Map older ledger entries to the step IDs below by evidence. Keep completed work intact.
2. Write a short plan for the active step covering requirements, affected tables, services, screens, policies, tests, risks and rollback. Build a working path from storage to UI. Run checks and correct failures before marking a step complete.
3. Track each requirement by stable ID, owning step, implementation path, test and evidence. Separate client approval from engineering status. Use planned, active, blocked, verified or deferred for delivery. A deferral needs a reason and owner. Never quietly defer baseline functionality.
4. Record phase, step, commit or working-tree reference, environment, exact checks, outcomes, artifact paths, unresolved issues and next action in the ledger. Mark a gate PASS, FAIL or BLOCKED. Missing required evidence means BLOCKED. Re-run affected checks on resume.
5. For every gate run §25 checks applicable to the phase, review visual differences and verify rollback. Keep downstream scenarios pending until their dependencies exist. All A–M scenarios must be accounted for at release.
6. Before running any application command verify isolation under §2. Never point migrations, tests, crawlers, workers or seeds at the original business. Never invent production facts or authorize external effects. Use configured synthetic data for demonstrations.

**Scope decisions.** Build the public catalogue and distributor portal in Phase 5. Enable the portal for isolated evaluation and require authorized activation for live accounts. Deliver journal export by default. Native GL, B2C checkout, payroll, AI, live integrations and hardware control are outside the baseline. Machine control is prohibited. Follow §§3, 10, 13 and 17 for the exact boundaries.

## 23. Development sequence and acceptance gates

Keep the original phase numbers for compatibility with existing work. Each row is a separately deliverable step. Read rows in order. A step depends on the preceding one unless a narrower dependency is documented and verified. Each step inherits §§4–5 and §§18–22, including permissions, persistence, failure states, accessibility and audit. Deliver every requirement in the referenced sections by the end of its owning phase. Record any cross-phase dependency explicitly. Never simulate a future service in production.

### Phase 0 — Isolate the copy and build the new liquid design system (§§2–3)

| Step | Implement | Demonstrate before closing |
|---|---|---|
| 0.1 | Inspect Git roots, remotes, local changes and configuration without executing the app. Establish the recoverable baseline and isolated environment. | Show the target identity, recovery reference, disabled outbound drivers and a check that refuses unsafe database targets. Redact secret values. |
| 0.2 | Inventory routes, permissions, jobs, data, assets, original motion and breakpoints. Capture baseline screenshots and run the original tests in isolation. | Every route has a capture or a documented access failure. Record existing failures separately. |
| 0.3 | Initialize the ledger, registers, discovery pack and reuse plan. Separate reusable infrastructure and create new Vita-Origin tokens and client configuration. Remove traced agency content and integrations. | Fresh isolated install, residue scan, crawl, upgrade check and annotated visual diffs. Preserve valid legal attribution and framework identifiers. |
| 0.4 | Deliver redesigned public and admin shells, asset registry, §2.6.2 assets, reusable 3D scene runtime and a private scroll-directed prototype with synthetic examples. | Demonstrate all three families, scroll-linked 3D transitions, mobile and GPU fallbacks, missing media, keyboard controls and reduced motion. Demonstrate a clean second-client scaffold in a disposable folder. |

**Gate 0.** Show the running isolated copy, cleanup report and reviewed new Vita-Origin design baseline and working 3D prototype. Public catalogue data and publishing arrive in Phase 5. No dummy public links.

### Phase 1 — Receive materials and establish stock (§§5–8, 11, 18–19)

| Step | Implement | Demonstrate before closing |
|---|---|---|
| 1.1 | Identity, sites, role policies, MFA, audit viewer, configuration, approval inbox, numbering, outbox, jobs and private documents. | Deny cross-site access and self-approval. Retry a notification without duplication. Recover a failed job. |
| 1.2 | Master lists, item and partner detail, UOM conversions, supplier qualification, import preview, saved views, search, label and print utilities. | Reject duplicate barcodes, invalid conversions and unapproved suppliers. Re-import a valid file safely. |
| 1.3 | Movement journal, location balances, lot and pallet cards, reservations, expiry rules, opening stock and reconciliation. | Rebuild balances from movements. Race two claims for the last unit on the real database. Only one succeeds. |
| 1.4 | Requisition, comparison, PO approval, partial receiving, quarantine, incoming inspection plan, samples and QA disposition. | Receive part of an order twice with the same key. One receipt exists. Only QA can release the accepted portion. Rejected units stay unavailable. |
| 1.5 | Transfers, count sheets, approved corrections, supplier returns, invoice matching, landed charges, reorder suggestions and supplier reports. | Reconcile a short transfer, reverse a count adjustment, block an over-tolerance invoice and show open PO quantities. |

**Gate 1.** Run A and G plus applicable H, I and K. Hand off inspected lots, outstanding purchase balances and matched invoice references. Payment settlement belongs to Phase 4. Build the incoming QA service once and extend it in Phase 2.

### Phase 2 — Make, inspect and trace beverages (§§9–11)

| Step | Implement | Demonstrate before closing |
|---|---|---|
| 2.1 | Restricted formula editor, version comparison, packaging BOM, routing, yield, conversions, approval and effective dates. | A planner can schedule without reading restricted fields. A new revision cannot change a released work order. |
| 2.2 | Demand entry, line/shift calendar, capacity conflicts, net material demand, shortage review, requisition proposals and reservation. | Competing jobs cannot overbook a line or stock. Show a shortage and its approved procurement path. |
| 2.3 | Tablet execution, material issues, intermediate lots, checks, downtime, waste, partial output, packaging, pallet labels and batch sheet. | Resume an interrupted run without duplicate consumption. Reconcile the batch by unit and link each output to inputs. |
| 2.4 | Extend QA to in-process and finished lots, deviations, CAPA, retained samples, controlled SOPs, instrument and training checks, rework and release. | Failed checks prevent closure or release. Preserve original results on retest. Demonstrate separately authorized disposition. |
| 2.5 | Trace explorer, containment, recall register, mock drill, reconciliation and draft notices. | Trace a split and merged lot both ways, hold descendants, exclude unrelated stock and record elapsed time. No live notices. |

**Gate 2.** Run B for all three product families through physical reconciliation, C at allocation, F through warehouse stock and H for formula access. Record actual cost inputs for Phase 4. Repeat C and F with real shipment records in Phase 3.

### Phase 3 — Sell, deliver and handle returns (§12 and operational parts of §13)

| Step | Implement | Demonstrate before closing |
|---|---|---|
| 3.1 | CRM, visits, territories, agreements, price versions, quotations, credit checks, orders and backorders. | Validate price at confirmation, restrict overrides and block excess credit. Link confirmed demand to planning. |
| 3.2 | Allocation, pick waves, packing, route manifest, scan validation, dispatch, delivery proof, failed deliveries and returnable packaging. | Place a hold after picking. Dispatch must fail until safe reallocation. Trace partial delivery and undelivered stock. |
| 3.3 | Invoice issue, receipt allocation, outstanding balance, collection handover and printable delivery/invoice documents. | Retry a receipt, allocate across invoices and reconcile cash with the driver manifest. Preserve unpaid balances. |
| 3.4 | Return authorization, quarantine, inspection, credit notes, refunds, complaint escalation and customer recall tracing. | Prevent excess returns and duplicate credits. Trace a supplier lot to exact customers, quantities and outstanding recovery. |

**Gate 3.** Run C–F, H and I across procurement through customer delivery using persisted records. Reconcile quantities, collection and receivables. This is the first full commercial demonstration.

### Phase 4 — Reconcile costs and run the business (§§13–14, 16)

| Step | Implement | Demonstrate before closing |
|---|---|---|
| 4.1 | WIP, landed cost, labor, overhead, scrap, stock valuation, COGS, cost variance and margins. | Reconcile B to cost layers and source expenses. Prove a transfer creates no profit and a return references original cost. |
| 4.2 | Extend existing invoices and allocations to AP, AR, expenses, bank import, reconciliation, budgets, period locks and journal export. Implement native GL only under the approved option. | Match a supplier payment, reject duplicate bank rows, balance export control totals and demonstrate reversal in an open period. |
| 4.3 | Employee files, attendance, shifts, leave, qualifications, assets, calibration, preventive service, breakdowns, spares, utilities and incidents. | Expired qualifications stop restricted tasks. Maintenance removes line capacity. Parts reconcile to stock. Deny HR details to operators. |
| 4.4 | All §16 dashboards, report definitions, exception queues, filters, source drilldown, authorized exports and scheduled reconciliation. | Compare each metric to a fixed fixture, including a return, missing measurement and zero denominator. Deny revoked export access. |

**Gate 4.** Complete B and L. Review period totals, accounting mapping and assumptions with the designated reviewer. Separate synthetic test success from outstanding accountant approval.

### Phase 5 — Publish and serve distributors (§§15, 17, 20)

| Step | Implement | Demonstrate before closing |
|---|---|---|
| 5.1 | CMS editor, media, preview, revisions, timed publication, SEO and legal/claim review. Connect the Phase 0 shell to approved product projections. | Unpublished variants, rejected claims and private fields never appear in HTML, metadata, caches or feeds. Roll back a page revision. |
| 5.2 | Home, range, details, quality, company pages, contact and distributor application, with the full §20.1–20.3 liquid storytelling and interaction specification. | Demonstrate the full scroll-directed 3D journey and complete a keyboard and mobile enquiry. One submission produces one CRM record. Verify deep links, back navigation and missing media. |
| 5.3 | Account review, invitations, portal, account pricing, quotes, cart, order history, reorder, tracking, statements, invoices and support. | Run M. Try a second account's record, file and export. Revalidate changed prices and unavailable products before reorder. |
| 5.4 | Reminders, approvals, alert preferences, delivery logs and approved adapters behind flags. | Simulate timeout, replay, disabled integration and recovery. Verify one effect per event and a visible failure queue. |

**Gate 5.** Run K and M across all supported layouts. Inspect actual rendered routes, PDFs, metadata and namespaced caches. Record live integration tests separately from sandbox results.

### Phase 6 — Migrate, rehearse and hand over (§§21–22, 25–27)

| Step | Implement | Demonstrate before closing |
|---|---|---|
| 6.1 | Map legacy IDs and import masters, opening lots, open orders, balances and documents in dependency order. | Rehearse twice in isolation. Compare counts, quantities by lot, amounts by currency and file hashes. Resolve exceptions before cutover. |
| 6.2 | Complete threat review, permissions, performance, accessibility, responsive, print, disaster recovery and release tests. | Run A–M on a release candidate. Restore DB, private media and configuration into isolation. Measure recovery time and data loss. |
| 6.3 | Role training, client UAT, issue resolution, sign-off pack, deployment and rollback rehearsal. | Named owners accept results and remaining risks. Document migration freeze, final delta, abort criteria, contacts and recovery decision. |
| 6.4 | Only with explicit deployment authorization, execute cutover, reconcile, smoke-test, enable approved integrations and monitor. | Verify logins, balances, QA restrictions, queue, scheduler, backup and portal isolation. Hand over runbooks and support ownership. |

**Gate 6.** Report separately whether staging passed, the client accepted, production was authorized, deployment occurred and live verification passed. Stop at the last evidenced milestone. If reconciliation fails, suspend writes, retain evidence and follow the rehearsed recovery plan. Never discard intervening transactions.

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
Safety / food safety > data integrity & security > legal/client-approved requirements > correctness > Vita-Origin UX quality > speed > elegance.

### 0.2 Glossary
- **Core**: reusable LamLab foundation (auth, roles, CMS, media, localization, notifications, admin shell, deployment tooling). No client data.
- **Client layer**: Vita-Origin domain modules, config, branding, seed/demo data.
- **Lot / batch**: traceable quantity of an item. **Quarantine**: stock not yet released. **FEFO**: first-expired-first-out. **BOM**: bill of materials. **COA**: certificate of analysis. **CIP**: clean-in-place. **CAPA**: corrective and preventive action. **WIP**: work in progress. **PO/GRN/RFQ**: purchase order / goods receipt note / request for quotation.

---

## 1. Mission

Build a secure, maintainable, integrated beverage-manufacturing ERP, public storefront and customer/distributor portal for Vita-Origin, covering the full chain: **demand → procurement → receiving & QC → warehousing → formulation → production → quality release → sales → distribution → returns → finance/costing → reporting**, plus HR/maintenance and a public web presence.

Deliver measurable business value, not decorative dashboards: fewer stockouts and expiries, faster order-to-cash, complete lot traceability, controlled quality release, accurate batch costing, and audit-ready records.

The product must feel premium and complete for a first client: coherent, fast, polished, and demonstrably real (working end-to-end scenarios, real data in every widget, printable documents, exportable reports).

---

## 2. Repository transformation (LamLab copy → Vita-Origin)

This repository is a copy of the LamLab website codebase. LamLab's original repo, history and production deployment must remain untouched.

### 2.1 Safety and isolation (mandatory, before any edit)
- Inspect: framework and versions, dependencies, routes, migrations, models, controllers, services, views, assets, jobs, tests, integrations, env keys, deployment config. Write findings to `docs/audit/REPO_AUDIT.md`.
- On first setup create local branch `vita-origin/main-work` and a recoverable baseline commit/tag `baseline-lamlab-copy`. On resume verify and reuse these references. Never move a pre-existing tag or include unrelated local work. Never force-push; never push to production without approval.
- Use a **new** environment: new database name, storage namespace/bucket, app key, app name/identity, mail/payment/analytics accounts, queue and cache prefixes. Never connect to LamLab live database, storage, mail, payment, analytics or AI accounts. Never delete production data or secrets.
- Provide a sanitized `.env.example`; no secrets in source, logs, fixtures or screenshots. All real outbound integrations (mail, SMS, payment, webhooks, AI) are **disabled by default** and use log/fake drivers in dev.
- Record baseline: test results, build results, and screenshots of every public and admin route at mobile (375), tablet (768) and desktop (1440) widths into `docs/audit/baseline-screenshots/`.

### 2.2 Complete UI/UX transformation — immersive 3D liquid experience (non-negotiable)

Preserve the reusable engineering foundation, NOT the inherited visual design. Reimagine the entire public frontend as a premium, original beverage-brand experience built around water, juice, hydration and fluid dynamics. This directive supersedes every earlier instruction to preserve LamLab's appearance.

- Redesign the complete visual system: typography, palette, spacing, navigation, page structure, boxes, cards, grids, buttons, forms, icons, backgrounds, section boundaries, transitions and responsive compositions. No inherited agency-style layout is mandatory.
- Make the public website a continuous, scroll-directed 3D liquid environment: sculptural beverage packaging, transparent water, flowing ribbons, droplets, ripples, refraction, realistic lighting and depth. Each section must have a purposeful visual composition and a meaningful transition into the next; avoid a collection of disconnected rectangular cards.
- Build actual interactive 3D scenes and scroll-linked camera/object animation on capable devices, not merely flat illustrations, generic rotating cubes, CSS gradients or entrance fades. Use the scene contract in §20.3.
- Preserve sound backend services, authentication, CMS, validation, accessibility semantics, permissions and business logic. Reuse or refactor components by capability rather than by appearance. Keep the existing framework unless a separately justified upgrade is necessary.
- Redesign the ERP and distributor portal as a coherent, clean, beverage-branded operational interface. Use restrained depth and motion; never place decorative liquid simulations behind dense grids, scanners, ledgers, approval controls or forms.
- Establish an original Vita-Origin design system with reusable tokens, components and scene primitives. Provisional creative choices may be implemented and recorded without waiting for client approval; final logos, packaging, claims and brand assets require approval before publication.
- Capture inherited screenshots for recovery and functional comparison, then establish a new reviewed Vita-Origin visual baseline. Intentional redesign differences are expected. After each phase review regressions against the new baseline, not visual similarity to LamLab. Never blindly update snapshots.

### 2.3 Cleanup (remove LamLab-specific material after tracing references)
Remove or replace: service catalogs, offers, portfolios, case studies, testimonials, team bios, pricing, sales copy, AI chat/assistant integrations, SEO metadata, sitemap entries, seed data, demo users, routes, controllers, jobs, mail templates, notification templates, translations, assets (logos, images, fonts if brand-specific, favicons, OG images), analytics IDs, social links, schema.org data, robots/sitemap hostnames, package names, composer/npm metadata, README text, license headers where inappropriate.
- Also remove: unused code, duplicate utilities, dead feature flags, abandoned dependencies, commented-out blocks, stale migrations only if safe (otherwise add a squash plan).
- Keep and harden reusable infrastructure where sound: authentication, roles/permissions, CMS, media handling, localization, validation, notifications, queue/scheduler setup, deployment scripts.
- **Verification (required):** repo-wide case-insensitive search for `lamlab`, LamLab domains, emails, phone numbers, addresses, social handles, analytics/tracking IDs, API keys, and names of LamLab customers. Disposable isolated test database only. Fresh-database run (`migrate:fresh` + seed) and a crawl of every route must show zero LamLab branding or customer data. Save the search commands and output to the ledger.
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

The codebase came from a tech/agency website. Neither its agency visual identity nor its agency language may survive the transformation. Every public and admin string must read as a beverage manufacturer and supplier, never as a software/agency firm.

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

### 2.6.2 Original liquid art direction and asset system (mandatory)

- Default provisional palette: clear aqua, deep ocean blue, luminous white and restrained citrus accents. Water uses cool transparent materials; electrolyte drinks use energetic fluid ribbons; juice uses rich fruit-inspired colors and translucent liquid. These are creative defaults, not approved brand facts.
- Replace the inherited dark/lime isometric identity, boxed agency grids and generic artwork with original fluid silhouettes, layered depth, curved section edges, sculptural product showcases and editorial typography. Avoid excessive glassmorphism, illegible translucent text, repetitive cards and decorative effects without purpose.
- Required reusable assets: water bottle, electrolyte sports bottle, juice bottle/carton, droplets, liquid surfaces and ribbons, fruit elements, crate, pallet, filling line, tank, lab equipment and truck. Use optimized 3D models/materials for key public scenes and responsive rendered artwork for fallbacks. Keep packaging neutral until approved; do not imply real product specifications or facilities.
- Maintain an asset manifest with source, license, approval state, family/SKU mapping, file size, fallback, alt text and scene usage. Never use unlicensed models or claim that conceptual renderings depict actual facilities.
- Product cards and detail pages resolve approved SKU media first, then approved family artwork, then neutral bundled conceptual assets for isolated previews. Public publication requires appropriate reviewed media. Keep product labels and actions in accessible HTML.
- Create a new responsive header, wordmark treatment, mobile navigation, footer, liquid section transitions, product showcase and editorial modules. Use a provisional wordmark until approved. Keep operational components visually related but optimized for clarity.

---

## 3. Discovery and configuration contract

The client has provided only a one-line brief and no approved requirements, so LamLab defines the baseline scope. Discovery shifts from "waiting for answers" to **assume, build configurable, then validate with the client during demos and onboarding**.

- Maintain `docs/ledger/REQUIREMENTS_REGISTER.md` (or DB table + admin screen) with columns: ID, requirement, module, state (`assumed | proposed | confirmed | client-data-required | blocked`), owner, acceptance criterion, evidence, date. Default state for everything in this file is `assumed`; it becomes `confirmed` only when the client signs off.
- **Default scope (assumed):** single legal entity, one factory, one or more warehouses, multiple production lines, direct + retail + distributor channels, single base currency with multi-currency support, native inventory/production/quality/sales, journal export with optional approved native ledger, B2B portal in scope, B2C checkout off, payroll off, AI off. Everything is configurable so these assumptions can change without rewrites.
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
- If native accounting is approved: balanced double-entry journals, chart of accounts, fiscal periods, GL, trial balance, balance sheet, P&L, cash flow. Otherwise provide clean journal export to the client's accounting system. Use export as the default pending accountant confirmation.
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

- Rebuild the entire public visual experience as the original immersive 3D liquid design in §§2.2, 2.6 and 20; use provisional brand tokens until approved.
- Pages: home, product catalog, product detail, about, quality & sourcing (only approved claims), sustainability (only approved), distributor inquiry, careers (optional), contact, FAQ, blog/news (optional), legal pages (terms, privacy, cookies — drafts flagged for legal review).
- Product data: variants and pack sizes, accessible media with alt text, approved ingredients/nutrition info, availability rules. **No invented health claims, certifications or awards.**
- SEO: metadata, sitemap, robots, structured data (Organization, Product), social cards, performance/accessibility budgets.
- CMS: draft → review → publish with permissions and versioning; scheduled publishing.
- Required B2B portal with controlled activation and optional B2C checkout: registration/approval, address book, quotation requests, customer-specific approved pricing, cart, orders, payment status, shipment tracking, invoice downloads, reorder from history, support tickets.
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
2. Available = eligible released on-hand − active eligible reservations; never negative without approved exception.
3. Only released, unexpired lots can be allocated to sales.
4. Quantity conservation across production within approved tolerance (inputs = outputs + waste + rework + variance).
5. Lot genealogy is complete and acyclic for every output lot.
6. Journals balance (Σdebits = Σcredits) per currency; posted documents immutable; closed periods locked.
7. Every document has unique number, lifecycle state, actor, timestamps, site.
8. Approval-required transitions cannot complete without a valid approval record.
9. Referenced master data cannot be hard-deleted.
10. Retried jobs/webhooks/imports never duplicate postings (idempotency).

Migrations: reversible where feasible, tested against realistic data, with documented recovery plan. Imports use staging → validate → dedupe → reconcile; never silently overwrite history.

### 19.1 Transaction and integration contracts

- Maintain a schema dictionary per module with field type, nullability, ownership, keys, indexes, retention, sensitivity and migration path. Scope parent and child records consistently. Enforce unique document numbers by site/type/year and unique barcode identities. Index open work by site/status/date, stock by site/item/lot/bin, and genealogy in both directions.
- Define each command by actor, site, target, expected version, request key, validated payload, preconditions, state change, ledger effects and response. For example, receiving requires PO line, warehouse/bin, supplier lot, applicable dates, quantity and unit. Return the receipt number, internal lot, quarantine balance and audit reference.
- Within one transaction authenticate scope, lock affected rows in stable order, recheck mutable rules, write document and lines, movements, projections, audit and outbox, then commit. Authorize before returning any cached result. Scope request keys by organization, actor and operation. Replay identical requests with the original result. Reject changed payloads under the same key. Rollback leaves no partial posting.
- For HTTP use 422 with field errors for invalid inputs, 403 or concealed 404 for unauthorized access, 409 for stale versions and conflicts, and a correlation ID for unexpected failures. Preserve drafts. For asynchronous work return a scoped status link. Check access again at execution and download.
- Define adapter owner, version, settings, timeout, retry policy, dedupe key, reconciliation and disable switch. Verify webhook signature and freshness, persist provider event ID uniquely and process out of order safely. Keep failed messages available for controlled replay. Never retry an uncertain payment blindly.

### 19.2 State and balance rules

| Record | Normal progression | Exception or correction |
|---|---|---|
| PO | Draft → submitted → approved → issued → partly received → received → closed | Reject to revise. Amend by new version. Cancel only outstanding quantity. |
| Receipt and lot | Posted receipt → quarantine → reviewed disposition | Split accepted and rejected quantities. A later hold overrides reservations and triggers reallocation review. |
| Work order | Draft → planned → approved → reserved → running → completed → reconciled → closed | Pause on deviation. Return unused issues. Correct posted quantities by linked movements. Finished lot release is independent. |
| Inspection | Requested → sampled → recorded → reviewed → disposition | Retests link to original results. Preserve failed history. A passed measurement alone never releases a lot. |
| Sale | Draft → confirmed → allocated → picked → dispatched → delivered → closed | Derive partial progress per line. Release unused reservations on cancellation. Returns create separate documents. |
| Invoice | Draft → posted → partially settled → settled | Dispute or hold prevents prohibited settlement. Credit notes and reversals link to original lines. |
| Recall | Open → contained → traced → actioned → reconciled → closed | Reopen with authority and reason. Record affected, recovered, disposed and outstanding quantities without double counting. |

- Use one physical status per quantity partition. Reservations are commitments against eligible stock, never a second physical balance. On-hand includes physical stock at the site. Exclude transit from both endpoints while dispatched. Available equals eligible released on-hand less active reservations against that eligible stock. Count each exclusion once. Revalidate eligibility at pick and dispatch. Never permit an exception to bypass QA or expiry.
- Compare like units only. Snapshot conversions, precision, rounding, currency rates and effective policies. Reconcile bulk, packaging and countable units separately. Record residuals once. Track rework through new output identities. Do not sum liters and bottles or parent and child lots.
- For planning, calculate net need from dated demand plus safety stock less eligible supply and confirmed inbound by due date. Count each reservation or order once. Show lead-time risk. No automatic purchasing.
- Define net sales as posted sales excluding tax after discounts and credits, gross margin as net sales less matched COGS, and outstanding balance as posted charges less applied credits and payments under approved rules. A refund settles credit, without reducing sales twice. Show unavailable for missing costs or undefined ratios. Store formula versions, filters, currency and source links in report definitions.

**Synthetic regression fixture.** Order 100 units, receive 60 and leave 40 open. Release 50 and hold 10. Reserve 30 and verify 20 available. Dispatch 18 against the reservation. Expect 42 on hand, 12 reserved and 20 available. Receive a damaged return of 3 into quarantine. Expect 45 on hand and still 20 available. For a separate tax-free demo invoice at 10 currency units per dispatched unit, post 180, apply 100 and credit 30. Expect 50 outstanding. Replay each command and verify unchanged balances.

---

## 20. UX requirements

- Apply the new Vita-Origin design system at component level; use provisional assets in isolated previews until approved for publication.
- Role-based navigation and home dashboards; searchable, sortable, paginated tables; saved filters/views; column chooser; bulk actions where safe; keyboard shortcuts for power users.
- Clear status chips, approval history timeline, reasons shown for blocked actions ("Cannot dispatch: lot L-… is on QA hold").
- Forms: inline validation, autosave drafts for long documents, keyboard-accessible, sensible defaults, unit-aware inputs.
- States: loading, empty, error, offline/slow network for warehouse and shop-floor screens.
- Destructive/irreversible actions need explicit confirmation with consequence text.
- Print-ready: labels, PO, batch sheet, delivery note, invoice, QC certificate, recall notice drafts; consistent PDF templates with logo/letterhead config.
- Accessibility (WCAG 2.1 AA target): contrast, focus states, labels, ARIA where needed, reduced-motion, keyboard-only operation. Test on mobile and desktop.
- No fake buttons, disconnected forms, static operational dashboards or placeholder workflows presented as finished. Unfinished features are hidden or labeled "Planned".
- Localization-ready; no hardcoded jurisdiction.

### 20.1 Layout specification

Inventory the inherited shell for recovery, then define original Vita-Origin tokens, fluid typography, responsive grids, depth, curves and motion. The dimensions below govern accessible content alignment, not mandatory visible boxes. Public scenes may span the viewport and overlap visually without obscuring content. Record design decisions and evidence. Never introduce a second CSS framework for one page.

| Width | Public site | Portal and ERP |
|---|---|---|
| ≥1200 px | Centered 12-column grid, 1440 px maximum content, 24 px gutters. Design a new floating or integrated header with clearly visible primary actions. | 240 px collapsible navigation, 64 px top bar, fluid workspace. Use an 8/4 split for editor and summary when space allows. |
| 768–1199 px | Eight columns, 20 px gutters, 4/4 hero if labels fit, two catalogue cards per row. Collapse overflowing nav before wrapping. | 72 px rail or drawer, contextual inspector as overlay. Tablet receiving and production favor the active task. |
| 320–767 px | Four columns, 16 px outer padding, single reading order, compact menu, stacked cards. Keep primary action visible before long copy. | Drawer, page title, primary action and one task per view. Convert secondary detail to disclosures. Keep totals and confirmation accessible above the safe area. |

- Use a consistent spacing scale, fluid display headings and readable body type. Defaults for new components are 16 px body, 14 px minimum operational labels, 44 × 44 px touch targets and 48 px scan controls. Use tabular numerals and explicit units. Test long translated labels, large monetary values and 200% zoom.
- Confine horizontal scroll to labeled data grids with pinned identifier and visible scroll cue. Keep a usable list alternative for complex grids. Dialogs trap focus, close with Escape when safe and restore focus. Announce saves, validation and scan outcomes. Never rely on color, motion, sound or hover alone.
- Store design references, states, screenshots and intentional differences in docs/design/. Include widths 320, 375, 768, 1024 and 1440, tablet landscape, touch and reduced motion. Test short viewports with the virtual keyboard visible.

### 20.2 Page composition and navigation

Routes below express intent. Adapt paths to repository conventions and maintain a route register with screen, policy, data source, actions, empty/error states and browser test. Only expose working destinations.

| Surface | Composition in reading order | Required behavior |
|---|---|---|
| Home / | Header, 5-column headline and two actions beside 7-column beverage stage, accessible category selector, sculptural range showcases, approved quality story, distributor invitation, footer | “Explore products” opens the selected range. “Become a distributor” opens the enquiry. Mobile order is title, actions, stage, controls. Keep the stage and selector together. |
| /products | Title, category tabs, pack filters, result count, responsive 3/2/1-column sculptural product gallery, pagination | Card shows category, own product render, product name, available pack choices and detail link. Keep filter state in URL. Restore scroll on return. Clear filters on no matches. |
| /products/{slug} | 7-column media stage and 5-column name, variant selector, approved attributes and enquiry action. Follow with approved label details, FAQ and related products. | Changing pack updates media, visible SKU information, URL and enquiry context together. Hide missing optional facts. Unpublished variants return a safe unavailable state. |
| Company, quality, sustainability and FAQ | Editorial heading, process illustration, short sections, accessible disclosure list and contact link | Show only reviewed information. Suppress empty sections and links. Include legal, privacy and consent links appropriate to configuration. |
| /distributors and /contact | 5-column dimensional distribution scene and 7-column labeled form. Move illustration below form on small screens. | Capture business or personal contact as appropriate, region, preferred contact, product interest, message and required consent. Preserve input on failure. Return a reference without exposing CRM data. |
| /portal | Account switcher for authorized memberships, open orders, outstanding balance by currency, recent deliveries, reorder and help | Sections for catalogue, cart, quotations, orders, shipments, invoices, statements, addresses and tickets. Clear account-specific state on switch. Confirm changes before resubmission. |
| /admin/content | Page tree, editing canvas, publication panel, preview size controls and revision history | Require claim review and accessible media. Preview uses temporary authorized URLs. Publishing invalidates affected pages and feeds. |
| /admin | Site and date context, role-specific exceptions, recent work and drillable metrics | Group navigation by purchasing, stock, production, quality, sales, finance, people, maintenance, reports and settings. Hide inaccessible groups. Deep links enforce identical policy. |

**Operational layouts**

1. List pages place breadcrumb and title above filters, saved view, primary action, results and pagination. Detail pages place number, site, version, status and allowed actions above lines, attachments, approvals and history. Show last editor on stale saves and offer compare/reload.
2. PO and order editors show supplier/customer, dates and terms above line entry. Keep quantity, UOM, price, discount and totals aligned. Show approval reasons, credit or matching exceptions in the summary. A draft save never posts.
3. Receiving and picking show the current document, progress, active scan field, expected item, lot, expiry, bin and quantity, then a confirmation strip and recent scans. Provide manual entry for scanner denial. Pending scans have local IDs, visible retry/discard and server acknowledgement. Never display offline actions as posted.
4. Production presents a line/shift calendar with a keyboard list alternative. The operator sees batch and step, expected inputs, actuals, checks and next authorized action. A blocking deviation links to its record. Keep the selected batch on reconnect.
5. QA presents sample queue, specification version, result and unit grid, evidence and separate review panel. Trace view places the selected lot between upstream and downstream records. Offer a sortable accessible table with the same quantities, units and links.
6. Finance pairs source lines and reconciliation candidates with residual amounts. HR and maintenance use schedule plus detail and history. Reports display site, period, source timestamp, metric definitions, totals and drilldown before charts. Keep forms and ledgers clear of decorative overlays.

### 20.3 Immersive 3D liquid storytelling and scroll choreography (mandatory)

**Creative goal:** a premium beverage campaign experienced through scrolling. The website is not a video player or a static illustration gallery. On capable devices the scroll position drives real 3D scene state while semantic HTML remains the source of content and navigation.

#### 20.3.1 Homepage scene sequence

| Chapter | Visual choreography | Functional content |
|---|---|---|
| Arrival | A suspended droplet expands into a clear liquid surface; a beverage silhouette emerges with controlled refraction and cinematic light. | Brand introduction, explore products and distributor CTA visible immediately. |
| Water | Camera moves around a bottle; ripples and a flowing water ribbon connect the hero to the range. | Water family and approved pack options. |
| Electrolyte | Liquid ribbon changes direction and accent; sports packaging rotates into focus with energetic but controlled motion. | Electrolyte range and approved attributes. |
| Juice | Warm liquid, fruit-inspired forms and product packaging enter through a continuous fluid transition. | Juice range and approved variants. |
| Quality and production | Transition into a conceptual filling/quality scene with restrained depth and droplets. | Reviewed process and quality information only; no fabricated facility or certification claims. |
| Distribution | Bottles group into cases and a pallet; camera pulls back into the partner invitation. | Distributor enquiry, contact and clear next steps. |
| Closing | Liquid motion settles into a calm footer composition. | Navigation, legal links and contact details. |

Catalogue pages use interactive product showcases and family-specific fluid backgrounds. Product detail pages use an inspectable 3D stage, accessible variant controls and approved product data. Company and quality pages use editorial scenes with purposeful scroll transitions. Contact pages use restrained motion that never interferes with form completion. No forced animation on transactional screens.

#### 20.3.2 Implementation architecture

- Retain the existing application stack. Default implementation: a lazy-loaded Three.js/WebGL scene module integrated with the existing asset build, using a scroll timeline (native scroll progress or a justified GSAP ScrollTrigger integration). Pin dependencies, verify licenses and record the choice. Do not migrate the application to a new framework merely for 3D.
- Use a shared scene host, asset loader, quality manager, scroll timeline, chapter registry, camera controller, material library and lifecycle/disposal service. Keep scene configuration separate from business data and CMS publication logic. Prefer one active canvas per viewport, not a renderer per card.
- Use optimized GLB/glTF models, compressed textures where supported, reusable geometry and controlled physically based materials. Use shader-driven waves, droplets, meshes and ribbons for convincing liquid motion; expensive real-time fluid simulation is not required. Use realistic reflections and refraction approximations without sacrificing readability or frame rate.
- Define chapter start/end progress, camera position and target, object transforms, material parameters, lighting, content visibility and fallback for each scene. Interpolate deterministically from scroll position; support reverse scrolling, resize, refresh, deep links and rapid navigation. Keep native scrolling; no scroll hijacking, mandatory long pinning or blocked touch gestures.
- Reserve stable canvas dimensions. Render HTML headings, links, forms and product details independently of WebGL. Never encode essential information only in the canvas. No blocking loader or compulsory intro. Provide pause/skip controls where motion persists.
- On mobile, preserve the narrative and interactive 3D where device capability permits; simplify geometry, effects, particles and camera travel. Use adaptive pixel ratio and quality tiers. On reduced motion, WebGL failure, context loss, disabled JavaScript or low capability, show responsive static renders with the same content and actions. Pause offscreen and in hidden tabs; release resources on navigation.
- Product selection synchronizes model/media, variant, accessible state, URL and enquiry context. Keyboard and touch controls work independently of hover. Prevent stale asynchronous asset loads from replacing the active variant.

#### 20.3.3 Performance, accessibility and verification

- Initial planning budgets: ≤200 KB compressed route-specific 3D JavaScript (excluding shared dependencies), ≤2 MB initial scene assets, ≤8 MB total lazy-loaded homepage scene assets; document and justify any measured exception. Prefer progressive loading, compressed models and responsive posters. Do not preload every scene.
- Target smooth 60 fps on capable desktops and at least 30 fps on representative mid-range mobile devices; lower quality automatically when sustained frame time exceeds the tier budget. Record device, browser, resolution, frame-time distribution and actual transferred bytes. These are engineering targets, not guaranteed device performance.
- Target mobile LCP ≤2.5 s, CLS ≤0.1 and INP ≤200 ms at the 75th percentile when field data exists; record lab results separately. No animation-induced layout shift or inaccessible contrast. Meet §20 accessibility requirements.
- Test 320–1440 px and wider desktop, touch, keyboard, reduced motion, no WebGL, context loss, slow network, reverse scroll, deep links, repeated route navigation, missing assets and form submission during animation. Capture screenshots at fixed chapter progress and screen recordings of full journeys. Check resource disposal and absence of console errors.
- Gate 0 requires a working original liquid prototype with all three product families and reviewed fallback states. Gate 5 requires the complete production-ready public journey connected to approved CMS projections, with performance and accessibility evidence. A static grid with fade-in effects, generic rotating object or video background alone fails acceptance.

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

## 24. Baseline and optional enhancements

Earlier lists mixed required features with optional upgrades. The phase table and detailed module requirements govern baseline delivery. Build trace reports, mock drills, expiry alerts, batch sheets, approval history, supplier scores, planning suggestions, distributor self-service, mobile workflows, margin reporting, measured utility records and migration tools in their assigned phases.

Record separately as proposed enhancements after Gate 3, subject to client approval and measured need.

- Timed one-click trace target under 60 seconds, clearance recommendations and advanced forecasting.
- Legally recognized digital signatures, live streaming dashboards, installable offline PWA and guided tours.
- Extended sustainability analytics, route optimization, GPS and approved read-only sensor feeds.
- New sales channels, payment providers or AI tools follow the controls in §§12–18. Document cost, access, test environment, rollback and acceptance criteria before enabling.

---

## 25. Testing and delivery discipline

- Unit tests: calculations, unit conversions, rounding, state machines. Integration tests against the real DB for constraints, transactions, locking. Feature tests for permissions/policies. Browser tests for key workflows. Visual regression against the reviewed Vita-Origin baseline; retain inherited captures for recovery and intentional redesign comparison. Include deterministic 3D chapter captures and motion recordings.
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
  design/TOKENS.md, ROUTES.md, component-states/, visual-diffs/
  audit/REPO_AUDIT.md, KEEP_REMOVE_REFACTOR.md, UPGRADE_PLAN.md, baseline-screenshots/
  discovery/CLIENT_QUESTIONNAIRE.md, SAMPLE_DOCUMENT_REQUEST.md
  security/PERMISSION_MATRIX.md, THREAT_MODEL.md
  architecture/MODULES.md, DATA_MODEL.md, WORKFLOWS.md, INTEGRATIONS.md
  ops/RUNBOOK.md, BACKUP_RESTORE.md, RELEASE_PROCESS.md
  template/NEW_CLIENT_GUIDE.md, LICENSE_BOUNDARIES.md
  user-guides/<role>.md
```

---

## 28. Start and resume commands

- **Start** or **Continue** — verify the ledger against the working tree and run only the earliest unfinished phase. With no evidence begin at 0.1. Never reset a working environment because a ledger is missing.
- **Implement Phase 2** — verify Gate 1, then complete 2.1–2.5 and report Gate 2. Apply the same rule for any named phase. If prerequisites are missing, identify the precise gap and complete independent in-scope work. Do not claim the requested gate passed.
- **Implement step 1.3 only** — complete that row and its relevant tests, then stop. **Verify Phase 3** — inspect and test without feature changes.
- **Continue through Phase 4** — advance only through passing gates up to the named phase. This does not authorize external actions, paid services or production changes.

At every stop report the requested scope, completed IDs, files changed, commands and exit codes, evidence paths, failed or unverified cases, outstanding decisions and the next exact step. Record a reproducible demo with account role, prerequisites, actions, expected results and reset instructions for disposable environments only.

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

---

## 29. Complete Admin Panel, CMS & Business ERP Implementation Directive (v5)

### 29.1 Mandatory 10-Group Sidebar Menu Hierarchy
1. **01 — Dashboard**: Business Overview
2. **02 — Manage Website**: Home Page, About Page, Products Page, Dedicated Product Pages, Dealership Page, Contact Page, FAQ Page, Legal & Additional Pages, Navigation Management, Footer Management, Media Library, Global Website Settings
3. **03 — Order Management**: All Orders, Customer Orders, Dealer Orders, Distributor Orders, Dealership Applications, Customers, Invoices, Payments, Returns & Refunds
4. **04 — Inventory Management**: Inventory Overview, Product List, Add Product, Product Categories, Product Variants & Packaging, Stock In, Stock Out, Stock Transfers, Stock Adjustments, Batch & Expiry Tracking, Stock Movement History, Low Stock Alerts
5. **05 — Warehouse Management**: Warehouse Overview, Warehouses, Raw Materials, Raw Material Categories, Suppliers, Purchase Orders, Goods Received, Dealers, Distributors, Warehouse Transfers, Damaged & Expired Stock
6. **06 — Production Management**: Production Overview, Product Recipes / Bill of Materials, Production Planning, Production Orders, Production Batches, Material Consumption, Quality Control, Wastage & Rejection
7. **07 — Delivery Management**: Pending Dispatch, Shipments, Delivery Tracking, Delivery Personnel, Delivery Zones, Completed Deliveries, Failed Deliveries
8. **08 — Finance & Expenses**: Financial Overview, Sales Revenue, Payment Transactions, Accounts Receivable, Accounts Payable, Operational Expenses, Expense Categories, Production Costs
9. **09 — Reports & Analytics**: Business Summary, Sales Report, Order Report, Stock Report, Stock Movement Report, Delivery Report, Dealer Report, Distributor Report, Supplier Report, Raw Materials Report, Procurement Report, Production Report, Expiry & Wastage Report, Costs Report, Profitability Report
10. **10 — Administration**: Users, Roles & Permissions, Business Settings, Notification Settings, Activity & Audit Logs

### 29.2 Page-Specific CMS & Media Rules
- Every public-facing website page has a dedicated admin management screen under `02 — Manage Website` with section ordering matching the exact frontend top-to-bottom visual hierarchy.
- Every image and video upload input across the application displays an instant local preview before form submission, supports replace/remove/cancel without destroying the existing asset before save, and manages alt text.
- Centralized Media Library tracks usage references and prevents deletion of media used by published pages or business records.

### 29.3 Integrated ERP & B2C/B2B Commerce Lifecycle Rules
- **B2C Individual Customer Commerce**: Shoppable public product catalog (`/`, `/products`) and product detail pages (`/products/{slug}`) with live ERP retail pricing, stock availability badges (`PricingResolutionService`), bottle volume & packaging selectors (`Single Bottle`, `Carton`, `Case`), `Add to Cart` and `Buy Now` actions, navbar cart icon with live item-count badge + slide-over quick-cart drawer, full cart & guest/registered checkout (`/order`), duplicate-submission idempotency, order confirmation & tracking (`/track-order/{token}`), and customer account dashboard (`/register`, `/account`) with profile/address management, order history, one-click reorder, cancellation (releasing reserved stock), and return requests.
- **B2B Dealer & Distributor Wholesale Commerce**: Public dealership application page (`/dealership`, `/start`), admin review & approval (`03 — Order Management → Dealership Applications`) generating a one-time secure activation link (`/dealer/activate/{token}` — never sending plaintext passwords), and a dedicated authenticated Wholesale Dealer Portal (`/dealer/dashboard`, `/portal`) with server-resolved wholesale/distributor pricing, carton/case conversions, MOQ enforcement (`24` bottles for dealers, `120` for distributors), atomic credit-limit locking (`SELECT ... FOR UPDATE`), multi-product bulk ordering, delivery tracking, invoices, and reordering.
- **Inventory & Warehouse**: Auditable stock movement ledger (`StockLedger`), FEFO batch allocation, quarantine-to-release quality gate, multi-step warehouse transfers (`Requested → Approved → Dispatched → In Transit → Received → Completed`), and atomic stock reservation shared across B2C and B2B channels.
- **Manufacturing & QC**: Versioned confidential BOMs, production planning with material shortage checks, batch execution with raw material consumption and genealogy, quality inspection disposition, and wastage/yield costing.
- **Delivery & Finance**: Zone-based dispatch, delivery personnel/vehicle assignment, proof of delivery, failed delivery return-to-warehouse, sales/supplier invoices, partial payments, operational expenses, and 22 reconcilable reports with CSV/Excel/PDF export.

### 29.4 Verified Architecture, Capabilities, Limitations & Maintenance Requirements
- **Verified Architecture:** Modular Laravel 12 monolith with domain services (`StockLedger`, `StockTransferService`, `PurchaseOrderService`, `RecipeService`, `WorkOrderService`, `InspectionService`, `LotReleaseService`, `SalesOrderService`, `PricingResolutionService`, `RecallService`, `JournalService`, `FinancialReconciliationService`), `SpreadsheetExporter` (genuine OpenXML `.xlsx`, `.csv`, and DomPDF `.pdf`), `WebsiteCmsController` (page-specific editors with `CmsPageRevision` snapshots and `MediaAsset` usage tracking), `PublicOrderingController`, `CustomerAccountController`, and `DealerPortalController`.
- **Organic Quencher Studio Editorial Design System (v9 — Sitewide Studio Cyclorama, 3D Trio Hero & Lime-Pill Commerce):**
  - **Homepage 3D Trio Hero Stage (`.journey--quencher-hero`):** Three upright beverage bottles (`Drinking water`, `Electrolyte drink`, `Fruit juice`, `--angle: 0deg`) standing side-by-side over elliptical studio floor contact shadows (`.quencher-floor-shadow`) in front of oversized two-line white upright condensed Roman serif background typography (`TASTE PURE / FEEL FRESH`, `.quencher-bg-type`) and a full-width Three.js WebGL2 stage (`resources/js/liquid/stage.js`) that renders a 3D `LatheGeometry` bottle, refractive 3D liquid ribbon, and orbiting 3D droplets directly on each bottle.
  - **Centered-Wordmark Editorial Masthead (`.mast--quencher`):** 3-zone header with upright Roman serif navigation links on the left (`Home`, `Products`, `About`, `Store`), stacked centered wordmark (`VITA / VITA-ORIGIN`, `.wordmark--stacked`), and right-aligned `Contact`, `Login`/`Account`/`Dealer Portal`, and the signature black-bordered lime-green pill button `CART 0` (`.quencher-cart-pill` + `.quencher-cart-badge`) opening the studio quick-cart drawer (`.quencher-cart-drawer`).
  - **Sitewide Studio Cyclorama & Upright Roman Serif Unification:** Every public section, catalog gallery (`/products`), product detail page (`/products/{slug}`), storytelling page (`/about`, `/faq`, `/contact`), B2C cart/checkout (`/order`, `/track-order`), customer account/profile (`/register`, `/account`), authentication screen (`/login` via `resources/css/access.css`), wholesale dealership application (`/dealership`), wholesale dealer portal (`/dealer/dashboard`), and editorial footer (`.shore`) shares the cool Studio Alabaster cyclorama background (`#eaedf1` → `#f8fafb`), upright Roman serif headings (`Georgia, 'Times New Roman', serif`), giant white background display words (`.editorial-bg-word`), upright `0deg` bottles, and signature black-bordered lime-green (`#b5ff59` → `#d4ff8c`) primary pill buttons.
- **Verified Capabilities:** 10-group sidebar hierarchy (`01 — Dashboard` through `10 — Administration`), 16 operational ERP roles (`OperationsRolesSeeder`), Bangladesh operational defaults (`BDT`, `Asia/Dhaka`), instant image/video upload previews (`<x-admin.media-upload>` + global `FileReader` preview listener), 22 analytical reports, complete B2C & B2B commerce journeys, and 103 automated Pest tests (`934` assertions) with `Model::preventLazyLoading` enabled.
- **Known Limitations (Client Onboarding Inputs Required):** Per §§0.5 and 3, statutory VAT/tax rates, certified laboratory QC specification limits, proprietary beverage formulations/dosing, approved commercial price lists, live payment gateway credentials, and production SMTP/SMS drivers are configurable inputs (`client-data-required`) that must be entered by authorized client personnel during onboarding before live statutory or commercial use.
- **Ongoing Maintenance:** Run migrations forward-only (`php artisan migrate --force`), sync route permissions after adding routes (`PermissionSyncService`), keep `Model::preventLazyLoading` active in non-production environments, and maintain strict infrastructure isolation from LamLab (`DEPLOYMENT_RUNBOOK.md`).

**End of Vita-Origin v5 instructions.**
