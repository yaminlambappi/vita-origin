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
        $is_admin_user = $user->is_superuser || session('role')?->slug === 'admin';

        $openPoStatuses = ['draft', 'submitted', 'approved', 'partially_received'];
        $quarantineLots = Lot::query()->where('status', 'quarantine')->count();
        $stockOnHand = (float) StockBalance::query()->sum('on_hand');

        $stats = [
            'total_users' => User::staff()->count(),
            'active_users' => User::staff()->active()->count(),
            'items' => Item::query()->where('is_active', true)->count(),
            'suppliers' => Partner::query()->suppliers()->where('is_active', true)->count(),
            'open_purchase_orders' => PurchaseOrder::query()->whereIn('status', $openPoStatuses)->count(),
            'quarantine_lots' => $quarantineLots,
            'stock_on_hand' => $stockOnHand,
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
