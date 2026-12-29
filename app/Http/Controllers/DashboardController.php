<?php

namespace App\Http\Controllers;

use App\Models\ContactEnquiry;
use App\Models\Item;
use App\Models\Lot;
use App\Models\Partner;
use App\Models\PurchaseOrder;
use App\Models\Role;
use App\Models\StockBalance;
use App\Models\User;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = auth()->user();
        $roleSlug = session('role')?->slug ?? (($user->getAttributes()['primary_role_id'] ?? null) ? $user->role?->slug : null);
        if (! $user->is_superuser && ! $user->can_access_admin_panel && (in_array($roleSlug, ['customer', 'dealer', 'distributor'], true) || Partner::query()->where('user_id', $user->id)->exists())) {
            abort(403, 'External customer, dealer, and distributor accounts cannot access the internal administration dashboard.');
        }

        $is_admin_user = $user->is_superuser || $roleSlug === 'admin';

        $openPoStatuses = ['draft', 'submitted', 'approved', 'partially_received'];
        $quarantineLots = Lot::query()->where('status', 'quarantine')->count();
        $stockOnHand = (float) StockBalance::query()->sum('on_hand');
        $allItems = Item::query()->with('balances')->where('is_active', true)->get();

        $lowStockProducts = 0;
        $outOfStockProducts = 0;
        $rawMaterialShortages = 0;
        foreach ($allItems as $it) {
            $avail = $it->balances->where('stock_status', 'released')->sum(fn ($b) => (float) $b->on_hand - (float) $b->reserved);
            if ($it->item_type === 'finished') {
                if ($avail <= 0) {
                    $outOfStockProducts++;
                }
                if ($it->reorder_point !== null && $avail <= (float) $it->reorder_point) {
                    $lowStockProducts++;
                }
            } elseif (in_array($it->item_type, ['ingredient', 'packaging'], true) && $it->reorder_point !== null && $avail <= (float) $it->reorder_point) {
                $rawMaterialShortages++;
            }
        }

        $fin = app(\App\Domain\Finance\FinancialReconciliationService::class)->reconcileFinancials(
            $request->input('from_date'),
            $request->input('to_date')
        );
        $inv = app(\App\Domain\Finance\FinancialReconciliationService::class)->reconcileInventory();

        $retailOrdersQ = \App\Models\SalesOrder::query()->whereIn('order_channel', ['customer_web', 'customer', 'direct'])->whereNotIn('status', ['cancelled', 'draft']);
        $wholesaleOrdersQ = \App\Models\SalesOrder::query()->whereIn('order_channel', ['dealer', 'distributor', 'manual_wholesale'])->whereNotIn('status', ['cancelled', 'draft']);
        $retailCount = (clone $retailOrdersQ)->count();
        $wholesaleCount = (clone $wholesaleOrdersQ)->count();
        $retailRev = (float) (clone $retailOrdersQ)->sum('grand_total');
        $wholesaleRev = (float) (clone $wholesaleOrdersQ)->sum('grand_total');

        $stats = [
            'total_users' => User::staff()->count(),
            'active_users' => User::staff()->active()->count(),
            'items' => $allItems->count(),
            'active_products' => $allItems->where('item_type', 'finished')->count(),
            'suppliers' => Partner::query()->suppliers()->where('is_active', true)->count(),
            'open_purchase_orders' => PurchaseOrder::query()->whereIn('status', $openPoStatuses)->count(),
            'quarantine_lots' => $quarantineLots,
            'stock_on_hand' => $stockOnHand,
            'inventory_valuation' => $inv['inventory_valuation'],
            'finished_goods_stock' => (float) StockBalance::query()->whereHas('item', fn ($q) => $q->where('item_type', 'finished'))->where('stock_status', 'released')->sum('on_hand'),
            'low_stock_products' => $lowStockProducts,
            'out_of_stock_products' => $outOfStockProducts,
            'raw_materials_replenish' => $rawMaterialShortages,
            'today_orders' => \App\Models\SalesOrder::query()->whereDate('order_date', now()->toDateString())->count(),
            'pending_orders' => \App\Models\SalesOrder::query()->whereIn('status', ['pending', 'draft'])->count(),
            'confirmed_orders' => \App\Models\SalesOrder::query()->where('status', 'confirmed')->count(),
            'b2c_orders_count' => $retailCount,
            'dealer_orders_count' => \App\Models\SalesOrder::query()->where('order_channel', 'dealer')->whereNotIn('status', ['cancelled', 'draft'])->count(),
            'distributor_orders_count' => \App\Models\SalesOrder::query()->where('order_channel', 'distributor')->whereNotIn('status', ['cancelled', 'draft'])->count(),
            'retail_sales_revenue' => $retailRev,
            'wholesale_sales_revenue' => $wholesaleRev,
            'retail_aov' => $retailCount > 0 ? round($retailRev / $retailCount, 2) : 0.0,
            'wholesale_aov' => $wholesaleCount > 0 ? round($wholesaleRev / $wholesaleCount, 2) : 0.0,
            'today_sales' => (float) \App\Models\SalesOrder::query()->whereDate('order_date', now()->toDateString())->whereNotIn('status', ['cancelled', 'draft'])->sum('grand_total'),
            'monthly_sales' => $fin['net_sales_revenue'],
            'outstanding_payments' => $fin['receivables'],
            'active_production_batches' => \App\Models\WorkOrder::query()->whereIn('status', ['approved', 'released', 'in_progress'])->count(),
            'pending_deliveries' => \App\Models\Shipment::query()->whereIn('delivery_status', ['pending_dispatch', 'dispatched', 'in_transit', 'out_for_delivery'])->count(),
            'active_dealers' => Partner::query()->where('partner_type', 'dealer')->where('is_active', true)->count(),
            'active_distributors' => Partner::query()->where('partner_type', 'distributor')->where('is_active', true)->count(),
            'pending_dealership_apps' => \App\Models\DealershipApplication::query()->whereIn('status', ['submitted', 'under_review'])->count(),
            'monthly_expenses' => $fin['operating_expenses'],
            'estimated_gross_profit' => $fin['gross_profit'],
            'estimated_operating_profit' => $fin['operating_profit'],
            'new_enquiries' => ContactEnquiry::where('status', 'new')->count(),
        ];

        if ($is_admin_user) {
            $stats['inactive_users'] = $stats['total_users'] - $stats['active_users'];
            $stats['roles'] = Role::active()->count();
        }

        $recentOrders = PurchaseOrder::query()
            ->with('supplier:id,name')
            ->latest()
            ->limit(8)
            ->get();

        return view('dashboard.index', compact('stats', 'is_admin_user', 'recentOrders'));
    }
}
