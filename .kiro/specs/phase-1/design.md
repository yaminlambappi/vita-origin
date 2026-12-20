# Phase 1 — Design

## Architecture

Continue modular monolith under `app/Domain/{Procurement,Inventory,Shared}` with thin `Operations` controllers. Introduce/extend:

- Approval service (document type, thresholds, SoD)
- Audit writer used by domain services (or wrap Spatie activitylog with required fields)
- Permission matrix generator command

## UI

Extend Metronic admin: items, partners, POs, receiving console, stock balances, lots — reuse datatables/forms patterns. No marketing layouts for dense grids.

## Data

Keep decimal quantities; optimistic/row locks on reservation and posting; idempotency keys on receive/post.

## Decisions to record when implementing

- Valuation method default (weighted average vs FIFO) — assumed weighted average until accountant confirms
- Approval thresholds — assumed: any PO requires approval by non-creator admin/procurement role
