# VITA-ORIGIN — INVENTORY & WAREHOUSE RECONCILIATION AUDIT

**Audit Date:** 2026-12-29  
**Automated Verification:** `ProcurementStockLedgerTest.php`, `CompleteErpAcceptanceTest.php`, `FinalPreLaunchQaAuditTest.php`

---

## 1. Fundamental Inventory Equation Verification (§09 & §10)

Every inventory movement in Vita-Origin is posted through `App\Domain\Inventory\StockLedger::post()` inside a database transaction with `SELECT ... FOR UPDATE` row locking (`lockBalance`) and `bcmath` 6-decimal precision:

```text
Closing Physical Stock (StockBalance.on_hand) =
    Opening Stock (movement_type = 'opening')
  + Goods Receipts (movement_type = 'receipt', GoodsReceipt)
  + Production Output (movement_type = 'receipt', WorkOrder)
  + Incoming Transfers (movement_type = 'transfer_in', StockTransfer)
  + Restocked Customer Returns & Failed-Delivery Returns (movement_type = 'receipt', SalesReturn / Shipment)
  + Positive Adjustments (movement_type = 'adjustment', StockAdjustment > 0)
  − Production Consumption (movement_type = 'issue', WorkOrder)
  − Dispatched Sales Shipments (movement_type = 'issue', Shipment)
  − Outgoing Transfers (movement_type = 'transfer_out', StockTransfer)
  − Negative Adjustments / Write-offs (movement_type = 'adjustment' / 'issue' < 0)
```

### 1.1 Partitioned Stock Statuses & Availability Rules

| Status Bucket | Physical `on_hand` | Sellable / Allocatable? | Included in Inventory Valuation? | Verified Behavior |
|---|---|---|---|---|
| `released` | Yes | **Yes** (`available = on_hand − reserved`, non-expired lots only) | **Yes** | Allocated by FEFO (`expires_on ASC`) in `SalesOrderService::confirmAndReserve()`. |
| `quarantine` | Yes | **No** (Blocked until `InspectionService` / `LotReleaseService::release()`) | **Yes** | Default status for all PO receipts (`PurchaseOrderService::receive`) and batch outputs (`WorkOrderService::recordOutput`). |
| `in_transit` | Yes | **No** | **Yes** | Held during multi-step warehouse transfer between `dispatchTransfer()` and `receiveTransfer()`. |
| `damaged` | Yes | **No** | **No** (Written off) | Created when damaged customer returns (`condition = damaged`) are processed. |
| `expired` | Yes | **No** | **No** (Written off) | Created when expired returns are processed or lots pass `expires_on`. |
| `blocked` | Yes | **No** | **No** | Created when QA fails an inspection (`InspectionService::recordResults` with `disposition = failed`). |

---

## 2. Multi-Warehouse & Transfer Reconciliation (§10)

| Step | Action | Source Warehouse (`FG`) | Transit Bucket (`IN_TRANSIT`) | Destination Warehouse (`DIST-DHK`) | Company-Wide Total Stock | Revenue / Profit Impact |
|---|---|---:|---:|---:|---:|---:|
| **0** | Initial Released Stock | `100.00` | `0.00` | `0.00` | `100.00` | `BDT 0.00` |
| **1** | `requestTransfer(25)` | `100.00` | `0.00` | `0.00` | `100.00` | `BDT 0.00` |
| **2** | `approveTransfer()` | `100.00` | `0.00` | `0.00` | `100.00` | `BDT 0.00` |
| **3** | `dispatchTransfer()` | `75.00` | `25.00` | `0.00` | `100.00` | `BDT 0.00` |
| **4** | `receiveTransfer()` | `75.00` | `0.00` | `25.00` | `100.00` | `BDT 0.00` |

- **Ledger vs. Balance Projection Variance:** `0.000000` (`is_reconciled = true`).
- **Active Reservation vs. Balance Reserved Variance:** `0.000000` (`is_reconciled = true`).
