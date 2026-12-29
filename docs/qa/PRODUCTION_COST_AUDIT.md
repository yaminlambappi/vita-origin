# VITA-ORIGIN — PRODUCTION & MANUFACTURING COST AUDIT

**Audit Date:** 2026-12-29  
**Automated Verification:** `ManufacturingQualityTest.php`, `CompleteErpAcceptanceTest.php`, `FinalPreLaunchQaAuditTest.php`

---

## 1. Beverage Manufacturing Costing Formula (§11)

In `App\Domain\Manufacturing\WorkOrderService::recalculateCost()`, every production batch computes:

```text
Direct Material Cost (material_cost)   = Σ (Issued Ingredient/Consumable Qty × Item Cost Price)
Direct Packaging Cost (packaging_cost) = Σ (Issued Bottle/Cap/Label/Carton Qty × Item Cost Price)
Manufacturing Overhead (overhead_cost) = Direct WorkOrder Overhead + Σ Linked OperationalExpenses (work_order_id)
Total Production Cost                  = material_cost + packaging_cost + overhead_cost
Unit Production Cost                   = Total Production Cost / Accepted Good Output (completed_qty)
```

### 1.1 Controlled 1,000-Bottle 500 ml Drinking Water Production Audit

| Component / Cost Element | Planned Qty | Actual Issued / Incurred | Unit Cost (BDT) | Total Cost (BDT) | Accounting Treatment |
|---|---:|---:|---:|---:|---|
| **Treated Source Water (`L`)** | `500.00 L` | `500.00 L` | `BDT 8.00 / L` | `BDT 4,000.00` | Capitalized into `WorkOrder.material_cost` |
| **500 ml Bottle + Cap + Label Set (`EA`)** | `1,000 EA` | `1,000 EA` | `BDT 16.00 / EA` | `BDT 16,000.00` | Capitalized into `WorkOrder.packaging_cost` |
| **Direct Batch Labour & Utilities** | — | `1 Batch` | `BDT 5,000.00` | `BDT 5,000.00` | Capitalized into `WorkOrder.overhead_cost` (excluded from Period Operating Expenses) |
| **Total Batch Production Cost** | `1,000 EA` | `1,000 EA Good` | **`BDT 25.0000 / bottle`** | **`BDT 25,000.00`** | Capitalized into Finished Goods Inventory (`Quarantine → Released`) |

---

## 2. Normal/Abnormal Wastage, Quarantine & Traceability Verification

1. **Quarantine Gate:** `WorkOrderService::recordOutput()` always posts `good_qty` into `StockStatus::QUARANTINE`. Uninspected or failed batches (`InspectionService` disposition `failed` → `StockStatus::BLOCKED`) cannot be reserved or dispatched by `SalesOrderService`.
2. **Scrap & Rejection Handling:** Rejected units (`reject_qty`) are recorded in `WorkOrderOutput.reject_qty` and `WorkOrder.scrap_qty`. Only accepted `good_qty` enters physical inventory, absorbing the batch cost across saleable units (and surfacing wastage cost on `06 — Production Management → Wastage & Rejection` and Report 18).
3. **Double-Deduction Prevention:** Production expenses linked via `work_order_id` are capitalized into batch inventory cost and excluded from `Period Operating Expenses` (`whereNull('work_order_id')`), ensuring production costs are expensed only once—via `COGS` when the bottles are sold.
4. **Forward & Backward Lot Genealogy:** `LotGenealogy` links every input raw material and packaging `Lot` (`parent_lot_id`) to the finished beverage `Lot` (`child_lot_id`), and `RecallService::trace()` traces any supplier lot forward to affected finished batches, shipments, and customer orders.
