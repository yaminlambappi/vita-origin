# BUSINESS WORKFLOW TEST REPORT — Vita-Origin ERP

**Date:** 2026-12-25  
**Test Database:** Isolated MySQL testing schema (`RefreshDatabase` transaction isolation)  
**Suite Command:** `./vendor/bin/pest`  
**Overall Result:** **100 passed (838 assertions), 0 failures**

---

## 1. Realistic End-to-End Business Simulation (Scenarios A–I)

All 9 interconnected operational scenarios from Phase 5 were executed against the relational schema and domain services in `tests/Feature/Admin/CompleteErpAcceptanceTest.php` and `tests/Feature/Operations/*.php`.

- **Scenario A — Procurement (`VERIFIED`):** Created supplier (`SUP-DEMO-01`), drafted PO (`200 EA` of `PKG-BOTTLE-500` @ BDT `4.50`), enforced segregation of duties (`requester !== approver`), approved PO, posted partial goods receipt (`120 EA` into `LOT-BTL-SIM-1` in `RAW` warehouse), verified `partially_received` PO status and `quarantine` stock status, executed `LotReleaseService::release()` to transition `120 EA` to `released`, recorded Supplier Invoice (`BDT 540.00`), and posted partial supplier payment (`BDT 300.00`), leaving `BDT 240.00` payable balance.
- **Scenario B — Manufacturing & Quality Control (`VERIFIED`):** Created versioned Recipe/BOM (`RCP-SIM-WATER`: `50 EA` `PKG-BOTTLE-500` → `50 EA` `FG-WATER-500`), approved version, scheduled two Work Orders:
  1. *Failed QC Batch (`BATCH-SIM-FAIL`):* Issued `20 EA` raw bottles, recorded `18 EA` good output + `2 EA` reject/wastage into `quarantine`, recorded failed cap-seal inspection, and verified lot status transitioned to `blocked`.
  2. *Passed QC Batch (`BATCH-SIM-PASS`):* Issued `50 EA` raw bottles, recorded `50 EA` good output into `quarantine`, verified `LotGenealogy` link (`LOT-BTL-SIM-1` → `BATCH-SIM-PASS`) and positive `total_production_cost`, recorded passed pH inspection (`7.2`), and verified lot transitioned to `released` with `50.0` available units.
- **Scenario C — Public Customer Ordering (`VERIFIED`):** Added `4 EA` of `FG-WATER-500` to cart (`POST /order/cart/add`), completed checkout (`POST /order/checkout`) with Dhaka address and COD payment, verified `SalesOrder` created at retail price (`BDT 80.00`), and verified public tracking page (`GET /track-order/{token}`).
- **Scenario D — Dealership Application & Wholesale Ordering (`VERIFIED`):** Submitted public dealership application (`POST /dealership/apply`), approved application in admin (`POST /admin/erp/dealership-applications/{id}/review`) with `BDT 300,000` credit limit, verified automatic creation of approved `Partner` (`partner_type = dealer`), and placed a `24 EA` wholesale order billed at `wholesale_price` (`BDT 384.00`).
- **Scenario E — Distributor Bulk Ordering (`VERIFIED`):** Submitted bulk order (`120 EA` of `FG-WATER-500`) for approved distributor (`CUS-DEMO-01`), verified pricing resolved to `distributor_price` (`BDT 1,680.00`).
- **Scenario F — Multi-Step Warehouse Transfers (`VERIFIED`):** Created transfer request (`25 EA` from `FG` to `DIST-DHK`), approved transfer, dispatched transfer (`FG` `released` decreased by `25`, `in_transit` increased by `25`), and received transfer at destination (`in_transit` cleared to `0`, `DIST-DHK` `released` increased by `25`).
- **Scenario G — Customer Returns, Partial Payments & Refunds (`VERIFIED`):** Dispatched `20 EA` order (`BDT 500.00`), generated invoice, recorded partial `bkash` payment of `BDT 200.00` (`balance_due = 300.00`), and processed a `4 EA` damaged return (`SalesOrderService::processReturn`), verifying `4 EA` entered `damaged` stock status and invoice `balance_due` decreased to `BDT 200.00`.
- **Scenario H — Batch Expiry, FEFO Allocation & Recall Traceability (`VERIFIED`):** Verified expired lot (`LOT-EXPIRED-001`) is excluded from FEFO allocation (`confirmAndReserve` & `dispatch`), and verified forward lot genealogy trace in `RecallAndJournalTest`.
- **Scenario I — Concurrent Operations & Idempotency (`VERIFIED`):** Verified competing reservations (`35 EA` + `35 EA` against `50 EA` available stock) allow only one to succeed, and verified idempotent replay of `dispatch()` and `receive()`.
