<?php

namespace Database\Seeders;

use App\Models\Menu;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

/**
 * DEMO / assumed role set for beverage operations (AGENTS §18).
 * Permissions are assigned by route-sync name prefixes where available.
 */
class OperationsRolesSeeder extends Seeder
{
    /** @var array<string, array{title: string, menus: list<string>, permission_prefixes: list<string>}> */
    private const ROLES = [
        'procurement' => [
            'title' => 'Procurement',
            'menus' => ['Dashboard', 'Warehouse Management'],
            'permission_prefixes' => [
                'Operations\\ItemController@',
                'Operations\\PartnerController@',
                'Operations\\PurchaseOrderController@',
                'Operations\\ErpWarehouseController@',
            ],
        ],
        'warehouse' => [
            'title' => 'Warehouse',
            'menus' => ['Dashboard', 'Inventory Management', 'Warehouse Management'],
            'permission_prefixes' => [
                'Operations\\StockBalanceController@',
                'Operations\\LotController@index',
                'Operations\\LotController@show',
                'Operations\\PurchaseOrderController@receive',
                'Operations\\PurchaseOrderController@show',
                'Operations\\PurchaseOrderController@index',
                'Operations\\ErpInventoryController@',
                'Operations\\ErpWarehouseController@',
            ],
        ],
        'qa_analyst' => [
            'title' => 'QA Analyst',
            'menus' => ['Dashboard', 'Inventory Management', 'Production Management'],
            'permission_prefixes' => [
                'Operations\\LotController@index',
                'Operations\\LotController@show',
                'Operations\\StockBalanceController@',
                'Operations\\RecallController@',
                'Operations\\ErpProductionController@qualityControl',
            ],
        ],
        'qa_approver' => [
            'title' => 'QA Approver',
            'menus' => ['Dashboard', 'Inventory Management', 'Production Management'],
            'permission_prefixes' => [
                'Operations\\LotController@',
                'Operations\\StockBalanceController@',
                'Operations\\RecallController@',
                'Operations\\ErpProductionController@',
            ],
        ],
        'sales' => [
            'title' => 'Sales',
            'menus' => ['Dashboard', 'Order Management'],
            'permission_prefixes' => [
                'Operations\\PartnerController@',
                'Operations\\ItemController@index',
                'Operations\\ErpOrderController@',
            ],
        ],
        'finance' => [
            'title' => 'Finance',
            'menus' => ['Dashboard', 'Finance & Expenses', 'Reports & Analytics'],
            'permission_prefixes' => [
                'Operations\\PurchaseOrderController@index',
                'Operations\\PurchaseOrderController@show',
                'Operations\\PartnerController@index',
                'Operations\\ErpFinanceController@',
                'Operations\\ErpReportController@',
            ],
        ],
        'auditor' => [
            'title' => 'Auditor',
            'menus' => ['Dashboard', 'Inventory Management', 'Warehouse Management', 'Reports & Analytics', 'Administration'],
            'permission_prefixes' => [
                'Operations\\ItemController@index',
                'Operations\\PartnerController@index',
                'Operations\\PurchaseOrderController@index',
                'Operations\\PurchaseOrderController@show',
                'Operations\\StockBalanceController@index',
                'Operations\\LotController@index',
                'Operations\\LotController@show',
                'Operations\\RecallController@',
                'Operations\\ErpReportController@',
                'Operations\\ErpAdminController@auditLogs',
            ],
        ],
        'super_administrator' => ['title' => 'Super Administrator', 'menus' => ['Dashboard', 'Manage Website', 'Order Management', 'Inventory Management', 'Warehouse Management', 'Production Management', 'Delivery Management', 'Finance & Expenses', 'Reports & Analytics', 'Administration'], 'permission_prefixes' => ['Operations\\', 'Content\\', 'Agency\\', 'UserController@']],
        'business_owner' => ['title' => 'Business Owner', 'menus' => ['Dashboard', 'Manage Website', 'Order Management', 'Inventory Management', 'Warehouse Management', 'Production Management', 'Delivery Management', 'Finance & Expenses', 'Reports & Analytics', 'Administration'], 'permission_prefixes' => ['Operations\\', 'Content\\', 'Agency\\', 'UserController@']],
        'website_content_manager' => ['title' => 'Website Content Manager', 'menus' => ['Dashboard', 'Manage Website'], 'permission_prefixes' => ['Content\\', 'Agency\\']],
        'sales_manager' => ['title' => 'Sales Manager', 'menus' => ['Dashboard', 'Order Management', 'Reports & Analytics'], 'permission_prefixes' => ['Operations\\ErpOrderController@', 'Operations\\PartnerController@', 'Operations\\ErpReportController@']],
        'sales_executive' => ['title' => 'Sales Executive', 'menus' => ['Dashboard', 'Order Management'], 'permission_prefixes' => ['Operations\\ErpOrderController@']],
        'inventory_manager' => ['title' => 'Inventory Manager', 'menus' => ['Dashboard', 'Inventory Management'], 'permission_prefixes' => ['Operations\\ErpInventoryController@', 'Operations\\ItemController@', 'Operations\\StockBalanceController@', 'Operations\\LotController@']],
        'warehouse_manager' => ['title' => 'Warehouse Manager', 'menus' => ['Dashboard', 'Inventory Management', 'Warehouse Management'], 'permission_prefixes' => ['Operations\\ErpWarehouseController@', 'Operations\\ErpInventoryController@', 'Operations\\PurchaseOrderController@']],
        'procurement_manager' => ['title' => 'Procurement Manager', 'menus' => ['Dashboard', 'Warehouse Management'], 'permission_prefixes' => ['Operations\\PurchaseOrderController@', 'Operations\\ErpWarehouseController@', 'Operations\\PartnerController@']],
        'production_manager' => ['title' => 'Production Manager', 'menus' => ['Dashboard', 'Production Management'], 'permission_prefixes' => ['Operations\\ErpProductionController@', 'Operations\\LotController@']],
        'quality_control_officer' => ['title' => 'Quality Control Officer', 'menus' => ['Dashboard', 'Inventory Management', 'Production Management'], 'permission_prefixes' => ['Operations\\ErpProductionController@qualityControl', 'Operations\\LotController@', 'Operations\\RecallController@']],
        'delivery_manager' => ['title' => 'Delivery Manager', 'menus' => ['Dashboard', 'Delivery Management'], 'permission_prefixes' => ['Operations\\ErpDeliveryController@']],
        'finance_officer' => ['title' => 'Finance Officer', 'menus' => ['Dashboard', 'Finance & Expenses', 'Reports & Analytics'], 'permission_prefixes' => ['Operations\\ErpFinanceController@', 'Operations\\ErpReportController@']],
        'reporting_viewer' => ['title' => 'Reporting Viewer', 'menus' => ['Dashboard', 'Reports & Analytics'], 'permission_prefixes' => ['Operations\\ErpReportController@']],
        'dealer' => ['title' => 'Dealer', 'menus' => ['Dashboard'], 'permission_prefixes' => []],
        'distributor' => ['title' => 'Distributor', 'menus' => ['Dashboard'], 'permission_prefixes' => []],
        'customer' => ['title' => 'Customer', 'menus' => [], 'permission_prefixes' => []],
    ];

    public function run(): void
    {
        $allMenus = Menu::query()->get()->keyBy(fn (Menu $menu) => preg_replace('/^\d+\s*[—–-]\s*/u', '', (string) $menu->title));

        foreach (self::ROLES as $slug => $definition) {
            $role = Role::firstOrCreate(
                ['slug' => $slug],
                ['title' => $definition['title'], 'is_active' => 1],
            );
            $role->update(['title' => $definition['title'], 'is_active' => 1]);

            $menuIds = collect($definition['menus'])
                ->map(fn (string $title) => $allMenus->get($title)?->id)
                ->filter()
                ->values()
                ->all();

            if ($menuIds !== []) {
                $childIds = Menu::query()->whereIn('parent_menu_id', $menuIds)->pluck('id')->all();
                $menuIds = array_values(array_unique(array_merge($menuIds, $childIds)));
            }

            $role->menus()->syncWithoutDetaching($menuIds);

            $permissionIds = Permission::query()
                ->get()
                ->filter(function (Permission $permission) use ($definition) {
                    foreach ($definition['permission_prefixes'] as $prefix) {
                        if (str_starts_with((string) $permission->name, $prefix)) {
                            return true;
                        }
                    }

                    return false;
                })
                ->pluck('id')
                ->all();

            $role->permissions()->syncWithoutDetaching($permissionIds);
        }
    }
}
