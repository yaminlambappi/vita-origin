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
