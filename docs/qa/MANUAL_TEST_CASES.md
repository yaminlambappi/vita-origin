# VITA-ORIGIN — MANUAL & BROWSER TEST CASES (§§04–20)

**Audit Date:** 2026-12-29  
**Execution Method:** Headless Chromium Playwright Browser Automation + Laravel HTTP/DOM Feature Suite

---

## 1. Public Website & 3D Liquid Experience (§04)

| Test ID | Screen / Route | Test Steps Executed | Expected Result | Actual Result | Status |
|---|---|---|---|---|---|
| **MTC-04-01** | `GET /` (Homepage) | Load homepage at `1920×1080`, `1440×900`, `768×1024`, `390×844`, `360×800`; inspect 3D Trio Hero stage, navigation masthead, and shoppable beverage pedestals. | 3 upright bottles (`Water`, `Electrolyte`, `Juice`), `TASTE PURE / FEEL FRESH` background display type, WebGL2 canvas, and `CART 0` pill render with `0` console errors. | Verified across all 7 viewports; `0` console errors. | **PASS** |
| **MTC-04-02** | `GET /products` | Filter by `Drinking water`, `Electrolyte drinks`, `Fruit juice`; search `Water`; sort by price. | Borderless pedestals update with live retail price (`BDT 20.00`, `45.00`, `55.00`) and stock badge. | Verified; URL query parameters preserved. | **PASS** |
| **MTC-04-03** | `GET /products/drinking-water` | Toggle `Single Bottle (1×)`, `Carton (12×)`, `Case (24×)`; scroll down to trigger sticky buy bar. | Pack price updates (`BDT 20.00` → `240.00` → `456.00`); sticky buy bar appears cleanly. | Verified. | **PASS** |
| **MTC-04-04** | `GET /about`, `/faq`, `/contact`, `/dealership`, `/blog` | Navigate through all storytelling and inquiry pages; submit contact and dealership forms. | Pages render in Studio Alabaster editorial theme; forms validate and persist records. | Verified. | **PASS** |

---

## 2. E-Commerce Cart, Checkout, Account & Wholesale Portal (§05)

| Test ID | Screen / Route | Test Steps Executed | Expected Result | Actual Result | Status |
|---|---|---|---|---|---|
| **MTC-05-01** | `POST /order/cart/add` & `GET /order` | Add `2 Cartons` of `Drinking water 500ml` + `6 Bottles` of `Electrolyte drink 500ml`; adjust quantities in `/order` and Quick-Cart Drawer. | Subtotal updates to `BDT 420.00`; header badge updates live; zero raw SKU dropdowns or business inquiry pollution on `/order`. | Verified (`BDT 420.00`). | **PASS** |
| **MTC-05-02** | `GET /checkout` & `POST /order/checkout` | Complete guest checkout with Dhaka delivery address, `COD` payment method, and duplicate-click idempotency key. | Creates exactly `1` `SalesOrder` (`status = confirmed`), reserves FEFO released stock, and redirects to `/order/confirmation/{token}`. | Verified. | **PASS** |
| **MTC-05-03** | `GET /track-order/{token}` | Track order via token and via Order # + Phone lookup. | Displays 4-stage fulfillment progress bar and line items; blocks cross-account access (`403`). | Verified. | **PASS** |
| **MTC-05-04** | `GET /dealer/dashboard` | Activate approved dealer via `/dealer/activate/{token}`, log in, test MOQ (`< 24` rejected), place multi-product wholesale order, test credit limit ceiling. | Enforces `24`-bottle MOQ, `BDT 16.00`/`44.00` wholesale tier pricing, and atomic credit limit lock. | Verified. | **PASS** |

---

## 3. Admin ERP & CMS Operations (§§06–18)

| Test ID | Module / Route | Test Steps Executed | Expected Result | Actual Result | Status |
|---|---|---|---|---|---|
| **MTC-06-01** | `02 — Manage Website` (`/admin/cms/*`) | Edit Home Page, upload bottle cutout preview, publish, verify `/` updates, roll back revision. | Instant `FileReader` preview works; publishing updates `/`; revision rollback restores prior state. | Verified. | **PASS** |
| **MTC-06-02** | `03 — Order Management` (`/admin/erp/orders/{id}`) | Confirm order, allocate released lot & dispatch shipment, generate invoice, record partial payment, process customer return. | Stock deducted once on dispatch; invoice posted; duplicate invoice blocked; return credits AR and restocks good units. | Verified (`DEF-006` & `DEF-009` fixed). | **PASS** |
| **MTC-06-03** | `04 & 05 — Inventory & Warehouse` | Create product, UOM conversion, stock-in, stock-out, adjustment, and 4-step warehouse transfer (`FG → DIST-DHK`). | `StockLedger` movements and `StockBalance` projections reconcile with `0.000000` variance. | Verified. | **PASS** |
| **MTC-06-04** | `06 — Production Management` | Create 4-component BOM, schedule Work Order, issue raw materials, log linked cash production expense, record batch output, run QA inspection. | Batch unit cost (`BDT 25.00` / `BDT 8.75`) calculated accurately; lot released only after QA pass. | Verified (`DEF-001` & `DEF-011` fixed). | **PASS** |
| **MTC-06-05** | `07 — Delivery Management` | Assign driver & zone, mark shipment `delivered` vs. `delivery_failed → returned_to_warehouse`. | `returned_to_warehouse` restores physical stock and voids unpaid invoice. | Verified (`DEF-005` fixed). | **PASS** |
| **MTC-06-06** | `08 & 09 — Finance & 22 Reports` | Post supplier invoice & partial payment, log operating expense, inspect Finance Overview and all 22 ERP reports + CSV/XLSX/PDF exports. | All 22 reports and benchmark figures reconcile to `BDT 0.00` variance. | Verified (`DEF-002`, `DEF-007`, `DEF-008`, `DEF-010` fixed). | **PASS** |
