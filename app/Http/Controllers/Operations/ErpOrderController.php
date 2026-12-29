<?php

namespace App\Http\Controllers\Operations;

use App\Domain\Sales\SalesOrderService;
use App\Domain\Shared\DocumentNumberGenerator;
use App\Http\Controllers\Controller;
use App\Models\DealershipApplication;
use App\Models\DeliveryZone;
use App\Models\Item;
use App\Models\Lot;
use App\Models\Organization;
use App\Models\Partner;
use App\Models\PaymentTransaction;
use App\Models\SalesInvoice;
use App\Models\SalesOrder;
use App\Models\SalesOrderLine;
use App\Models\SalesReturn;
use App\Models\Site;
use App\Models\Warehouse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

class ErpOrderController extends Controller
{
    public function __construct(
        private readonly SalesOrderService $salesOrders,
        private readonly DocumentNumberGenerator $numbers,
    ) {}

    public function index(Request $request)
    {
        return $this->renderOrders($request, null, 'All Orders');
    }

    public function customerOrders(Request $request)
    {
        return $this->renderOrders($request, ['direct', 'customer_web', 'manual'], 'Customer Orders');
    }

    public function dealerOrders(Request $request)
    {
        return $this->renderOrders($request, ['dealer', 'wholesale'], 'Dealer Orders');
    }

    public function distributorOrders(Request $request)
    {
        return $this->renderOrders($request, ['distributor'], 'Distributor Orders');
    }

    private function renderOrders(Request $request, ?array $channels, string $heading)
    {
        $query = SalesOrder::query()->with(['customer', 'warehouse', 'lines.item'])->latest();
        if ($channels !== null) {
            $query->whereIn('order_channel', $channels);
        }
        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }
        if ($request->filled('payment_status')) {
            $query->where('payment_status', $request->string('payment_status'));
        }
        if ($request->filled('q')) {
            $term = '%' . $request->string('q') . '%';
            $query->where(fn ($q) => $q->where('number', 'like', $term)->orWhere('customer_name', 'like', $term));
        }

        $orders = $query->paginate(20)->withQueryString();
        $warehouses = Warehouse::query()->where('is_active', true)->orderBy('name')->get();

        return view('operations.erp.orders.index', compact('orders', 'heading', 'warehouses'));
    }

    public function create()
    {
        $partners = Partner::query()->whereIn('partner_type', ['customer', 'dealer', 'distributor'])->where('is_active', true)->orderBy('name')->get();
        $items = Item::query()->where('is_sellable', true)->where('is_active', true)->orderBy('name')->get();
        $warehouses = Warehouse::query()->where('is_active', true)->orderBy('name')->get();
        $zones = DeliveryZone::query()->where('is_active', true)->orderBy('name')->get();

        return view('operations.erp.orders.create', compact('partners', 'items', 'warehouses', 'zones'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'customer_id' => ['required', 'exists:partners,id'],
            'warehouse_id' => ['required', 'exists:warehouses,id'],
            'order_channel' => ['nullable', 'in:direct,customer_web,dealer,distributor,wholesale,manual'],
            'payment_method' => ['required', 'string', 'max:64'],
            'delivery_zone_id' => ['nullable', 'exists:delivery_zones,id'],
            'delivery_address' => ['nullable', 'string', 'max:1000'],
            'discount_total' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string'],
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.item_id' => ['required', 'exists:items,id'],
            'lines.*.qty_ordered' => ['required', 'numeric', 'gt:0'],
            'lines.*.unit_price' => ['nullable', 'numeric', 'min:0'],
        ]);

        $partner = Partner::query()->findOrFail($data['customer_id']);
        $org = Organization::query()->first() ?? Organization::query()->create(['code' => 'VITA', 'name' => 'Vita-Origin']);
        $site = Site::query()->where('organization_id', $org->id)->first() ?? Site::query()->create(['organization_id' => $org->id, 'code' => 'MAIN', 'name' => 'Main Site']);

        $order = DB::transaction(function () use ($data, $partner, $org, $site, $request) {
            $subtotal = 0.0;
            $linesPayload = [];
            foreach ($data['lines'] as $l) {
                $item = Item::query()->findOrFail($l['item_id']);
                $price = isset($l['unit_price']) && $l['unit_price'] !== ''
                    ? (float) $l['unit_price']
                    : match ($partner->partner_type) {
                        'distributor' => (float) ($item->distributor_price ?: $item->retail_price),
                        'dealer' => (float) ($item->wholesale_price ?: $item->retail_price),
                        default => (float) ($item->retail_price ?: 20),
                    };
                $qty = (float) $l['qty_ordered'];
                $lineTotal = round($qty * $price, 2);
                $subtotal += $lineTotal;
                $linesPayload[] = compact('item', 'qty', 'price', 'lineTotal');
            }

            $discount = (float) ($data['discount_total'] ?? 0);
            $grand = max(0, round($subtotal - $discount, 2));

            $so = SalesOrder::query()->create([
                'number' => $this->numbers->next('sales_order', 'SO'),
                'organization_id' => $org->id,
                'site_id' => $site->id,
                'warehouse_id' => $data['warehouse_id'],
                'delivery_zone_id' => $data['delivery_zone_id'] ?? null,
                'customer_id' => $partner->id,
                'order_channel' => $data['order_channel'] ?? (in_array($partner->partner_type, ['dealer', 'distributor'], true) ? $partner->partner_type : 'direct'),
                'status' => 'pending',
                'payment_status' => 'unpaid',
                'payment_method' => $data['payment_method'],
                'customer_name' => $partner->name,
                'customer_email' => $partner->email,
                'customer_phone' => $partner->phone,
                'delivery_address' => $data['delivery_address'] ?: $partner->address,
                'currency_code' => $partner->currency_code ?: 'BDT',
                'subtotal' => number_format($subtotal, 2, '.', ''),
                'discount_total' => number_format($discount, 2, '.', ''),
                'grand_total' => number_format($grand, 2, '.', ''),
                'order_date' => now()->toDateString(),
                'created_by' => $request->user()->id,
                'tracking_token' => Str::random(40),
                'notes' => $data['notes'] ?? null,
            ]);

            foreach ($linesPayload as $i => $lp) {
                SalesOrderLine::query()->create([
                    'sales_order_id' => $so->id,
                    'item_id' => $lp['item']->id,
                    'uom_id' => $lp['item']->base_uom_id,
                    'line_no' => $i + 1,
                    'item_name' => $lp['item']->name,
                    'sku_snapshot' => $lp['item']->sku,
                    'qty_ordered' => number_format($lp['qty'], 6, '.', ''),
                    'unit_price' => number_format($lp['price'], 6, '.', ''),
                    'unit_cost_snapshot' => (float) ($lp['item']->cost_price ?? 0) > 0 ? number_format((float) $lp['item']->cost_price, 4, '.', '') : null,
                    'line_total' => number_format($lp['lineTotal'], 2, '.', ''),
                ]);
            }

            return $so;
        });

        flash()->success("Order {$order->number} created.");

        return redirect()->route('erp.orders.show', $order);
    }

    public function show(SalesOrder $order)
    {
        $order->load(['customer', 'warehouse', 'deliveryZone', 'lines.item', 'shipments.lines.lot', 'invoices', 'payments', 'returns.lines']);
        $warehouses = Warehouse::query()->where('is_active', true)->orderBy('name')->get();
        $lotsByItem = Lot::query()
            ->whereIn('item_id', $order->lines->pluck('item_id'))
            ->where('status', 'released')
            ->get()
            ->groupBy('item_id');

        return view('operations.erp.orders.show', compact('order', 'warehouses', 'lotsByItem'));
    }

    public function confirm(Request $request, SalesOrder $order): RedirectResponse
    {
        $warehouseId = (int) ($request->input('warehouse_id') ?: $order->warehouse_id ?: Warehouse::query()->where('code', 'FG')->value('id'));
        try {
            $this->salesOrders->confirmAndReserve($order, $warehouseId, $request->user()->id);
            flash()->success("Order {$order->number} confirmed and FEFO stock reserved.");
        } catch (Throwable $e) {
            flash()->error($e->getMessage());
        }

        return back();
    }

    public function cancel(Request $request, SalesOrder $order): RedirectResponse
    {
        try {
            $this->salesOrders->cancel($order, $request->user()->id, $request->input('reason'));
            flash()->success("Order {$order->number} cancelled and reserved stock released.");
        } catch (Throwable $e) {
            flash()->error($e->getMessage());
        }

        return back();
    }

    public function dispatchOrder(Request $request, SalesOrder $order): RedirectResponse
    {
        $data = $request->validate([
            'warehouse_id' => ['required', 'exists:warehouses,id'],
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.sales_order_line_id' => ['required', 'exists:sales_order_lines,id'],
            'lines.*.lot_id' => ['required', 'exists:lots,id'],
            'lines.*.quantity' => ['required', 'numeric', 'gt:0'],
        ]);

        try {
            $shipment = $this->salesOrders->dispatch($order, $data + ['dispatched_by' => $request->user()->id]);
            flash()->success("Shipment {$shipment->number} dispatched and stock deducted.");
        } catch (Throwable $e) {
            flash()->error($e->getMessage());
        }

        return back();
    }

    public function generateInvoice(Request $request, SalesOrder $order): RedirectResponse
    {
        try {
            $inv = $this->salesOrders->invoice($order, $request->user()->id);
            flash()->success("Invoice {$inv->number} generated.");
        } catch (Throwable $e) {
            flash()->error($e->getMessage());
        }

        return back();
    }

    public function recordPayment(Request $request, SalesOrder $order): RedirectResponse
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'gt:0'],
            'payment_method' => ['required', 'string', 'max:64'],
            'reference_number' => ['nullable', 'string', 'max:120'],
            'payment_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string'],
        ]);

        try {
            $pay = $this->salesOrders->recordPayment($order, $data + ['recorded_by' => $request->user()->id]);
            flash()->success("Payment {$pay->number} recorded.");
        } catch (Throwable $e) {
            flash()->error($e->getMessage());
        }

        return back();
    }

    public function processReturn(Request $request, SalesOrder $order): RedirectResponse
    {
        $data = $request->validate([
            'warehouse_id' => ['required', 'exists:warehouses,id'],
            'resolution_type' => ['required', 'in:credit_note,refund,replacement'],
            'reason' => ['required', 'string', 'max:1000'],
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.sales_order_line_id' => ['nullable', 'exists:sales_order_lines,id'],
            'lines.*.item_id' => ['required', 'exists:items,id'],
            'lines.*.lot_id' => ['nullable', 'exists:lots,id'],
            'lines.*.qty_returned' => ['required', 'numeric', 'gt:0'],
            'lines.*.condition' => ['required', 'in:good,damaged,expired'],
        ]);

        try {
            $ret = $this->salesOrders->processReturn($order, $data + ['user_id' => $request->user()->id]);
            flash()->success("Sales return {$ret->number} processed.");
        } catch (Throwable $e) {
            flash()->error($e->getMessage());
        }

        return back();
    }

    public function dealershipApplications(Request $request)
    {
        $query = DealershipApplication::query()->with(['partner', 'reviewer'])->latest();
        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }
        $applications = $query->paginate(20)->withQueryString();

        return view('operations.erp.orders.dealership-applications', compact('applications'));
    }

    public function reviewApplication(Request $request, DealershipApplication $application): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', 'in:submitted,under_review,additional_info_required,approved,rejected,withdrawn'],
            'assigned_territory' => ['nullable', 'string', 'max:150'],
            'approved_credit_limit' => ['nullable', 'numeric', 'min:0'],
            'approved_payment_terms' => ['nullable', 'string', 'max:120'],
            'internal_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        DB::transaction(function () use ($data, $application, $request) {
            $application->fill($data + [
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
            ]);

            if ($data['status'] === 'approved' && ! $application->partner_id) {
                $type = $application->applicant_type === 'distributor' ? 'distributor' : 'dealer';
                $prefix = $type === 'distributor' ? 'DST' : 'DLR';
                $partner = Partner::query()->create([
                    'code' => $this->numbers->next($type . '_partner', $prefix),
                    'name' => $application->business_name,
                    'contact_person' => $application->applicant_name,
                    'partner_type' => $type,
                    'email' => $application->email,
                    'phone' => $application->contact_number,
                    'address' => $application->business_address,
                    'city' => $application->city,
                    'territory' => ($data['assigned_territory'] ?? null) ?: $application->preferred_territory,
                    'distribution_capacity' => $application->distribution_capacity,
                    'credit_limit' => $data['approved_credit_limit'] ?? 100000.00,
                    'payment_terms' => $data['approved_payment_terms'] ?? 'Net 15',
                    'price_tier' => $type === 'distributor' ? 'distributor' : 'wholesale',
                    'currency_code' => 'BDT',
                    'is_approved' => true,
                    'is_active' => true,
                    'status' => 'active',
                ]);
                $application->partner_id = $partner->id;

                $activationToken = Str::random(40);
                \App\Models\BusinessConfiguration::setValue('dealer_activations', 'dealer_activation_' . $activationToken, [
                    'partner_id' => $partner->id,
                    'application_id' => $application->id,
                    'email' => $partner->email,
                    'activation_url' => url('/dealer/activate/' . $activationToken),
                ], $request->user()->id);
                \App\Models\BusinessConfiguration::setValue('dealer_activations', 'partner_activation_token_' . $partner->id, $activationToken, $request->user()->id);
            }

            $application->save();
        });

        flash()->success("Application {$application->reference} updated to {$data['status']}.");

        return back();
    }

    public function customers()
    {
        $customers = Partner::query()->where('partner_type', 'customer')->withCount('salesOrders')->latest()->paginate(20);

        return view('operations.erp.orders.customers', compact('customers'));
    }

    public function invoices()
    {
        $invoices = SalesInvoice::query()->with(['salesOrder', 'customer'])->latest()->paginate(20);

        return view('operations.erp.orders.invoices', compact('invoices'));
    }

    public function payments()
    {
        $payments = PaymentTransaction::query()->with(['partner', 'salesOrder', 'salesInvoice'])->latest()->paginate(20);

        return view('operations.erp.orders.payments', compact('payments'));
    }

    public function returns()
    {
        $returns = SalesReturn::query()->with(['salesOrder', 'customer', 'warehouse', 'lines.item'])->latest()->paginate(20);

        return view('operations.erp.orders.returns', compact('returns'));
    }
}
