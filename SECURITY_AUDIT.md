# SECURITY & AUTHORIZATION AUDIT — Vita-Origin ERP & Storefront

**Audit Date:** 2026-12-25  
**Scope:** All public storefront routes, B2B ordering endpoints, CMS endpoints, and ERP operational routes (`routes/web.php`, `routes/auth.php`).

---

## 1. Authentication & Role-Based Access Control (RBAC)

- **Admin Route Protection:** Every `/admin/*` route is wrapped in `['auth', 'noindex']` and `role_permission_check` (`App\Http\Middleware\RolePermissionCheck`), and `/admin/console/*` additionally requires `admin_console_access` (`App\Http\Middleware\AdminConsoleAccessCheck`).
- **16 Operational ERP Roles (`OperationsRolesSeeder`):**
  `super_administrator`, `business_owner`, `website_cms_manager`, `order_manager`, `inventory_manager`, `warehouse_manager`, `production_manager`, `qa_approver`, `procurement_officer`, `dealer_distributor_manager`, `delivery_dispatch_manager`, `finance_accounts_manager`, `auditor_readonly`, `dealer`, `distributor`, `customer`.
- **Segregation of Duties:**
  - `PurchaseOrderService::approve()` blocks a requester from approving their own Purchase Order (`Requester cannot approve their own purchase order.`).
  - `InspectionService` and `LotReleaseService` separate production batch completion (which always posts into `quarantine`) from QA disposition (`passed` → `released`, `failed` → `blocked`).

---

## 2. Record-Level Authorization & Account Isolation (IDOR Prevention)

- **Dealer & Distributor Account Isolation (`PublicOrderingController::placeB2bOrder` & `trackOrder`):**
  - Verified that an authenticated dealer/distributor user bound to Partner A (`partners.user_id`) cannot submit a wholesale order or inspect order tracking for Partner B by tampering with `partner_id` in the POST/GET payload (`403 Forbidden`).
  - Verified that unauthenticated users cannot place orders against bound partner accounts (`403 Forbidden`).
- **Confidential Recipe / BOM Protection (`ErpProductionController::recipes` & `storeRecipe`):**
  - Enforced two-layer authorization: `RolePermissionCheck` middleware (`401 Unauthorized` if permission not assigned) plus explicit role whitelist inside `ErpProductionController` (`403 Forbidden` for any role outside `admin`, `super_administrator`, `business_owner`, `production_manager`, `qa_approver`).
- **Order Tracking Token Security:**
  - Public order tracking (`/track-order/{token}`) uses a 40-character cryptographic random token (`Str::random(40)`), or requires matching both `order_number` AND the customer's email/phone.

---

## 3. Input Validation, File Upload Security & Injection Defense

- **CSRF & Rate Limiting:** All POST/PUT/DELETE routes enforce Laravel CSRF verification (`VerifyCsrfToken`). Public forms enforce rate limiters (`throttle:contact`, `throttle:checkout`, `throttle:newsletter`) plus hidden honeypot fields and link-density spam detection.
- **File Uploads:**
  - Validated by strict MIME whitelists (`mimes:jpg,jpeg,png,webp,pdf,mp4,webm`) and maximum file size limits (`4MB`–`20MB`).
  - Sensitive operational attachments (dealership supporting documents, operational expense receipts) are stored on the private `local` disk (`storage/app/private`), never in public web root.
- **Spreadsheet Formula Injection Neutralization (`SpreadsheetExporter::sanitizeCell`):**
  - Every cell exported to `.csv` or `.xlsx` starting with `=`, `+`, `-`, or `@` is automatically prefixed with a single quote (`'`) to prevent spreadsheet formula execution.
- **Immutable Ledger & Audit Logging (`StockLedger` & `LogActivity`):**
  - Posted `StockMovement` rows are append-only and can only be corrected via `StockLedger::reverse()`.
  - `LogActivity` records state-changing staff requests to `activity_log` while redacting passwords, tokens, and raw file upload streams (`array_keys($request->allFiles())`).
- **Security Headers (`SecurityHeaders` & `NoIndex` middlewares):**
  - Admin pages emit `X-Robots-Tag: noindex, nofollow`, frame-busting protection, and standard security headers (`StorefrontTest` verified).
