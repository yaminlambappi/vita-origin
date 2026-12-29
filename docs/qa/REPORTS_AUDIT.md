# VITA-ORIGIN — ALL 22 ERP REPORTS INDEPENDENT RECONCILIATION AUDIT

**Audit Date:** 2026-12-29  
**Controller:** `App\Http\Controllers\Operations\ErpReportController`  
**Exporters:** `App\Support\SpreadsheetExporter` (`.csv`, genuine OpenXML `.xlsx`, DomPDF `.pdf`)

---

## 1. Complete 22-Report Audit Matrix (§14)

Every report in `ErpReportController::REPORT_CATALOG` was tested with controlled transactions, date range filters (`from_date`, `to_date`), `warehouse_id`, `partner_id`, `item_id`, `status`, and verified across HTML, CSV, XLSX, and PDF outputs:

| # | Report Key | Report Title | Underlying Data Sources | Supported Filters Verified | Export Formats | Status |
|---|---|---|---|---|---|---|
| **01** | `summary` | Business Performance Summary | `FinancialReconciliationService`, `SalesInvoice`, `SalesOrder`, `StockBalance`, `WorkOrder` | `from_date`, `to_date`, `warehouse_id`, `item_id` | HTML, CSV, XLSX, PDF | **PASS** |
| **02** | `sales` | Sales Report | `SalesOrder`, `Partner`, `Warehouse`, `SalesOrderLine` | `from_date`, `to_date`, `warehouse_id`, `partner_id`, `item_id`, `status` | HTML, CSV, XLSX, PDF | **PASS** |
| **03** | `orders` | Order Report | `SalesOrder`, `Partner`, `Warehouse`, `SalesOrderLine` | `from_date`, `to_date`, `warehouse_id`, `partner_id`, `item_id`, `status` | HTML, CSV, XLSX, PDF | **PASS** |
| **04** | `stock` | Finished Goods Stock Report | `StockBalance`, `Item`, `Lot`, `Warehouse` | `warehouse_id`, `item_id`, `status` | HTML, CSV, XLSX, PDF | **PASS** |
| **05** | `stock_movements` | Stock Movement Report | `StockMovement`, `Item`, `Lot`, `Warehouse` | `from_date`, `to_date`, `warehouse_id`, `item_id`, `status` | HTML, CSV, XLSX, PDF | **PASS** |
| **06** | `warehouse_inventory` | Warehouse-Wise Inventory Report | `StockBalance`, `Item`, `Lot`, `Warehouse` | `warehouse_id`, `item_id`, `status` | HTML, CSV, XLSX, PDF | **PASS** |
| **07** | `low_stock` | Low Stock Alert Report | `Item`, `StockBalance` (`available <= reorder_point`) | `warehouse_id`, `item_id` | HTML, CSV, XLSX, PDF | **PASS** |
| **08** | `batch_expiry` | Batch & Expiry Report | `Lot`, `Item`, `StockBalance` | `warehouse_id`, `item_id`, `status` | HTML, CSV, XLSX, PDF | **PASS** |
| **09** | `delivery` | Delivery Performance Report | `Shipment`, `SalesOrder`, `DeliveryPersonnel`, `DeliveryZone` | `from_date`, `to_date`, `warehouse_id`, `partner_id`, `status` | HTML, CSV, XLSX, PDF | **PASS** |
| **10** | `dealers` | Dealer Performance Report | `Partner` (`dealer`), `SalesOrder` | `partner_id`, `status` | HTML, CSV, XLSX, PDF | **PASS** |
| **11** | `distributors` | Distributor Performance Report | `Partner` (`distributor`), `SalesOrder` | `partner_id`, `status` | HTML, CSV, XLSX, PDF | **PASS** |
| **12** | `suppliers` | Supplier Performance Report | `Partner` (`supplier`), `PurchaseOrder` | `partner_id`, `status` | HTML, CSV, XLSX, PDF | **PASS** |
| **13** | `raw_materials` | Raw Material Stock Report | `Item`, `StockBalance`, `WorkOrderIssue` | `from_date`, `to_date`, `warehouse_id`, `item_id` | HTML, CSV, XLSX, PDF | **PASS** |
| **14** | `raw_material_consumption` | Raw Material Consumption Report | `WorkOrderIssue`, `WorkOrder`, `Item`, `Lot`, `Warehouse` | `from_date`, `to_date`, `warehouse_id`, `item_id` | HTML, CSV, XLSX, PDF | **PASS** |
| **15** | `procurement` | Procurement Report | `PurchaseOrder`, `PurchaseOrderLine`, `Partner` | `from_date`, `to_date`, `partner_id`, `status` | HTML, CSV, XLSX, PDF | **PASS** |
| **16** | `production` | Production Output Report | `WorkOrder`, `Item`, `Warehouse` | `from_date`, `to_date`, `warehouse_id`, `item_id`, `status` | HTML, CSV, XLSX, PDF | **PASS** |
| **17** | `production_efficiency` | Production Efficiency & Yield Report | `WorkOrder` (`completed_qty / planned_qty`) | `from_date`, `to_date`, `warehouse_id`, `item_id`, `status` | HTML, CSV, XLSX, PDF | **PASS** |
| **18** | `expiry_wastage` | Wastage & Rejection Report | `WorkOrder` (`scrap_qty`, `total_production_cost`) | `from_date`, `to_date`, `warehouse_id`, `item_id`, `status` | HTML, CSV, XLSX, PDF | **PASS** |
| **19** | `costs` | Production Cost Breakdown Report | `WorkOrder` (`material_cost`, `packaging_cost`, `overhead_cost`, `total_production_cost`, `unit_production_cost`) | `from_date`, `to_date`, `warehouse_id`, `item_id`, `status` | HTML, CSV, XLSX, PDF | **PASS** |
| **20** | `operational_expenses` | Operational Expenses Report | `OperationalExpense`, `ExpenseCategory`, `Warehouse` | `from_date`, `to_date`, `warehouse_id`, `status` | HTML, CSV, XLSX, PDF | **PASS** |
| **21** | `outstanding_payments` | Outstanding Receivables & Payables Report | `SalesInvoice`, `SupplierInvoice` (`balance_due > 0`) | `from_date`, `to_date`, `partner_id` | HTML, CSV, XLSX, PDF | **PASS** |
| **22** | `profitability` | Gross & Operating Profitability Report | `FinancialReconciliationService` | `from_date`, `to_date`, `warehouse_id`, `item_id` | HTML, CSV, XLSX, PDF | **PASS** |
---

## 2. Special Audit — Report 22 (Gross & Operating Profitability Report — §15)

| # | Report 22 Metric | Reconciliation Formula & Accounting Basis | Edge Cases Tested & Verified | Status |
|---|---|---|---|---|
| **1** | **Gross Sales Revenue** | Posted `SalesInvoice` `grand_total` + uninvoiced fulfilled (`qty_dispatched > qty_invoiced`) sales value. Unfulfilled `pending`/`confirmed` orders are excluded from recognized revenue and tracked in `unfulfilled_order_pipeline`. | Confirmed uninvoiced order (`0.00`), partially dispatched order (`40` units), partially invoiced order (`40 + 60` units), invoiced order (`no duplication`). | **PASS** |
| **2** | **Less: Sales Returns & Credits** | Completed `SalesReturn` `total_amount` in period. | Credit note vs. cash refund returns; excess return > dispatched qty blocked. | **PASS** |
| **3** | **Net Sales Revenue** | `Gross Sales Revenue − Sales Returns & Credits`. | Verified against §16 benchmark (`30,000 − 5,000 = 25,000`). | **PASS** |
| **4** | **Less: Cost of Goods Sold (COGS)** | `(Fulfilled Units × Historical unit_cost_snapshot) − (Restocked Return Units × Historical unit_cost_snapshot)`. | Restocked (`good`) return reverses COGS; damaged/expired return does not reverse COGS; subsequent `Item::cost_price` edit does not alter historical COGS. | **PASS** |
| **5** | **Gross Profit** | `Net Sales Revenue − Net COGS`. | Verified (`25,000 − 12,500 = 12,500`). | **PASS** |
| **6** | **Less: Period Operating Expenses** | Approved/paid `OperationalExpense` where `work_order_id IS NULL` and category is non-inventory. | Production overhead linked to `work_order_id` is capitalized into batch cost, never double-deducted as operating expense. | **PASS** |
| **7** | **Estimated Operating Profit** | `Gross Profit − Period Operating Expenses`. | Verified (`12,500 − 3,000 = 9,500`). | **PASS** |
| **8** | **Capitalized Batch Production Costs** | Sum of `WorkOrder::total_production_cost` (`material + packaging + overhead`). | Capitalized into finished goods inventory until sold via COGS (`25,000`). | **PASS** |
| **9** | **Inventory Valuation (Released + Quarantine)** | Physical `StockBalance.on_hand` (`RELEASED`, `QUARANTINE`, `IN_TRANSIT`) × unit cost, split into FG (`12,500`) and Raw/Pkg (`10,000`). | Damaged/expired/blocked stock excluded from sellable valuation (`22,500`). | **PASS** |
| **10** | **Outstanding Accounts Receivable (AR)** | Open customer/dealer/distributor invoice balances (`balance_due`). | B2B `credit_terms` orders are not double-counted when invoiced (`5,000`). | **PASS** |
| **11** | **Outstanding Accounts Payable (AP)** | Open `SupplierInvoice` `balance_due`. | Partial supplier payment reduces AP (`30,000 − 20,000 = 10,000`). | **PASS** |
| **12** | **Closing Cash & Balance Sheet Identity** | `Opening Cash + Customer Receipts − Supplier Payments − Paid Expenses − Customer Refunds`; `Assets = Liabilities + Equity`. | `92,000 Cash + 22,500 Inv + 5,000 AR = 119,500 Assets = 10,000 AP + 109,500 Equity`. | **PASS** |

