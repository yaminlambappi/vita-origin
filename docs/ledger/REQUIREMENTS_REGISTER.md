# Requirements Register — Vita-Origin

**Owner:** LamLab  
**Default state:** `assumed` until client sign-off → `confirmed`  
**States:** `assumed` \| `proposed` \| `confirmed` \| `client-data-required` \| `blocked`

| ID | Requirement | Module | State | Owner | Acceptance criterion | Evidence | Date |
| --- | --- | --- | --- | --- | --- | --- | --- |
| REQ-000 | Single legal entity, one factory, ≥1 warehouse, multiple lines | Org | assumed | LamLab | Sites/warehouses configurable | DECISIONS D-001 | 2026-12-20 |
| REQ-001 | Channels: direct + retail + distributor; B2B portal on; B2C checkout off | Sales | assumed | LamLab | Feature flags in `config/vita.php` | `.env.example` | 2026-12-20 |
| REQ-002 | Base currency + multi-currency support | Finance | assumed | LamLab | Currency on money docs | `VITA_CURRENCY` | 2026-12-20 |
| REQ-003 | Native inventory/production/quality/sales | Ops | assumed | LamLab | Domain services + migrations | `app/Domain/*` | 2026-12-20 |
| REQ-004 | Accounting: journal export; native ledger switchable off by default | Finance | assumed | LamLab | `VITA_NATIVE_LEDGER=false` | config/vita.php | 2026-12-20 |
| REQ-005 | Payroll off; AI off | Platform | assumed | LamLab | No payroll module; assistant/chatbot false | config/vita.php | 2026-12-20 |
| REQ-006 | FEFO default; receipt into quarantine; no auto QA release | Inventory/QA | assumed | LamLab | Domain rules + tests | Operations Pest | 2026-12-20 |
| REQ-007 | Tax rates | Finance | client-data-required | Client accountant | Configured before invoicing go-live | — | 2026-12-20 |
| REQ-008 | QC spec limits / lab methods | Quality | client-data-required | Client QA | Specs entered before release workflow production use | — | 2026-12-20 |
| REQ-009 | Recipes / BOM ratios / process params | Manufacturing | client-data-required | Client | Only DEMO formulas in seed; real via onboarding | DEMO seeders | 2026-12-20 |
| REQ-010 | Shelf life / storage conditions | Master data | client-data-required | Client | Per-item config; no invented values as facts | — | 2026-12-20 |
| REQ-011 | Prices / price lists | Sales | client-data-required | Client | Configurable price lists | — | 2026-12-20 |
| REQ-012 | Certifications / health claims | Public/QA | client-data-required | Client legal/QA | No invented claims on storefront | Content policy | 2026-12-20 |
| REQ-013 | Payment gateway | Sales/Portal | blocked | Client | Sandbox only until approved | Flag off | 2026-12-20 |
| REQ-014 | Phase 0: no LamLab branding at runtime | Platform | assumed | LamLab | Search + crawl evidence | Phase 0 ledger | 2026-12-20 |
| REQ-015 | Core vs client boundary for reuse | Template | assumed | LamLab | `client/vita-origin` + guide | §2.4 | 2026-12-20 |
| REQ-016 | Approval engine + audit trail | Platform | assumed | LamLab | Phase 1 delivery | — | 2026-12-20 |
| REQ-017 | Immutable stock ledger + concurrent reservation safety | Inventory | assumed | LamLab | Tests for double allocation | ProcurementStockLedgerTest | 2026-12-20 |
| REQ-018 | §2.6 beverage vocabulary on all public surfaces | Storefront | assumed | LamLab | No agency terms / admin placeholders on rendered pages | LanguageAuditTest | 2026-12-20 |
| REQ-019 | DEMO public product summaries (neutral, no claims) | Storefront | client-data-required | Client | Replace DEMO catalogue copy at onboarding | vita-origin-catalog.php | 2026-12-20 |
| REQ-020 | Change individual home hero bottles from Section 01 | 5.1/5.2 CMS | assumed | LamLab | Preview, publish, retain and reset each image independently | HomeHeroImagesTest, implementation ledger | 2026-12-27 |
| REQ-021 | Use published bottle artwork throughout the website | 5.2 Storefront | assumed | LamLab | No stale family image in published views or cart responses, preserve individual product covers | HomeHeroImagesTest, implementation ledger | 2026-12-27 |

_Supersedes flat `docs/REQUIREMENTS_REGISTER.md` (redirect stub retained)._
