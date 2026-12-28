# Decision Log — Vita-Origin

ADR-style. Status values: `assumed` \| `proposed` \| `confirmed` \| `superseded`.

---

## D-001 — Default org topology

- **Status:** assumed  
- **Date:** 2026-12-20  
- **Decision:** Single legal entity, one factory site, one or more warehouses, multiple production lines.  
- **Rationale:** AGENTS.md §3 defaults; configurable without rewrite.  
- **Consequences:** Master data model uses Organization → Site → Warehouse; no multi-company consolidation in v1.

## D-002 — Keep Laravel Blade stack

- **Status:** assumed  
- **Date:** 2026-12-20  
- **Decision:** Do not rewrite to another framework; keep Laravel 12 + Blade + Vite + Metronic admin.  
- **Rationale:** AGENTS §2.4; existing Domain work already on this stack.

## D-003 — Interim public catalog via services/offers

- **Status:** assumed  
- **Date:** 2026-12-20  
- **Decision:** During Phase 0, keep `services`/`studio_offers` tables as the public product catalog presentation; remove LamLab portfolio/AI/Gumroad surfaces first.  
- **Rationale:** Avoid breaking storefront while cleaning; dedicated product CMS can replace later.  
- **Consequences:** KEEP_REMOVE marks catalog as REFACTOR not immediate DROP.

## D-004 — Outbound integrations disabled by default

- **Status:** assumed  
- **Date:** 2026-12-20  
- **Decision:** Mail=`log`; AI/chatbot/Gumroad/checkout/SMS/Firebase credentials empty or false.  
- **Rationale:** Isolation from LamLab accounts; no accidental spend or data leak.

## D-005 — Native ledger off; journal export path

- **Status:** assumed  
- **Date:** 2026-12-20  
- **Decision:** `VITA_NATIVE_LEDGER=false`; ship balanced journal foundation for export; accountant confirms before enabling native GL.  
- **Rationale:** Avoid statutory liability from guessed chart of accounts.

## D-006 — No multi-tenancy

- **Status:** assumed  
- **Date:** 2026-12-20  
- **Decision:** Single-tenant deployment per client install; reuse via template/copy, not shared DB tenancy.  
- **Rationale:** AGENTS §2.4.

## D-007 — DEMO data labeling

- **Status:** assumed  
- **Date:** 2026-12-20  
- **Decision:** All synthetic recipes, QC examples, prices in seeds are labeled DEMO / not real; client-data-required in register.  
- **Rationale:** Food-safety and honesty rules (AGENTS §0.5, §9).

## D-011 — §2.6 public catalogue URL and illustrations

- **Status:** assumed  
- **Date:** 2026-12-20  
- **Decision:** Canonical public catalogue is `/products` with beverage isometric SVG symbols; `/services` 301s. Underlying `services` DB tables remain until a dedicated product module migration. DEMO copy is neutral beverage language with no health/cert claims.  
- **Rationale:** AGENTS §2.6 mandatory language + 3D visual transformation without a risky big-bang schema rename mid-Phase 0/1.  
- **Consequences:** Admin may still say “services” in code paths; public surfaces must not.

## D-009 — Inventory valuation default

- **Status:** assumed  
- **Date:** 2026-12-20  
- **Decision:** Default inventory valuation method is weighted average for costing displays; physical picking remains FEFO.  
- **Rationale:** Common beverage default; accountant may switch to FIFO without changing stock ledger semantics.  
- **Consequences:** Costing reports must label method; client-data-required for confirmation.

## D-010 — Phase 1 ops roles

- **Status:** assumed  
- **Date:** 2026-12-20  
- **Decision:** Seed roles `procurement`, `warehouse`, `qa_analyst`, `qa_approver`, `sales`, `finance`, `auditor` via `OperationsRolesSeeder`.  
- **Rationale:** AGENTS §18 proposed roles; needed before SoD enforcement.  
- **Consequences:** Permission matrix in `docs/security/PERMISSION_MATRIX.md` must stay in sync with seeder.

## D-008 — Git baseline on re-init

- **Status:** assumed  
- **Date:** 2026-12-20  
- **Decision:** Because the working copy had no `.git`, initialize a new repo, tag `baseline-lamlab-copy` as the recoverable freeze of this copy, then work on `vita-origin/main-work`.  
- **Rationale:** AGENTS §2.1 requires branch + tag; original LamLab remotes must never be used.  
- **Consequences:** No LamLab commit history in this tree; baseline tag is the rollback point.

## D-011: Procedural bottle geometry via LatheGeometry
**Date:** 2026-12-24  
**Context:** AGENTS v4 §20.3.2 requires optimized 3D models. Need to decide between external .glb files vs. procedural geometry for beverage bottles.

**Decision:** Use procedural `LatheGeometry` generated from 2D bottle silhouettes.

**Rationale:**
- 240×384px cutout image → ~100 Vector2 profile points → LatheGeometry with 48-96 radial segments
- Memory footprint: <10 KB geometry per model vs. 50-500 KB for typical external .glb files
- Silhouette images serve dual purpose: 3D profile source + no-GPU fallback poster
- Acceptable for rotationally symmetric beverage bottles (water, sports drinks)
- Flexible: different silhouettes for water/electrolyte/juice without managing external model files

**Alternatives considered:**
- External GLB/glTF models: Higher fidelity, better for complex packaging, but larger file sizes and additional asset pipeline
- Primitive shapes (cylinders): Too generic, lacks brand identity

**Limitations:**
- Only works for rotationally symmetric shapes
- Juice cartons, asymmetric bottles or complex multi-material packaging would need external models

**Review:** Assumed (default implementation). External models remain an option for future product designs.

---

## D-012: Static conceptual renders for Quality and Distribution chapters
**Date:** 2026-12-24  
**Context:** AGENTS v4 §20.3.1 specifies 7-chapter homepage sequence. Quality chapter should show filling/quality scene; Distribution should show bottles→cases→pallet grouping.

**Decision:** Use static conceptual WebP images (`/liquid/filling.webp`, `/liquid/delivery.webp`) for these chapters instead of real-time 3D scenes.

**Rationale:**
- **Prevents fabricated claims:** AGENTS §2.2 prohibits claiming real facilities, certifications, or production parameters we haven't verified
- **Maintains narrative:** Conceptual artwork allows isolated evaluation without real facility photography
- **Resource prioritization:** 5/7 chapters use real-time 3D (71% coverage); remaining effort better spent on operational modules
- **Approval dependency:** Real facility tours or accurate 3D equivalents require client coordination and approval

**Alternatives considered:**
- Generic 3D lab/factory: Risks implying real facility; violates §2.2 "never imply real facilities"
- Skip chapters entirely: Breaks narrative flow
- Wait for client photography: Blocks Phase 0 delivery

**Trade-offs:**
- Minor scene continuity break (3D → static → 3D)
- Acceptable given prohibition on fabricated operational claims

**Review:** Assumed (safe default). Can be upgraded to 3D with approved facility artwork or client-reviewed conceptual 3D models.

---

## D-013: Provisional color palette and product renders
**Date:** 2026-12-24  
**Context:** AGENTS §0 ownership mode permits provisional creative choices for demos. §2.2 requires client approval before public publication.

**Decision:** Use provisional assets for isolated evaluation:
- **Color palette:** Aqua (0x9de1ff), ocean blue, citrus (0xff9319) accents
- **Product renders:** Conceptual bottle silhouettes at `/liquid/{water,electrolyte,juice,sport,citrus}.webp`
- **Liquid materials:** Shader parameters (tint, refraction IOR, roughness) are creative defaults

**Rationale:**
- AGENTS §0: "do not wait for client answers on design choices; decide using defaults, record decision, proceed"
- Enables functional 3D demonstration without blocking on artwork
- Assets clearly labeled as provisional in documentation
- Real product photography/approved artwork required before Gate 5 public publication

**Alternatives considered:**
- Wait for client artwork: Blocks all visual development and testing
- Generic placeholders (gray boxes): Poor demo experience, doesn't showcase liquid design capability

**Client approval required before:**
- Public website publication (Gate 5)
- Marketing materials
- Any external-facing deployment

**Review:** Assumed (provisional). Publication blocked until artwork approved per §2.2.

---

## D-014: Bangladesh operational defaults and unified ERP + Page-Specific CMS architecture
**Date:** 2026-12-25  
**State:** assumed  
**Context:** Transformation of the Vita-Origin admin panel into a complete 10-module beverage manufacturing and distribution ERP and page-specific CMS while preserving the public 3D liquid storefront.

**Decision:**
- **Currency & Timezone Defaults:** Use `BDT` (`৳`) as the default base currency and `Asia/Dhaka` as the default business timezone, configurable via `BusinessConfiguration` (`10 — Administration → Business Settings`).
- **3-Channel Pricing & Ordering:** Every sellable beverage item supports `retail_price` (direct customers), `wholesale_price` (approved dealers), and `distributor_price` (approved distributors), with carton/case UOM conversions.
- **Page-Specific CMS with Revision Snapshots:** Each public page (`Home Page`, `About Page`, `Products Page`, `Dealership Page`, `Contact Page`, `Navigation`, `Footer`) has a dedicated submenu editor ordered top-to-bottom to match the storefront layout and saves a `CmsPageRevision` snapshot before every update.
- **Strict Lot, Expiry & QA Controls:** Finished batches enter `quarantine` upon production output and require `InspectionService` / `LotReleaseService` QA release before allocation. `SalesOrderService::confirmAndReserve` and `dispatch` strictly reject expired or non-released lots.



## D-015 — Home hero bottle artwork (assumed, 2026-12-27)

The three home hero slots belong to the beverage families. Editors can change campaign artwork without changing inventory or catalogue images. Use transparent PNG or WebP cutouts because the liquid renderer reads the alpha channel for the 3D silhouette. Keep previous uploads protected for revision recovery. Client approval of actual artwork remains outstanding.

## D-016 — Shared beverage family images (assumed, 2026-12-27)

The requested sitewide propagation supersedes the hero-only display rule in D-015. A published Section 01 image supplies every generic presentation of that family. A specific product gallery still belongs to that product. Reuse existing signed images within a request and leave original files available as fallbacks.
