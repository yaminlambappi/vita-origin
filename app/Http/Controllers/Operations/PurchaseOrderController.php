<?php

namespace App\Http\Controllers\Operations;

use App\Domain\Procurement\PurchaseOrderService;
use App\Http\Controllers\Controller;
use App\Models\Item;
use App\Models\Organization;
use App\Models\Partner;
use App\Models\PurchaseOrder;
use App\Models\Site;
use App\Models\UnitOfMeasure;
use App\Models\Warehouse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Throwable;
use Yajra\DataTables\Facades\DataTables;

class PurchaseOrderController extends Controller
{
    public function __construct(private readonly PurchaseOrderService $procurement) {}

    public function index(Request $request)
    {
        if ($request->wantsJson()) {
            return DataTables::eloquent(PurchaseOrder::query()->with(['supplier:id,name', 'site:id,name']))
                ->addColumn('document', fn (PurchaseOrder $po) => '<a href="' . route('purchase-orders.show', $po) . '" class="fw-bold text-gray-900 text-hover-primary">' . e($po->number) . '</a>')
                ->addColumn('supplier_name', fn (PurchaseOrder $po) => e($po->supplier?->name))
                ->addColumn('status_badge', fn (PurchaseOrder $po) => $po->statusBadge())
                ->addColumn('ordered', fn (PurchaseOrder $po) => e(optional($po->order_date)->format('d M Y')))
                ->rawColumns(['document', 'status_badge'])
                ->make(true);
        }

        return view('operations.purchase-orders.index');
    }

    public function create()
    {
        return view('operations.purchase-orders.form', [
            'organizations' => Organization::query()->where('is_active', true)->orderBy('name')->get(),
            'sites' => Site::query()->where('is_active', true)->orderBy('name')->get(),
            'suppliers' => Partner::query()->suppliers()->where('is_active', true)->orderBy('name')->get(),
            'items' => Item::query()->where('is_purchasable', true)->where('is_active', true)->orderBy('name')->get(),
            'uoms' => UnitOfMeasure::query()->where('is_active', true)->orderBy('code')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'organization_id' => ['required', 'exists:organizations,id'],
            'site_id' => ['required', 'exists:sites,id'],
            'supplier_id' => ['required', 'exists:partners,id'],
            'order_date' => ['required', 'date'],
            'expected_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string'],
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.item_id' => ['required', 'exists:items,id'],
            'lines.*.uom_id' => ['required', 'exists:units_of_measure,id'],
            'lines.*.qty_ordered' => ['required', 'numeric', 'gt:0'],
            'lines.*.unit_price' => ['nullable', 'numeric', 'min:0'],
        ]);

        $po = $this->procurement->createDraft($data + [
            'requested_by' => $request->user()->id,
        ]);

        flash()->success('Purchase order ' . $po->number . ' created as draft.');

        return redirect()->route('purchase-orders.show', $po);
    }

    public function show(PurchaseOrder $purchase_order)
    {
        $purchase_order->load(['lines.item', 'lines.uom', 'supplier', 'site', 'receipts']);

        return view('operations.purchase-orders.show', [
            'purchaseOrder' => $purchase_order,
            'warehouses' => Warehouse::query()->where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function submit(PurchaseOrder $purchase_order): RedirectResponse
    {
        try {
            $this->procurement->submit($purchase_order);
            flash()->success('Purchase order submitted.');
        } catch (Throwable $e) {
            flash()->error($e->getMessage());
        }

        return back();
    }

    public function approve(PurchaseOrder $purchase_order, Request $request): RedirectResponse
    {
        try {
            $this->procurement->approve($purchase_order, $request->user()->id);
            flash()->success('Purchase order approved.');
        } catch (Throwable $e) {
            flash()->error($e->getMessage());
        }

        return back();
    }

    public function receive(Request $request, PurchaseOrder $purchase_order): RedirectResponse
    {
        $data = $request->validate([
            'warehouse_id' => ['required', 'exists:warehouses,id'],
            'supplier_reference' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string'],
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.purchase_order_line_id' => ['required', Rule::exists('purchase_order_lines', 'id')->where('purchase_order_id', $purchase_order->id)],
            'lines.*.qty_received' => ['required', 'numeric', 'gt:0'],
            'lines.*.lot_number' => ['nullable', 'string', 'max:64'],
        ]);

        try {
            $receipt = $this->procurement->receive($purchase_order, $data + [
                'received_by' => $request->user()->id,
            ]);
            flash()->success('Goods receipt ' . $receipt->number . ' posted into quarantine.');
        } catch (Throwable $e) {
            flash()->error($e->getMessage());
        }

        return back();
    }
}
