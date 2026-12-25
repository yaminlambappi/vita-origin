# PERFORMANCE & RELIABILITY REPORT — Vita-Origin ERP & Storefront

**Audit Date:** 2026-12-25  
**Environment:** PHP 8.4, Laravel 12, MySQL 8, Vite 5 Production Bundle

---

## 1. Database Query & Indexing Audit

- **Strict Eloquent Model Guards Enabled (`AppServiceProvider`):**
  - `Model::preventLazyLoading(! app()->isProduction())` is active across the entire test suite (`100 passed, 838 assertions`), guaranteeing **zero N+1 query regressions** across all storefront, CMS, and ERP routes tested.
  - `Model::preventAccessingMissingAttributes()` is active and verified (`User::getPhotoUrlAttribute()` hardened to read `$this->attributes['photo'] ?? null`).
- **Composite Database Indexes Verified:**
  - `stock_balances`: unique index on `(item_id, lot_id, warehouse_id, bin_id, stock_status)` + lookup index on `(warehouse_id, item_id, stock_status)`.
  - `stock_movements`: unique index on `idempotency_key` + composite index on `(item_id, warehouse_id, occurred_at)`.
  - `lots`: unique index on `(item_id, lot_number)` + FEFO index on `(item_id, status, expires_on)`.
  - `sales_orders`: indexes on `(status, order_date)`, `(order_channel, status)`, and `tracking_token`.
  - `dealership_applications`: index on `(status, applicant_type)`.

---

## 2. Frontend Asset & 3D Scene Bundle Measurements (`npm run build`)

| Asset | Raw Size | Gzipped Size | Budget / Target | Status |
|---|---|---|---|---|
| `public/build/assets/stage-nfrHiqMg.js` (Three.js 3D Liquid Runtime) | 492.52 KB | **124.74 KB** | ≤ 200 KB gzipped | **PASS** |
| `public/build/assets/app-C1-XIpUa.js` | 34.12 KB | **13.62 KB** | ≤ 50 KB gzipped | **PASS** |
| `public/build/assets/index-DPjdRgNk.js` (Lazy 3D Loader) | 11.45 KB | **4.27 KB** | ≤ 20 KB gzipped | **PASS** |
| `public/build/assets/liquid-rXD2FEDa.css` | 57.13 KB | **13.16 KB** | ≤ 30 KB gzipped | **PASS** |
| `public/build/assets/app-DigUF3ui.css` | 8.25 KB | **2.36 KB** | ≤ 15 KB gzipped | **PASS** |
| `public/liquid/*.webp` (8 Scene Assets) | **1.40 MB** | — | ≤ 2.00 MB initial | **PASS** |

---

## 3. Concurrency, Idempotency & Export Reliability

- **Row-Level Locking (`SELECT ... FOR UPDATE`):** Used in `StockLedger::lockBalance()`, `SalesOrderService::confirmAndReserve()`, `SalesOrderService::cancel()`, `SalesOrderService::dispatch()`, `SalesOrderService::recordPayment()`, `StockTransferService`, and `DocumentNumberGenerator::next()`.
- **Idempotency Keys:** Enforced on `stock_movements`, `stock_reservations`, `goods_receipts`, `work_orders`, `work_order_issues`, `work_order_outputs`, `sales_orders`, `shipments`, `sales_invoices`, `payment_transactions`, and `sales_returns`.
- **Duplicate Form Submission Protection:** Global JS guard in `resources/views/layouts/base.blade.php` prevents double-clicking submit buttons on state-changing forms.
