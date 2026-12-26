<?php

namespace Database\Seeders;

use App\Models\Menu;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\Content\StorefrontContent;
use App\Services\PermissionSyncService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class DatabaseSeeder extends Seeder
{
    /**
     * Top-level menus, keyed by title. `roles` lists the role slugs that see the menu
     * (superusers see everything).
     */
    private const MENUS = [
        'Dashboard' => [
            'route_name' => 'dashboard',
            'menu_icon' => 'dashboard',
            'menu_order' => 1,
            'roles' => ['admin', 'user'],
            'children' => [
                'Business Overview' => ['route_name' => 'dashboard', 'menu_order' => 1],
            ],
        ],
        'Manage Website' => [
            'menu_icon' => 'website',
            'menu_order' => 2,
            'roles' => ['admin'],
            'children' => [
                'Home Page' => ['route_name' => 'cms.home.edit', 'menu_order' => 1],
                'About Page' => ['route_name' => 'cms.about.edit', 'menu_order' => 2],
                'Products Page' => ['route_name' => 'cms.products-page.edit', 'menu_order' => 3],
                'Dedicated Product Pages' => ['route_name' => 'services.index', 'menu_order' => 4],
                'Dealership Page' => ['route_name' => 'cms.dealership.edit', 'menu_order' => 5],
                'Contact Page' => ['route_name' => 'cms.contact.edit', 'menu_order' => 6],
                'FAQ Page' => ['route_name' => 'faqs.index', 'menu_order' => 7],
                'All Website Pages' => ['route_name' => 'pages.index', 'menu_order' => 8],
                'Navigation Management' => ['route_name' => 'cms.navigation.edit', 'menu_order' => 9],
                'Footer Management' => ['route_name' => 'cms.footer.edit', 'menu_order' => 10],
                'Media Library' => ['route_name' => 'cms.media.index', 'menu_order' => 11],
                'Global Website Settings' => ['route_name' => 'settings.edit', 'menu_order' => 12],
            ],
        ],
        'Order Management' => [
            'menu_icon' => 'orders',
            'menu_order' => 3,
            'roles' => ['admin'],
            'children' => [
                'All Orders' => ['route_name' => 'erp.orders.index', 'menu_order' => 1],
                'Customer Orders' => ['route_name' => 'erp.orders.customers', 'menu_order' => 2],
                'Dealer Orders' => ['route_name' => 'erp.orders.dealers', 'menu_order' => 3],
                'Distributor Orders' => ['route_name' => 'erp.orders.distributors', 'menu_order' => 4],
                'Dealership Applications' => ['route_name' => 'erp.dealership-applications.index', 'menu_order' => 5],
                'Customers' => ['route_name' => 'erp.customers.index', 'menu_order' => 6],
                'Invoices' => ['route_name' => 'erp.invoices.index', 'menu_order' => 7],
                'Payments' => ['route_name' => 'erp.payments.index', 'menu_order' => 8],
                'Returns & Refunds' => ['route_name' => 'erp.returns.index', 'menu_order' => 9],
            ],
        ],
        'Inventory Management' => [
            'menu_icon' => 'inventory',
            'menu_order' => 4,
            'roles' => ['admin'],
            'children' => [
                'Inventory Overview' => ['route_name' => 'erp.inventory.overview', 'menu_order' => 1],
                'Product List' => ['route_name' => 'erp.products.index', 'menu_order' => 2],
                'Add Product' => ['route_name' => 'erp.products.create', 'menu_order' => 3],
                'Product Categories' => ['route_name' => 'erp.product-categories.index', 'menu_order' => 4],
                'Product Variants & Packaging' => ['route_name' => 'erp.product-variants.index', 'menu_order' => 5],
                'Stock In' => ['route_name' => 'erp.stock.in', 'menu_order' => 6],
                'Stock Out' => ['route_name' => 'erp.stock.out', 'menu_order' => 7],
                'Stock Transfers' => ['route_name' => 'erp.stock.transfers', 'menu_order' => 8],
                'Stock Adjustments' => ['route_name' => 'erp.stock.adjustments', 'menu_order' => 9],
                'Batch & Expiry Tracking' => ['route_name' => 'lots.index', 'menu_order' => 10],
                'Stock Movement History' => ['route_name' => 'erp.stock.movements', 'menu_order' => 11],
                'Low Stock Alerts' => ['route_name' => 'erp.stock.low-stock', 'menu_order' => 12],
            ],
        ],
        'Warehouse Management' => [
            'menu_icon' => 'warehouse',
            'menu_order' => 5,
            'roles' => ['admin'],
            'children' => [
                'Warehouse Overview' => ['route_name' => 'erp.warehouses.overview', 'menu_order' => 1],
                'Warehouses' => ['route_name' => 'erp.warehouses.index', 'menu_order' => 2],
                'Raw Materials' => ['route_name' => 'erp.raw-materials.index', 'menu_order' => 3],
                'Raw Material Categories' => ['route_name' => 'erp.raw-material-categories.index', 'menu_order' => 4],
                'Suppliers' => ['route_name' => 'erp.suppliers.index', 'menu_order' => 5],
                'Purchase Orders' => ['route_name' => 'purchase-orders.index', 'menu_order' => 6],
                'Goods Received' => ['route_name' => 'erp.goods-received.index', 'menu_order' => 7],
                'Dealers' => ['route_name' => 'erp.dealers.index', 'menu_order' => 8],
                'Distributors' => ['route_name' => 'erp.distributors.index', 'menu_order' => 9],
                'Warehouse Transfers' => ['route_name' => 'erp.warehouse-transfers.index', 'menu_order' => 10],
                'Damaged & Expired Stock' => ['route_name' => 'erp.damaged-expired.index', 'menu_order' => 11],
            ],
        ],
        'Production Management' => [
            'menu_icon' => 'production',
            'menu_order' => 6,
            'roles' => ['admin'],
            'children' => [
                'Production Overview' => ['route_name' => 'erp.production.overview', 'menu_order' => 1],
                'Product Recipes / Bill of Materials' => ['route_name' => 'erp.recipes.index', 'menu_order' => 2],
                'Production Planning' => ['route_name' => 'erp.production.planning', 'menu_order' => 3],
                'Production Orders' => ['route_name' => 'erp.production-orders.index', 'menu_order' => 4],
                'Production Batches' => ['route_name' => 'erp.production-batches.index', 'menu_order' => 5],
                'Material Consumption' => ['route_name' => 'erp.material-consumption.index', 'menu_order' => 6],
                'Quality Control' => ['route_name' => 'erp.quality-control.index', 'menu_order' => 7],
                'Wastage & Rejection' => ['route_name' => 'erp.wastage.index', 'menu_order' => 8],
            ],
        ],
        'Delivery Management' => [
            'menu_icon' => 'delivery',
            'menu_order' => 7,
            'roles' => ['admin'],
            'children' => [
                'Pending Dispatch' => ['route_name' => 'erp.delivery.pending', 'menu_order' => 1],
                'Shipments' => ['route_name' => 'erp.shipments.index', 'menu_order' => 2],
                'Delivery Tracking' => ['route_name' => 'erp.delivery.tracking', 'menu_order' => 3],
                'Delivery Personnel' => ['route_name' => 'erp.delivery-personnel.index', 'menu_order' => 4],
                'Delivery Zones' => ['route_name' => 'erp.delivery-zones.index', 'menu_order' => 5],
                'Completed Deliveries' => ['route_name' => 'erp.delivery.completed', 'menu_order' => 6],
                'Failed Deliveries' => ['route_name' => 'erp.delivery.failed', 'menu_order' => 7],
            ],
        ],
        'Finance & Expenses' => [
            'menu_icon' => 'finance',
            'menu_order' => 8,
            'roles' => ['admin'],
            'children' => [
                'Financial Overview' => ['route_name' => 'erp.finance.overview', 'menu_order' => 1],
                'Sales Revenue' => ['route_name' => 'erp.finance.revenue', 'menu_order' => 2],
                'Payment Transactions' => ['route_name' => 'erp.finance.payments', 'menu_order' => 3],
                'Accounts Receivable' => ['route_name' => 'erp.finance.receivables', 'menu_order' => 4],
                'Accounts Payable' => ['route_name' => 'erp.finance.payables', 'menu_order' => 5],
                'Operational Expenses' => ['route_name' => 'erp.expenses.index', 'menu_order' => 6],
                'Expense Categories' => ['route_name' => 'erp.expense-categories.index', 'menu_order' => 7],
                'Production Costs' => ['route_name' => 'erp.finance.production-costs', 'menu_order' => 8],
            ],
        ],
        'Reports & Analytics' => [
            'menu_icon' => 'reports',
            'menu_order' => 9,
            'roles' => ['admin'],
            'children' => [
                'Business Summary' => ['route_name' => 'erp.reports.summary', 'menu_order' => 1],
                'Sales Report' => ['route_name' => 'erp.reports.sales', 'menu_order' => 2],
                'Order Report' => ['route_name' => 'erp.reports.orders', 'menu_order' => 3],
                'Stock Report' => ['route_name' => 'erp.reports.stock', 'menu_order' => 4],
                'Stock Movement Report' => ['route_name' => 'erp.reports.stock-movements', 'menu_order' => 5],
                'Delivery Report' => ['route_name' => 'erp.reports.delivery', 'menu_order' => 6],
                'Dealer Report' => ['route_name' => 'erp.reports.dealers', 'menu_order' => 7],
                'Distributor Report' => ['route_name' => 'erp.reports.distributors', 'menu_order' => 8],
                'Supplier Report' => ['route_name' => 'erp.reports.suppliers', 'menu_order' => 9],
                'Raw Materials Report' => ['route_name' => 'erp.reports.raw-materials', 'menu_order' => 10],
                'Procurement Report' => ['route_name' => 'erp.reports.procurement', 'menu_order' => 11],
                'Production Report' => ['route_name' => 'erp.reports.production', 'menu_order' => 12],
                'Expiry & Wastage Report' => ['route_name' => 'erp.reports.expiry-wastage', 'menu_order' => 13],
                'Costs Report' => ['route_name' => 'erp.reports.costs', 'menu_order' => 14],
                'Profitability Report' => ['route_name' => 'erp.reports.profitability', 'menu_order' => 15],
            ],
        ],
        'Administration' => [
            'menu_icon' => 'admin',
            'menu_order' => 10,
            'roles' => ['admin'],
            'children' => [
                'Users' => ['route_name' => 'users.index', 'menu_order' => 1],
                'Roles & Permissions' => ['route_name' => 'user-roles.index', 'menu_order' => 2],
                'Business Settings' => ['route_name' => 'erp.business-settings.edit', 'menu_order' => 3],
                'Notification Settings' => ['route_name' => 'erp.notification-settings.edit', 'menu_order' => 4],
                'Activity & Audit Logs' => ['route_name' => 'erp.audit-logs.index', 'menu_order' => 5],
                'Menus' => ['route_name' => 'menus.index', 'menu_order' => 6],
                'Permissions' => ['route_name' => 'permissions.index', 'menu_order' => 7],
            ],
        ],
    ];

    public function run(StorefrontContent $content, PermissionSyncService $permissions): void
    {
        DB::transaction(function () use ($content, $permissions): void {
            $adminRole = Role::firstOrCreate(['slug' => 'admin'], ['title' => 'Admin', 'is_active' => 1]);
            Role::firstOrCreate(['slug' => 'user'], ['title' => 'User', 'is_active' => 1]);

            $this->syncMenus();
            $permissions->syncFromRoutes();
            $adminRole->permissions()->syncWithoutDetaching(Permission::pluck('id'));
            $this->createInitialAdmin($adminRole);

            $content->run([
                'path' => database_path('content/vita-origin.content.json'),
                'install' => true,
                'force' => true,
                'strict' => true,
                'snapshot' => false,
                'write_report' => false,
            ]);
            if (! app()->runningUnitTests()) {
                $this->call(VitaOriginServerContentSeeder::class);
            } else {
                $this->call(OperationsDemoSeeder::class);
                $this->call(OperationsRolesSeeder::class);
            }
        });
    }

    private function createInitialAdmin(Role $role): void
    {
        if (User::query()->where('is_superuser', true)->exists()) {
            return;
        }

        $email = config('app.superadmin.email');
        $password = config('app.superadmin.password');
        if (app()->isProduction()) {
            if (! is_string($password) || trim($password) === '' || $password === 'password') {
                throw new RuntimeException('Set SUPERADMIN_PASSWORD before creating the first production administrator.');
            }
            if (! filter_var($email, FILTER_VALIDATE_EMAIL) || strtolower($email) === 'admin@example.com') {
                throw new RuntimeException('Set SUPERADMIN_EMAIL before creating the first production administrator.');
            }
        }

        $admin = User::firstOrCreate(['userid' => 'superadmin'], [
            'name' => 'Super Admin',
            'email' => $email,
            'password' => $password,
            'is_active' => true,
            'is_superuser' => true,
            'can_access_admin_panel' => true,
            'primary_role_id' => $role->id,
        ]);
        if (! $admin->is_superuser) {
            throw new RuntimeException('The superadmin user ID is already assigned to a non-administrator.');
        }
        $admin->roles()->syncWithoutDetaching([$role->id => ['is_primary' => true]]);
    }

    private function syncMenus(): void
    {
        $roles = Role::pluck('id', 'slug');

        foreach (Menu::query()->whereNull('parent_menu_id')->get() as $existingMenu) {
            $cleanTitle = preg_replace('/^\d+\s*[—–-]\s*/u', '', (string) $existingMenu->title);
            if ($cleanTitle !== $existingMenu->title && isset(self::MENUS[$cleanTitle])) {
                if (! Menu::query()->whereNull('parent_menu_id')->where('title', $cleanTitle)->whereKeyNot($existingMenu->id)->exists()) {
                    $existingMenu->update(['title' => $cleanTitle]);
                }
            }
        }

        Menu::query()->whereNull('parent_menu_id')->whereNotIn('title', array_keys(self::MENUS))->update(['is_active' => 0]);

        foreach (self::MENUS as $title => $config) {
            $menu = $this->upsert($title, $config);
            $menu_ids = [$menu->id];

            foreach ($config['children'] ?? [] as $child_title => $child) {
                $menu_ids[] = $this->upsert($child_title, $child + ['parent_menu_id' => $menu->id])->id;
            }

            foreach ($config['roles'] as $slug) {
                if ($role_id = $roles[$slug] ?? null) {
                    Role::find($role_id)->menus()->syncWithoutDetaching($menu_ids);
                }
            }
        }
    }

    private function upsert(string $title, array $config): Menu
    {
        return Menu::updateOrCreate(
            ['title' => $title, 'parent_menu_id' => $config['parent_menu_id'] ?? null],
            [
                'route_name' => $config['route_name'] ?? null,
                'menu_icon' => $config['menu_icon'] ?? null,
                'menu_order' => $config['menu_order'],
                'is_active' => 1,
            ]
        );
    }
}
