# Vita-Origin — Beverage Manufacturing ERP, Storefront & Wholesale Platform

Vita-Origin is an integrated beverage manufacturing ERP, B2C e-commerce storefront, B2B wholesale dealer/distributor portal, and content management platform built on **Laravel 12**, **Blade**, and **Three.js / Vite**. It covers the end-to-end operational lifecycle for packaged drinking water, electrolyte drinks, and fruit juice—from raw material procurement and batch production to quality release, multi-warehouse inventory, order fulfillment, delivery dispatch, and financial reconciliation.

- **Architecture Overview:** [`docs/ARCHITECTURE.md`](docs/ARCHITECTURE.md)
- **Production Deployment Guide:** [`docs/DEPLOYMENT.md`](docs/DEPLOYMENT.md)
- **Route & Surface Reference:** [`docs/design/ROUTES.md`](docs/design/ROUTES.md)
- **Role & Permission Matrix:** [`docs/security/PERMISSION_MATRIX.md`](docs/security/PERMISSION_MATRIX.md)

---

## Core Modules

1. **Public 3D Storefront & B2C E-Commerce (`/`, `/products`, `/order`, `/checkout`, `/track-order`):**
   - Scroll-directed Three.js bottle showcase with reduced-motion and mobile fallbacks.
   - Packaging configurator (`Single Bottle`, `Carton 12×`, `Case 24×`), quick-cart drawer, guest/registered checkout, delivery zone fee calculation, FEFO stock reservation, and customer account portal (`/register`, `/account`).
2. **B2B Dealer & Distributor Portal (`/dealership`, `/dealer/dashboard`):**
   - Public dealership application, admin credit-limit approval, secure one-time activation, tiered wholesale/distributor pricing, MOQ enforcement, atomic credit-limit locking, bulk ordering, and invoice downloads.
3. **10-Group Admin & ERP Suite (`/admin/dashboard`):**
   - **01 — Dashboard:** Live operational KPIs, revenue/stock summaries, and exception alerts.
   - **02 — Manage Website:** Page-specific CMS editors, navigation/footer management, media library, and revision rollback.
   - **03 — Order Management:** Retail/wholesale orders, FEFO batch allocation, dispatch, invoicing, payments, and returns.
   - **04 — Inventory Management:** Immutable stock ledger (`StockLedger`), batch/expiry tracking, stock in/out, and adjustments.
   - **05 — Warehouse Management:** Multi-warehouse inventory, multi-step transfers, suppliers, purchase orders, and goods receipt into quarantine.
   - **06 — Production Management:** Confidential BOMs/recipes, planning, work orders, material consumption, batch costing, wastage, and QC release/recall tracing.
   - **07 — Delivery Management:** Pending dispatch, zones, personnel/vehicles, shipment tracking, POD, and failed-delivery restocking.
   - **08 — Finance & Expenses:** Financial overview, AR/AP, payment transactions, operational expenses, and production cost capitalization.
   - **09 — Reports & Analytics:** 22 operational and financial reports (including **Report 22 — Gross & Operating Profitability**) with `.csv`, `.xlsx`, and `.pdf` exports.
   - **10 — Administration:** Users, 16 operational roles & permissions, business settings, notifications, and audit logs.

---

## Local Installation & Setup

### Requirements
- **PHP:** 8.2+ (8.3 / 8.4 recommended) with `bcmath`, `ctype`, `curl`, `exif`, `fileinfo`, `gd`, `intl`, `mbstring`, `openssl`, `pdo_mysql`, `tokenizer`, `xml`, `zip`
- **Database:** MySQL 8.0+
- **Node.js:** 18+ and `npm`
- **Composer:** 2.x

### Setup Commands

```bash
# 1. Install PHP and frontend dependencies
composer install
npm install

# 2. Configure environment
cp .env.example .env
php artisan key:generate

# 3. Configure your isolated MySQL database in .env (DB_DATABASE=vita_origin)
# 4. Run database migrations, seeders, and storage symlink
php artisan migrate --seed
php artisan storage:link

# 5. Build production frontend assets and start local server
npm run build
php artisan serve
```

Sign in at `http://localhost:8000/login` as `superadmin` with `SUPERADMIN_PASSWORD` from `.env` (local default: `password`).

---

## Configuration & Security

- **Never commit `.env` files, credentials, or production secrets.** All secrets reside exclusively in the server's environment configuration.
- **Outbound integrations are disabled by default** in `.env.example` (`MAIL_MAILER=log`, SMS/payment/cloud credentials blank).
- **Business settings:** Currency (`BDT`), timezone (`Asia/Dhaka`), MOQ thresholds, document prefixes, and opening balances are configurable under **10 — Administration → Business Settings**.

---

## Testing & Code Quality

```bash
# Run the complete automated Pest test suite
./vendor/bin/pest

# Verify PHP code style with Laravel Pint
./vendor/bin/pint --test

# Build production frontend bundle
npm run build
```

---

## Production Deployment

Production deployment uses release directories (`/var/www/vita-origin/releases/<timestamp>` linked to `/var/www/vita-origin/current`) with shared `.env` and `storage/` directories, Nginx, PHP-FPM, Supervisor queue workers, and scheduled cron tasks. See [`docs/DEPLOYMENT.md`](docs/DEPLOYMENT.md) and [`deploy/`](deploy/) for full instructions.

