<?php

namespace App\Http\Controllers\Operations;

use App\Http\Controllers\Controller;
use App\Models\BusinessConfiguration;
use App\Models\ErpNotification;
use App\Models\Item;
use App\Models\Lot;
use App\Models\Partner;
use App\Models\PurchaseOrder;
use App\Models\SalesOrder;
use App\Models\Warehouse;
use App\Models\WorkOrder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Spatie\Activitylog\Models\Activity;

class ErpAdminController extends Controller
{
    public function businessSettings()
    {
        $warehouses = Warehouse::query()->where('is_active', true)->orderBy('name')->get();
        $config = [
            'business_name' => BusinessConfiguration::getValue('business_name', config('vita.brand', 'Vita-Origin')),
            'currency' => BusinessConfiguration::getValue('currency', config('vita.default_currency', 'BDT')),
            'timezone' => BusinessConfiguration::getValue('timezone', config('app.timezone', 'Asia/Dhaka')),
            'financial_year' => BusinessConfiguration::getValue('financial_year', 'July – June'),
            'order_prefix' => BusinessConfiguration::getValue('order_prefix', 'SO'),
            'invoice_prefix' => BusinessConfiguration::getValue('invoice_prefix', 'INV'),
            'po_prefix' => BusinessConfiguration::getValue('po_prefix', 'PO'),
            'batch_prefix' => BusinessConfiguration::getValue('batch_prefix', 'LOT'),
            'default_delivery_charge' => BusinessConfiguration::getValue('default_delivery_charge', 80),
            'dealer_min_order_qty' => BusinessConfiguration::getValue('dealer_min_order_qty', 24),
            'distributor_min_order_qty' => BusinessConfiguration::getValue('distributor_min_order_qty', 120),
            'default_dealer_credit_limit' => BusinessConfiguration::getValue('default_dealer_credit_limit', 150000),
            'default_distributor_credit_limit' => BusinessConfiguration::getValue('default_distributor_credit_limit', 500000),
            'expiry_alert_days' => BusinessConfiguration::getValue('expiry_alert_days', 30),
            'stock_reservation_hours' => BusinessConfiguration::getValue('stock_reservation_hours', 48),
            'opening_cash' => BusinessConfiguration::getValue('opening_cash', 0),
            'default_warehouse_id' => BusinessConfiguration::getValue('default_warehouse_id', $warehouses->first()?->id),
        ];

        return view('operations.erp.admin.business-settings', compact('config', 'warehouses'));
    }

    public function updateBusinessSettings(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'business_name' => ['required', 'string', 'max:150'],
            'currency' => ['required', 'string', 'size:3'],
            'timezone' => ['required', 'string', 'max:64'],
            'financial_year' => ['required', 'string', 'max:100'],
            'order_prefix' => ['required', 'string', 'max:16'],
            'invoice_prefix' => ['required', 'string', 'max:16'],
            'po_prefix' => ['required', 'string', 'max:16'],
            'batch_prefix' => ['required', 'string', 'max:16'],
            'default_delivery_charge' => ['required', 'numeric', 'min:0'],
            'dealer_min_order_qty' => ['required', 'integer', 'min:1'],
            'distributor_min_order_qty' => ['required', 'integer', 'min:1'],
            'default_dealer_credit_limit' => ['required', 'numeric', 'min:0'],
            'default_distributor_credit_limit' => ['required', 'numeric', 'min:0'],
            'expiry_alert_days' => ['required', 'integer', 'min:1'],
            'stock_reservation_hours' => ['required', 'integer', 'min:1'],
            'opening_cash' => ['nullable', 'numeric', 'min:0'],
            'default_warehouse_id' => ['nullable', 'exists:warehouses,id'],
        ]);

        foreach ($data as $key => $value) {
            BusinessConfiguration::setValue('erp', $key, $value, $request->user()->id);
        }
        flash()->success('Business configuration settings saved.');

        return back();
    }

    public function notificationSettings()
    {
        $notifications = ErpNotification::query()->latest()->paginate(25);
        $prefs = BusinessConfiguration::getValue('notification_preferences', [
            'new_orders' => true,
            'dealership_applications' => true,
            'low_inventory' => true,
            'near_expiry' => true,
            'qc_failures' => true,
            'outstanding_payments' => true,
        ]);

        return view('operations.erp.admin.notifications', compact('notifications', 'prefs'));
    }

    public function updateNotificationSettings(Request $request): RedirectResponse
    {
        $prefs = [
            'new_orders' => $request->boolean('new_orders'),
            'dealership_applications' => $request->boolean('dealership_applications'),
            'low_inventory' => $request->boolean('low_inventory'),
            'near_expiry' => $request->boolean('near_expiry'),
            'qc_failures' => $request->boolean('qc_failures'),
            'outstanding_payments' => $request->boolean('outstanding_payments'),
        ];
        BusinessConfiguration::setValue('notifications', 'notification_preferences', $prefs, $request->user()->id);

        if ($request->boolean('mark_all_read')) {
            ErpNotification::query()->where('is_read', false)->update(['is_read' => true, 'read_at' => now()]);
        }
        flash()->success('Notification preferences updated.');

        return back();
    }

    public function auditLogs(Request $request)
    {
        $query = Activity::query()->latest();
        if ($request->filled('q')) {
            $term = '%' . $request->string('q') . '%';
            $query->where(fn ($q) => $q->where('description', 'like', $term)->orWhere('log_name', 'like', $term));
        }
        $logs = $query->paginate(30)->withQueryString();

        return view('operations.erp.admin.audit-logs', compact('logs'));
    }

    public function globalSearch(Request $request)
    {
        $q = trim((string) $request->input('q'));
        $term = '%' . $q . '%';
        $orders = $q !== '' ? SalesOrder::query()->where('number', 'like', $term)->orWhere('customer_name', 'like', $term)->limit(10)->get() : collect();
        $items = $q !== '' ? Item::query()->where('sku', 'like', $term)->orWhere('name', 'like', $term)->limit(10)->get() : collect();
        $lots = $q !== '' ? Lot::query()->with('item')->where('lot_number', 'like', $term)->limit(10)->get() : collect();
        $partners = $q !== '' ? Partner::query()->where('name', 'like', $term)->orWhere('code', 'like', $term)->limit(10)->get() : collect();
        $purchaseOrders = $q !== '' ? PurchaseOrder::query()->where('number', 'like', $term)->limit(10)->get() : collect();
        $workOrders = $q !== '' ? WorkOrder::query()->where('number', 'like', $term)->limit(10)->get() : collect();

        return view('operations.erp.admin.search', compact('q', 'orders', 'items', 'lots', 'partners', 'purchaseOrders', 'workOrders'));
    }
}
