# VITA-ORIGIN — ROLE-BASED ACCESS CONTROL (RBAC) & PERMISSIONS MATRIX (§17)

**Audit Date:** 2026-12-29  
**Seeder:** `Database\Seeders\OperationsRolesSeeder`  
**Middleware & Guards:** `auth`, `role_permission_check` (`RolePermissionCheck`), `admin_console_access` (`AdminConsoleAccessCheck`), `DashboardController` external-account guard, `ErpProductionController` confidential formula guard, `PublicOrderingController` & `DealerPortalController` partner isolation guards.

---

## 1. Role-by-Module Access Matrix

| Role Slug | Role Title | Admin Dashboard (`/admin/dashboard`) | Manage Website (`02`) | Order Mgmt (`03`) | Inventory (`04`) | Warehouse & PO (`05`) | Production (`06`) | Confidential Recipes (`/admin/erp/recipes`) | Quality Release (`LotReleaseService`) | Delivery (`07`) | Finance (`08`) | Reports (`09`) | Admin Console (`10`) | B2C / B2B Portals |
|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|
| `super_administrator` / `admin` | Super Administrator | ✅ Full | ✅ Full | ✅ Full | ✅ Full | ✅ Full | ✅ Full | ✅ Allowed | ✅ Allowed | ✅ Full | ✅ Full | ✅ Full | ✅ Full | ✅ Staff Override |
| `business_owner` | Business Owner | ✅ Full | ✅ Full | ✅ Full | ✅ Full | ✅ Full | ✅ Full | ✅ Allowed | ✅ Allowed | ✅ Full | ✅ Full | ✅ Full | 🔒 Superadmin only | ✅ Staff Override |
| `website_content_manager` | Website Content Manager | ✅ View | ✅ Full | ❌ Denied (401) | ❌ Denied (401) | ❌ Denied (401) | ❌ Denied (401) | ❌ Denied (401/403) | ❌ Denied (401) | ❌ Denied (401) | ❌ Denied (401) | ❌ Denied (401) | ❌ Denied (401) | ❌ |
| `sales_manager` / `sales` | Sales Manager / Sales | ✅ View | ❌ Denied (401) | ✅ Full | ❌ Denied (401) | ❌ Denied (401) | ❌ Denied (401) | ❌ Denied (403) | ❌ Denied (401) | ❌ Denied (401) | ❌ Denied (401) | ✅ Sales/Summary | ❌ Denied (401) | ❌ |
| `inventory_manager` | Inventory Manager | ✅ View | ❌ Denied (401) | ❌ Denied (401) | ✅ Full | ❌ Denied (401) | ❌ Denied (401) | ❌ Denied (401/403) | ❌ Denied (401) | ❌ Denied (401) | ❌ Denied (401) | ❌ Denied (401) | ❌ Denied (401) | ❌ |
| `warehouse_manager` / `warehouse` | Warehouse Manager | ✅ View | ❌ Denied (401) | ❌ Denied (401) | ✅ Full | ✅ Full (GRN/Transfer) | ❌ Denied (401) | ❌ Denied (401/403) | ❌ Denied (401) | ❌ Denied (401) | ❌ Denied (401) | ❌ Denied (401) | ❌ Denied (401) | ❌ |
| `procurement_manager` / `procurement` | Procurement Manager | ✅ View | ❌ Denied (401) | ❌ Denied (401) | ❌ Denied (401) | ✅ PO/Suppliers (No Self-Approve) | ❌ Denied (401) | ❌ Denied (401/403) | ❌ Denied (401) | ❌ Denied (401) | ❌ Denied (401) | ❌ Denied (401) | ❌ Denied (401) | ❌ |
| `production_manager` | Production Manager | ✅ View | ❌ Denied (401) | ❌ Denied (401) | ❌ Denied (401) | ❌ Denied (401) | ✅ Full | ✅ Allowed | ❌ QA Only | ❌ Denied (401) | ❌ Denied (401) | ❌ Denied (401) | ❌ Denied (401) | ❌ |
| `qa_approver` | QA Approver | ✅ View | ❌ Denied (401) | ❌ Denied (401) | ✅ Lots/Balances | ❌ Denied (401) | ✅ QC & Release | ✅ Allowed | ✅ Allowed | ❌ Denied (401) | ❌ Denied (401) | ❌ Denied (401) | ❌ Denied (401) | ❌ |
| `qa_analyst` / `quality_control_officer` | QA Analyst / QC Officer | ✅ View | ❌ Denied (401) | ❌ Denied (401) | ✅ View Lots | ❌ Denied (401) | ✅ Record QC | ❌ Denied (403) | ❌ Denied | ❌ Denied (401) | ❌ Denied (401) | ❌ Denied (401) | ❌ Denied (401) | ❌ |
| `delivery_manager` | Delivery Manager | ✅ View | ❌ Denied (401) | ❌ Denied (401) | ❌ Denied (401) | ❌ Denied (401) | ❌ Denied (401) | ❌ Denied (401/403) | ❌ Denied (401) | ✅ Full | ❌ Denied (401) | ❌ Denied (401) | ❌ Denied (401) | ❌ |
| `finance_officer` / `finance` | Finance Officer | ✅ View | ❌ Denied (401) | ❌ Denied (401) | ❌ Denied (401) | ✅ View POs | ❌ Denied (401) | ❌ Denied (401/403) | ❌ Denied (401) | ❌ Denied (401) | ✅ Full | ✅ Full (All 22) | ❌ Denied (401) | ❌ |
| `auditor` / `reporting_viewer` | Auditor (Read-Only) | ✅ View | ❌ Denied (401) | ❌ Denied (401) | ✅ Read-Only | ✅ Read-Only | ❌ Denied (401) | ❌ Denied (401/403) | ❌ Denied (401) | ❌ Denied (401) | ❌ Denied (401) | ✅ Full + Audit Logs | ❌ Denied (401) | ❌ |
| `dealer` / `distributor` | Approved B2B Partner | ❌ Denied (403) | ❌ Denied (401) | ❌ Denied (401) | ❌ Denied (401) | ❌ Denied (401) | ❌ Denied (401) | ❌ Denied (403) | ❌ Denied (401) | ❌ Denied (401) | ❌ Denied (401) | ❌ Denied (401) | ❌ Denied (401) | ✅ `/dealer/dashboard` (Own Account Only) |
| `customer` | Registered B2C Customer | ❌ Denied (403) | ❌ Denied (401) | ❌ Denied (401) | ❌ Denied (401) | ❌ Denied (401) | ❌ Denied (401) | ❌ Denied (403) | ❌ Denied (401) | ❌ Denied (401) | ❌ Denied (401) | ❌ Denied (401) | ❌ Denied (401) | ✅ `/account` (Own Orders Only) |

---

## 2. Critical Security & Segregation-of-Duties Controls Verified

1. **Purchase Order Self-Approval Block:** `PurchaseOrderService::approve()` throws `RuntimeException('Requester cannot approve their own purchase order.')` when `requested_by === approverId`.
2. **Confidential Recipe IP Protection:** `ErpProductionController@recipes` and `@storeRecipe` enforce a second defense-in-depth role check (`abort(403)`) even if a non-production role is granted route permission.
3. **B2C & B2B Horizontal Account Isolation:** `CustomerAccountController`, `DealerPortalController`, and `PublicOrderingController` enforce strict partner/user ownership checks (`403 Forbidden` when Customer B or Dealer A attempts to view, cancel, reorder, or place orders under another account).
4. **External User Admin Dashboard Block (`DEF-004`):** `DashboardController@index` aborts with `403 Forbidden` if accessed by any `customer`, `dealer`, or `distributor` account.
