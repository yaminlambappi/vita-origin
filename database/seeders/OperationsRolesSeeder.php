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
            'menus' => ['Dashboard', 'Master data', 'Procurement', 'Partners'],
            'permission_prefixes' => [
                'Operations\\ItemController@',
                'Operations\\PartnerController@',
                'Operations\\PurchaseOrderController@',
            ],
        ],
        'warehouse' => [
            'title' => 'Warehouse',
            'menus' => ['Dashboard', 'Inventory'],
            'permission_prefixes' => [
                'Operations\\StockBalanceController@',
                'Operations\\LotController@index',
                'Operations\\LotController@show',
                'Operations\\PurchaseOrderController@receive',
                'Operations\\PurchaseOrderController@show',
                'Operations\\PurchaseOrderController@index',
            ],
        ],
        'qa_analyst' => [
            'title' => 'QA Analyst',
            'menus' => ['Dashboard', 'Inventory'],
            'permission_prefixes' => [
                'Operations\\LotController@index',
                'Operations\\LotController@show',
                'Operations\\StockBalanceController@',
                'Operations\\RecallController@',
            ],
        ],
        'qa_approver' => [
            'title' => 'QA Approver',
            'menus' => ['Dashboard', 'Inventory'],
            'permission_prefixes' => [
                'Operations\\LotController@',
                'Operations\\StockBalanceController@',
                'Operations\\RecallController@',
            ],
        ],
        'sales' => [
            'title' => 'Sales',
            'menus' => ['Dashboard', 'Master data', 'Website'],
            'permission_prefixes' => [
                'Operations\\PartnerController@',
                'Operations\\ItemController@index',
            ],
        ],
        'finance' => [
            'title' => 'Finance',
            'menus' => ['Dashboard', 'Procurement'],
            'permission_prefixes' => [
                'Operations\\PurchaseOrderController@index',
                'Operations\\PurchaseOrderController@show',
                'Operations\\PartnerController@index',
            ],
        ],
        'auditor' => [
            'title' => 'Auditor',
            'menus' => ['Dashboard', 'Master data', 'Procurement', 'Inventory'],
            'permission_prefixes' => [
                'Operations\\ItemController@index',
                'Operations\\PartnerController@index',
                'Operations\\PurchaseOrderController@index',
                'Operations\\PurchaseOrderController@show',
                'Operations\\StockBalanceController@index',
                'Operations\\LotController@index',
                'Operations\\LotController@show',
                'Operations\\RecallController@',
            ],
        ],
    ];

    public function run(): void
    {
        $allMenus = Menu::query()->get()->keyBy('title');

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

            // Also attach child menus under those parents when titles match loosely.
            $extra = Menu::query()
                ->whereIn('title', ['Items', 'Partners', 'Purchase orders', 'Stock balances', 'Lots', 'Recall trace'])
                ->pluck('id')
                ->all();

            if (in_array($slug, ['procurement', 'auditor', 'sales'], true)) {
                $menuIds = array_values(array_unique(array_merge($menuIds, $extra)));
            }
            if (in_array($slug, ['warehouse', 'qa_analyst', 'qa_approver'], true)) {
                $inventoryChildren = Menu::query()
                    ->whereIn('title', ['Stock balances', 'Lots', 'Recall trace'])
                    ->pluck('id')
                    ->all();
                $menuIds = array_values(array_unique(array_merge($menuIds, $inventoryChildren)));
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
