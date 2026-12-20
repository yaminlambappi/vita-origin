# Phase 1 — Requirements

**Phase:** 1 — Identity, permissions, sites, master data, audit, approvals, procurement, stock ledger  
**Gate (AGENTS.md §23):** Partial receipt, quarantine, approval, transfer and concurrent-reservation tests pass.  
**Depends on:** Phase 0 gate (isolation + no LamLab runtime branding).

## Scope (assumed)

| ID | Requirement | Acceptance |
| --- | --- | --- |
| P1-R01 | Role matrix for ops roles (procurement, warehouse, QA analyst/approver, sales, finance, auditor) | Seeded roles + `docs/security/PERMISSION_MATRIX.md` generated from code/tests |
| P1-R02 | Organization / site / warehouse / bin master data admin | CRUD with soft-deactivate; no hard delete of referenced rows |
| P1-R03 | Items, UOMs, conversions, partners (supplier/customer) | Validated; lot/expiry flags configurable; DEMO seed labeled |
| P1-R04 | Approval engine for PO (and adjustable documents) | Creator ≠ approver when configured; history recorded |
| P1-R05 | Audit events on controlled writes | Append-only; filterable admin view |
| P1-R06 | Purchase orders: draft → submit → approve → receive (partial) | Into quarantine by default |
| P1-R07 | Immutable stock movement ledger + balance projections | Concurrent reservation cannot oversell |
| P1-R08 | Lot release/block only via QA-authorized transitions | Production completion ≠ release |
| P1-R09 | Stock transfer (two-step) and approved adjustment | Reason codes; approval where configured |
| P1-R10 | Document numbering sequences | Transactional; configurable prefix |

## Already present (harden / UI-complete)

Domain services and Pest coverage exist for procurement + stock ledger. Phase 1 focuses on permissions matrix, richer admin UI, approval/audit cross-cuts, and closing gaps vs gate.

## Client-data-required

Tax codes, real suppliers, reorder points, shelf-life values — configuration screens only; DEMO fixtures labeled.
