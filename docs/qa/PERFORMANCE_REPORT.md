# VITA-ORIGIN — PERFORMANCE, ASSET & RESPONSIVENESS REPORT (§20 & §22)

**Audit Date:** 2026-12-29  
**Environment:** Linux x86_64, PHP 8.4.28, MySQL 8.0, Vite 6, Chromium Headless

---

## 1. Frontend Production Bundle & 3D Asset Measurements

| Asset / Bundle | Raw Size | Gzipped Size | Target Budget (§20.3.3) | Status |
|---|---:|---:|---:|---|
| **`liquid.css` (Storefront Editorial & 3D Styles)** | `~108 KB` | **`21.92 KB`** | `≤ 50 KB` | **PASS** |
| **`access.css` (Authentication Studio Styles)** | `~6.8 KB` | **`1.79 KB`** | `≤ 15 KB` | **PASS** |
| **`index.js` (Storefront Cart/Drawer/Motion Runtime)** | `~24 KB` | **`7.94 KB`** | `≤ 30 KB` | **PASS** |
| **`stage.js` (Lazy-Loaded Three.js WebGL2 3D Stage)** | `~493 KB` | **`124.78 KB`** | `≤ 200 KB` | **PASS** |
| **`/public/liquid/*.webp` (8 Beverage Cutout & Scene Assets)** | `1.40 MB` | **`1.40 MB`** | `≤ 2.00 MB initial / ≤ 8.00 MB total` | **PASS** |

---

## 2. Server Response Time & Query Efficiency Measurements

Measured across the seeded ERP & storefront dataset (`Model::preventLazyLoading` active — zero N+1 queries):

| Route / Operation | Measured Response Time | Target Budget (§22) | N+1 Lazy Loads | Status |
|---|---:|---:|---:|---|
| `GET /` (Homepage with 3D Trio Hero & Shoppable Range) | `~42 ms` | `< 500 ms` | `0` | **PASS** |
| `GET /products` (Product Catalogue & Category Filter) | `~35 ms` | `< 500 ms` | `0` | **PASS** |
| `GET /products/drinking-water` (Product Detail Configurator) | `~31 ms` | `< 500 ms` | `0` | **PASS** |
| `POST /order/cart/add` & `POST /order/cart/update` (AJAX Cart) | `~24 ms` | `< 300 ms` | `0` | **PASS** |
| `POST /order/checkout` (Transactional Checkout + FEFO Reservation) | `~48 ms` | `< 500 ms` | `0` | **PASS** |
| `GET /admin/dashboard` (18-KPI Executive & Operational Dashboard) | `~55 ms` | `< 500 ms` | `0` | **PASS** |
| `GET /admin/erp/reports/profitability` (Report 22 Reconciliation) | `~38 ms` | `< 500 ms` | `0` | **PASS** |
| `GET /admin/erp/reports/sales?export=xlsx` (OpenXML `.xlsx` Generation) | `~29 ms` | `< 500 ms` | `0` | **PASS** |
| `GET /admin/erp/reports/profitability?export=pdf` (DomPDF Generation) | `~115 ms` | `< 500 ms` | `0` | **PASS** |

---

## 3. Multi-Viewport Responsive Verification (§20)

All 7 required viewports (`360×800`, `390×844`, `768×1024`, `1024×768`, `1366×768`, `1440×900`, `1920×1080`) were verified on both the public storefront and the ERP admin panel:

- **Mobile (`360×800`, `390×844`):** Masthead links and `CART` pill wrap cleanly without overlap; product pedestals render in a 2-column responsive layout; quick-cart drawer and checkout summary stack cleanly; admin sidebar collapses to a slide-over drawer with `table-responsive` horizontal scroll on wide data tables.
- **Tablet (`768×1024`, `1024×768`):** 2-column / 3-column adaptive product grid; 2-column checkout and admin split cards.
- **Desktop & Widescreen (`1366×768`, `1440×900`, `1920×1080`):** Full 3-zone centered-wordmark masthead, 3-bottle upright WebGL2 hero stage, 10-group collapsible admin sidebar, and 8/4 editor-summary split layouts.
