# VITA-ORIGIN — INDEPENDENT FINANCIAL RECONCILIATION & BENCHMARK AUDIT

**Audit Date:** 2026-12-29  
**Currency:** `BDT` (`৳`, decimal-safe `bcmath` arithmetic)  
**Automated Verification:** `tests/Feature/Qa/FinalPreLaunchQaAuditTest.php`

---

## 1. Controlled Mathematical Benchmark (§16) — Expected vs. Actual Reconciliation

The §16 Controlled Mathematical Benchmark was executed in an isolated environment with zero taxes, discounts, delivery charges, or unrelated transactions:

### 1.1 Benchmark Transaction Ledger

| Step | Business Transaction | Independent Expected Impact | Actual System Record & Ledger Impact |
|---|---|---|---|
| **Opening** | Opening Cash: `BDT 100,000.00`; Opening Inventory: `0`; Opening AR: `0`; Opening AP: `0` | Cash = `100,000.00`, Equity = `100,000.00` | `BusinessConfiguration(opening_cash) = 100000.00` |
| **Tx 1** | Purchase raw materials (`750 L` water @ `BDT 8.00` = `6,000.00`) and packaging (`1,500 EA` bottle sets @ `BDT 16.00` = `24,000.00`) worth `BDT 30,000.00` on supplier credit; receive into `RAW` warehouse & QA release; post Supplier Invoice. | Raw Inventory = `+30,000.00`<br>Accounts Payable (AP) = `+30,000.00` | `PO` `grand_total = 30000.00`; `GRN` posted; `LotReleaseService::release()`; `SupplierInvoice` `balance_due = 30000.00`; `Partner(supplier)->outstanding_balance = 30000.00`. |
| **Tx 2** | Pay supplier `BDT 20,000.00`. | Cash = `-20,000.00` (`80,000.00`)<br>Accounts Payable (AP) = `10,000.00` | `PaymentTransaction(supplier_payment) = 20000.00`; `SupplierInvoice` `paid_amount = 20000.00`, `balance_due = 10000.00`; `Partner(supplier)->outstanding_balance = 10000.00`. |
| **Tx 3** | Consume materials worth `BDT 20,000.00` (`500 L` water = `4,000.00` + `1,000 EA` bottle sets = `16,000.00`) and incur `BDT 5,000.00` of eligible production cost paid in cash (`OperationalExpense` linked to `work_order_id`). Produce & QA-release `1,000` finished bottles. | Remaining Raw Materials = `10,000.00`<br>Finished Batch Cost = `25,000.00`<br>Unit Production Cost = `25.00`<br>Cash = `-5,000.00` (`75,000.00`) | `WorkOrder` `material_cost = 4000.00`, `packaging_cost = 16000.00`, `overhead_cost = 5000.00`, `total_production_cost = 25000.00`, `unit_production_cost = 25.0000`; `Item(FG)->cost_price = 25.00`; `1,000 EA` released in `FG` warehouse. |
| **Tx 4** | Sell, dispatch, deliver, and invoice `600` bottles @ `BDT 50.00` each (`BDT 30,000.00`). Collect `BDT 20,000.00` from customer. | Gross Revenue = `30,000.00`<br>Initial COGS = `600 × 25.00 = 15,000.00`<br>FG Stock = `400 EA` (`10,000.00`)<br>Cash = `+20,000.00` (`95,000.00`)<br>AR = `10,000.00` | `SalesOrder` & `Shipment` (`600 EA` deducted); `SalesInvoice` `grand_total = 30000.00`, `paid_amount = 20000.00`, `balance_due = 10000.00`; `PaymentTransaction(customer_receipt) = 20000.00`. |
| **Tx 5** | Accept return of `100` sellable bottles (`condition = good`, `resolution_type = credit_note`). Restock bottles and issue `BDT 5,000.00` credit note against customer's invoice. | Sales Returns = `5,000.00`<br>Net Sales = `25,000.00`<br>COGS Reversal = `100 × 25.00 = 2,500.00`<br>Net COGS = `12,500.00`<br>FG Stock = `500 EA` (`12,500.00`)<br>AR = `5,000.00` | `SalesReturn` `total_amount = 5000.00`, `qty_restocked = 100.000000`; `StockLedger` receipt `+100 EA` into `RELEASED`; `SalesInvoice` `balance_due = 5000.00`; `Partner(customer)->outstanding_balance = 5000.00`. |
| **Tx 6** | Pay `BDT 3,000.00` in operating expenses (`work_order_id = null`). | Operating Expenses = `3,000.00`<br>Operating Profit = `9,500.00`<br>Closing Cash = `92,000.00` | `OperationalExpense` `amount = 3000.00` (`status = approved`, `work_order_id = null`). |

---

### 1.2 Expected vs. Actual Benchmark Financial Reconciliation Table

| Metric | Independent Expected Value | Actual System Value (`FinancialReconciliationService` & Report 22) | Variance | Status |
|---|---:|---:|---:|---|
| **Gross Sales Revenue** | `BDT 30,000.00` | `BDT 30,000.00` | `BDT 0.00` | **PASS** |
| **Sales Returns & Credits** | `BDT 5,000.00` | `BDT 5,000.00` | `BDT 0.00` | **PASS** |
| **Net Sales Revenue** | `BDT 25,000.00` | `BDT 25,000.00` | `BDT 0.00` | **PASS** |
| **Net Cost of Goods Sold (COGS)** | `BDT 12,500.00` | `BDT 12,500.00` | `BDT 0.00` | **PASS** |
| **Gross Profit** | `BDT 12,500.00` | `BDT 12,500.00` | `BDT 0.00` | **PASS** |
| **Operating Expenses** | `BDT 3,000.00` | `BDT 3,000.00` | `BDT 0.00` | **PASS** |
| **Operating Profit** | `BDT 9,500.00` | `BDT 9,500.00` | `BDT 0.00` | **PASS** |
| **Finished Stock (Physical Units)** | `500 bottles` | `500.000000 bottles` | `0.000000` | **PASS** |
| **Finished Goods Valuation** | `BDT 12,500.00` | `BDT 12,500.00` | `BDT 0.00` | **PASS** |
| **Remaining Raw Materials Valuation** | `BDT 10,000.00` | `BDT 10,000.00` | `BDT 0.00` | **PASS** |
| **Total Inventory Valuation** | `BDT 22,500.00` | `BDT 22,500.00` | `BDT 0.00` | **PASS** |
| **Accounts Receivable (AR)** | `BDT 5,000.00` | `BDT 5,000.00` | `BDT 0.00` | **PASS** |
| **Accounts Payable (AP)** | `BDT 10,000.00` | `BDT 10,000.00` | `BDT 0.00` | **PASS** |
| **Closing Cash** | `BDT 92,000.00` | `BDT 92,000.00` | `BDT 0.00` | **PASS** |
| **Total Assets (`Cash + Inventory + AR`)** | `BDT 119,500.00` | `BDT 119,500.00` | `BDT 0.00` | **PASS** |
| **Total Liabilities (`AP`)** | `BDT 10,000.00` | `BDT 10,000.00` | `BDT 0.00` | **PASS** |
| **Closing Equity (`Opening Equity + Operating Profit`)** | `BDT 109,500.00` | `BDT 109,500.00` | `BDT 0.00` | **PASS** |
| **Accounting Identity (`Assets = Liabilities + Equity`)** | `119,500.00 = 10,000.00 + 109,500.00` | `119,500.00 = 10,000.00 + 109,500.00` (`true`) | `BDT 0.00` | **PASS** |
