<?php

namespace App\Http\Controllers\Operations;

use App\Http\Controllers\Controller;
use App\Models\Item;
use App\Models\ItemCategory;
use App\Models\Lot;
use App\Models\OperationalExpense;
use App\Models\Partner;
use App\Models\PurchaseOrder;
use App\Models\SalesInvoice;
use App\Models\SalesOrder;
use App\Models\Shipment;
use App\Models\StockBalance;
use App\Models\StockMovement;
use App\Models\Warehouse;
use App\Models\WorkOrder;
use App\Models\WorkOrderIssue;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ErpReportController extends Controller
{
    public function summary(Request $request)
    {
        return $this->renderReport($request, 'summary', '01 · Business Performance Summary');
    }

    public function sales(Request $request)
    {
        return $this->renderReport($request, 'sales', '02 · Sales Report');
    }

    public function orders(Request $request)
    {
        return $this->renderReport($request, 'orders', '03 · Order Report');
    }

    public function stock(Request $request)
    {
        return $this->renderReport($request, 'stock', '04 · Finished Goods & Warehouse Stock Report');
    }

    public function stockMovements(Request $request)
    {
        return $this->renderReport($request, 'stock_movements', '05 · Stock Movement Report');
    }

    public function delivery(Request $request)
    {
        return $this->renderReport($request, 'delivery', '09 · Delivery Report');
    }

    public function dealers(Request $request)
    {
        return $this->renderReport($request, 'dealers', '10 · Dealer Performance Report');
    }

    public function distributors(Request $request)
    {
        return $this->renderReport($request, 'distributors', '11 · Distributor Performance Report');
    }

    public function suppliers(Request $request)
    {
        return $this->renderReport($request, 'suppliers', '12 · Supplier Performance Report');
    }

    public function rawMaterials(Request $request)
    {
        return $this->renderReport($request, 'raw_materials', '13 & 14 · Raw Material Stock & Consumption Report');
    }

    public function procurement(Request $request)
    {
        return $this->renderReport($request, 'procurement', '15 · Procurement Report');
    }

    public function production(Request $request)
    {
        return $this->renderReport($request, 'production', '16 & 17 · Production Output & Efficiency Report');
    }

    public function expiryWastage(Request $request)
    {
        return $this->renderReport($request, 'expiry_wastage', '08 & 18 · Batch, Expiry & Wastage Report');
    }

    public function costs(Request $request)
    {
        return $this->renderReport($request, 'costs', '19, 20 & 21 · Production Costs, Expenses & Outstanding Payments Report');
    }

    public function profitability(Request $request)
    {
        return $this->renderReport($request, 'profitability', '22 · Profitability Report');
    }

    public const REPORT_CATALOG = [
        'summary' => '01 · Business Performance Summary',
        'sales' => '02 · Sales Report',
        'orders' => '03 · Order Report',
        'stock' => '04 · Finished Goods Stock Report',
        'stock_movements' => '05 · Stock Movement Report',
        'warehouse_inventory' => '06 · Warehouse-Wise Inventory Report',
        'low_stock' => '07 · Low Stock Alert Report',
        'batch_expiry' => '08 · Batch & Expiry Report',
        'delivery' => '09 · Delivery Performance Report',
        'dealers' => '10 · Dealer Performance Report',
        'distributors' => '11 · Distributor Performance Report',
        'suppliers' => '12 · Supplier Performance Report',
        'raw_materials' => '13 · Raw Material Stock Report',
        'raw_material_consumption' => '14 · Raw Material Consumption Report',
        'procurement' => '15 · Procurement Report',
        'production' => '16 · Production Output Report',
        'production_efficiency' => '17 · Production Efficiency & Yield Report',
        'expiry_wastage' => '18 · Wastage & Rejection Report',
        'costs' => '19 · Production Cost Breakdown Report',
        'operational_expenses' => '20 · Operational Expenses Report',
        'outstanding_payments' => '21 · Outstanding Receivables & Payables Report',
        'profitability' => '22 · Gross & Operating Profitability Report',
    ];

    private function renderReport(Request $request, string $reportKey, string $title)
    {
        $subType = $request->input('sub_report', $reportKey);
        if (isset(self::REPORT_CATALOG[$subType])) {
            $title = self::REPORT_CATALOG[$subType];
        }
        $from = $request->input('from_date');
        $to = $request->input('to_date');
        $warehouseId = $request->filled('warehouse_id') ? $request->integer('warehouse_id') : null;
        $partnerId = $request->filled('partner_id') ? $request->integer('partner_id') : null;
        $itemId = $request->filled('item_id') ? $request->integer('item_id') : null;
        $status = $request->input('status');

        $report = $this->buildReportData($subType, $from, $to, $warehouseId, $partnerId, $itemId, $status);

        if ($request->filled('export')) {
            return $this->exportReport($request->string('export'), $title, $report);
        }

        $warehouses = Warehouse::query()->orderBy('name')->get();
        $partners = Partner::query()->orderBy('name')->get();
        $items = Item::query()->orderBy('name')->get();
        $categories = ItemCategory::query()->orderBy('name')->get();
        $reportCatalog = self::REPORT_CATALOG;

        return view('operations.erp.reports.show', compact(
            'reportKey', 'subType', 'title', 'report', 'warehouses', 'partners', 'items', 'categories', 'reportCatalog'
        ));
    }

    private function buildReportData(string $key, ?string $from, ?string $to, ?int $warehouseId, ?int $partnerId, ?int $itemId, ?string $status): array
    {
        $headers = [];
        $rows = [];
        $summary = [];

        if (in_array($key, ['sales', 'orders'], true)) {
            $q = SalesOrder::query()->with(['customer', 'warehouse', 'lines'])
                ->when($from, fn ($b) => $b->whereDate('order_date', '>=', $from))
                ->when($to, fn ($b) => $b->whereDate('order_date', '<=', $to))
                ->when($warehouseId, fn ($b) => $b->where('warehouse_id', $warehouseId))
                ->when($partnerId, fn ($b) => $b->where('customer_id', $partnerId))
                ->when($itemId, fn ($b) => $b->whereHas('lines', fn ($lq) => $lq->where('item_id', $itemId)))
                ->when($status, fn ($b) => $b->where('status', $status))
                ->latest('order_date')->get();
            $headers = ['Order #', 'Date', 'Customer / Partner', 'Channel', 'Status', 'Payment', 'Total (BDT)', 'Paid (BDT)'];
            foreach ($q as $o) {
                $rows[] = [$o->number, $o->order_date?->format('Y-m-d'), $o->customer?->name ?: $o->customer_name, $o->order_channel, $o->status, $o->payment_status, number_format((float) $o->grand_total, 2), number_format((float) $o->paid_total, 2)];
            }
            $summary = ['Total Orders' => $q->count(), 'Total Sales (BDT)' => number_format((float) $q->sum('grand_total'), 2), 'Collected (BDT)' => number_format((float) $q->sum('paid_total'), 2)];
        } elseif (in_array($key, ['stock', 'warehouse_inventory'], true)) {
            $q = StockBalance::query()->with(['item.baseUom', 'warehouse', 'lot'])
                ->when($warehouseId, fn ($b) => $b->where('warehouse_id', $warehouseId))
                ->when($itemId, fn ($b) => $b->where('item_id', $itemId))
                ->when($status, fn ($b) => $b->where('stock_status', $status))
                ->get();
            $headers = ['SKU', 'Item', 'Batch/Lot', 'Warehouse', 'Status', 'On Hand', 'Reserved', 'Available'];
            foreach ($q as $b) {
                $rows[] = [$b->item?->sku, $b->item?->name, $b->lot?->lot_number ?: '—', $b->warehouse?->code, $b->stock_status, number_format((float) $b->on_hand, 2), number_format((float) $b->reserved, 2), number_format((float) $b->on_hand - (float) $b->reserved, 2)];
            }
            $summary = ['Balance Rows' => $q->count(), 'Total On Hand' => number_format((float) $q->sum('on_hand'), 2), 'Total Reserved' => number_format((float) $q->sum('reserved'), 2)];
        } elseif ($key === 'stock_movements') {
            $q = StockMovement::query()->with(['item', 'lot', 'warehouse'])
                ->when($from, fn ($b) => $b->whereDate('occurred_at', '>=', $from))
                ->when($to, fn ($b) => $b->whereDate('occurred_at', '<=', $to))
                ->when($warehouseId, fn ($b) => $b->where('warehouse_id', $warehouseId))
                ->when($itemId, fn ($b) => $b->where('item_id', $itemId))
                ->when($status, fn ($b) => $b->where('stock_status', $status))
                ->latest('occurred_at')->limit(200)->get();
            $headers = ['Timestamp', 'Type', 'SKU', 'Lot', 'Warehouse', 'Status', 'Quantity', 'Reason'];
            foreach ($q as $m) {
                $rows[] = [$m->occurred_at?->format('Y-m-d H:i'), $m->movement_type, $m->item?->sku, $m->lot?->lot_number ?: '—', $m->warehouse?->code, $m->stock_status, number_format((float) $m->quantity, 2), $m->reason];
            }
            $summary = ['Movements' => $q->count(), 'Net Quantity Delta' => number_format((float) $q->sum('quantity'), 2)];
        } else {
            return $this->buildExtendedReportData($key, $from, $to, $warehouseId, $partnerId, $itemId, $status);
        }

        return compact('headers', 'rows', 'summary');
    }

    private function buildExtendedReportData(string $key, ?string $from, ?string $to, ?int $warehouseId, ?int $partnerId, ?int $itemId, ?string $status): array
    {
        $headers = [];
        $rows = [];
        $summary = [];

        if ($key === 'delivery') {
            $q = Shipment::query()->with(['salesOrder.customer', 'warehouse', 'deliveryPersonnel', 'deliveryZone'])
                ->when($from, fn ($b) => $b->whereDate('dispatched_at', '>=', $from))
                ->when($to, fn ($b) => $b->whereDate('dispatched_at', '<=', $to))
                ->when($warehouseId, fn ($b) => $b->where('warehouse_id', $warehouseId))
                ->when($partnerId, fn ($b) => $b->whereHas('salesOrder', fn ($sq) => $sq->where('customer_id', $partnerId)))
                ->when($status, fn ($b) => $b->where('delivery_status', $status))
                ->latest('dispatched_at')->get();
            $headers = ['Shipment #', 'Order #', 'Customer', 'Warehouse', 'Driver', 'Zone', 'Status', 'Dispatched At'];
            foreach ($q as $s) {
                $rows[] = [$s->number, $s->salesOrder?->number, $s->salesOrder?->customer?->name ?: $s->salesOrder?->customer_name, $s->warehouse?->code, $s->deliveryPersonnel?->name ?: '—', $s->deliveryZone?->name ?: '—', $s->delivery_status, $s->dispatched_at?->format('Y-m-d H:i')];
            }
            $summary = ['Total Shipments' => $q->count(), 'Delivered' => $q->where('delivery_status', 'delivered')->count(), 'Failed / Returned' => $q->whereIn('delivery_status', ['delivery_failed', 'returned_to_warehouse'])->count()];
        } elseif (in_array($key, ['dealers', 'distributors', 'suppliers'], true)) {
            $type = rtrim($key, 's');
            $q = Partner::query()->where('partner_type', $type)
                ->when($partnerId, fn ($b) => $b->whereKey($partnerId))
                ->when($status, fn ($b) => $b->where('status', $status))
                ->withCount(['salesOrders', 'purchaseOrders'])->get();
            $headers = ['Code', 'Name', 'Territory', 'Orders / POs', 'Credit Limit', 'Outstanding Balance (BDT)', 'Status'];
            foreach ($q as $p) {
                $rows[] = [$p->code, $p->name, $p->territory ?: '—', $type === 'supplier' ? $p->purchase_orders_count : $p->sales_orders_count, number_format((float) $p->credit_limit, 2), number_format((float) $p->outstanding_balance, 2), $p->status];
            }
            $summary = ['Total Partners' => $q->count(), 'Total Outstanding (BDT)' => number_format((float) $q->sum('outstanding_balance'), 2)];
        } elseif ($key === 'raw_materials') {
            $q = Item::query()->whereIn('item_type', ['ingredient', 'packaging', 'consumable'])
                ->when($itemId, fn ($b) => $b->whereKey($itemId))
                ->with(['baseUom', 'balances'])->get();
            $headers = ['SKU', 'Material Name', 'Type', 'UOM', 'Cost Price', 'On Hand', 'Issues Consumed', 'Valuation (BDT)'];
            $totalVal = 0.0;
            foreach ($q as $m) {
                $balances = $warehouseId ? $m->balances->where('warehouse_id', $warehouseId) : $m->balances;
                $onHand = $balances->sum(fn ($b) => (float) $b->on_hand);
                $consumed = (float) WorkOrderIssue::query()
                    ->where('item_id', $m->id)
                    ->when($warehouseId, fn ($b) => $b->where('warehouse_id', $warehouseId))
                    ->when($from, fn ($b) => $b->whereDate('issued_at', '>=', $from))
                    ->when($to, fn ($b) => $b->whereDate('issued_at', '<=', $to))
                    ->sum('quantity');
                $val = round($onHand * (float) $m->cost_price, 2);
                $totalVal += $val;
                $rows[] = [$m->sku, $m->name, $m->item_type, $m->baseUom?->code, number_format((float) $m->cost_price, 2), number_format($onHand, 2), number_format($consumed, 2), number_format($val, 2)];
            }
            $summary = ['Raw Materials' => $q->count(), 'Raw Material Valuation (BDT)' => number_format($totalVal, 2)];
        } elseif ($key === 'procurement') {
            $q = PurchaseOrder::query()->with(['supplier', 'lines'])
                ->when($from, fn ($b) => $b->whereDate('order_date', '>=', $from))
                ->when($to, fn ($b) => $b->whereDate('order_date', '<=', $to))
                ->when($partnerId, fn ($b) => $b->where('supplier_id', $partnerId))
                ->when($status, fn ($b) => $b->where('status', $status))
                ->latest('order_date')->get();
            $headers = ['PO #', 'Date', 'Supplier', 'Status', 'Ordered Qty', 'Received Qty', 'Grand Total (BDT)', 'Paid (BDT)'];
            foreach ($q as $po) {
                $rows[] = [$po->number, $po->order_date?->format('Y-m-d'), $po->supplier?->name, $po->status, number_format((float) $po->lines->sum('qty_ordered'), 2), number_format((float) $po->lines->sum('qty_received'), 2), number_format((float) $po->grand_total, 2), number_format((float) $po->paid_total, 2)];
            }
            $summary = ['Purchase Orders' => $q->count(), 'Total PO Value (BDT)' => number_format((float) $q->sum('grand_total'), 2)];
        } elseif ($key === 'low_stock') {
            $items = Item::query()->with(['baseUom', 'balances'])->where('is_active', true)->when($itemId, fn ($b) => $b->whereKey($itemId))->get();
            $headers = ['SKU', 'Item Name', 'Type', 'UOM', 'Available Qty', 'Reorder Point', 'Shortfall'];
            foreach ($items as $it) {
                $balances = $warehouseId ? $it->balances->where('warehouse_id', $warehouseId) : $it->balances;
                $avail = $balances->where('stock_status', 'released')->sum(fn ($b) => (float) $b->on_hand - (float) $b->reserved);
                if ($it->reorder_point !== null && $avail <= (float) $it->reorder_point) {
                    $rows[] = [$it->sku, $it->name, $it->item_type, $it->baseUom?->code, number_format($avail, 2), number_format((float) $it->reorder_point, 2), number_format(max(0, (float) $it->reorder_point - $avail), 2)];
                }
            }
            $summary = ['Low-Stock Items' => count($rows)];
        } elseif ($key === 'batch_expiry') {
            $lots = Lot::query()->with(['item', 'balances'])
                ->when($itemId, fn ($b) => $b->where('item_id', $itemId))
                ->when($status, fn ($b) => $b->where('status', $status))
                ->orderBy('expires_on')->get();
            $headers = ['Lot / Batch #', 'SKU', 'Item', 'Status', 'Manufactured', 'Expiry Date', 'Days Left', 'On Hand'];
            foreach ($lots as $l) {
                $days = $l->expires_on ? (int) now()->startOfDay()->diffInDays($l->expires_on, false) : null;
                $balances = $warehouseId ? $l->balances->where('warehouse_id', $warehouseId) : $l->balances;
                $onHand = $balances->sum(fn ($b) => (float) $b->on_hand);
                $rows[] = [$l->lot_number, $l->item?->sku, $l->item?->name, $l->status, $l->manufactured_on?->format('Y-m-d') ?: '—', $l->expires_on?->format('Y-m-d') ?: '—', $days !== null ? $days . 'd' : '—', number_format($onHand, 2)];
            }
            $summary = ['Tracked Batches' => $lots->count(), 'Expired / Quarantine' => $lots->whereIn('status', ['quarantine', 'expired', 'blocked'])->count()];
        } elseif ($key === 'raw_material_consumption') {
            $issues = WorkOrderIssue::query()->with(['workOrder', 'item', 'lot', 'warehouse', 'uom'])
                ->when($from, fn ($b) => $b->whereDate('issued_at', '>=', $from))
                ->when($to, fn ($b) => $b->whereDate('issued_at', '<=', $to))
                ->when($warehouseId, fn ($b) => $b->where('warehouse_id', $warehouseId))
                ->when($itemId, fn ($b) => $b->where('item_id', $itemId))
                ->latest('issued_at')->get();
            $headers = ['Work Order #', 'Material SKU', 'Material Name', 'Lot #', 'Warehouse', 'Quantity Consumed', 'Est. Cost (BDT)', 'Issued At'];
            $totalCost = 0.0;
            foreach ($issues as $iss) {
                $cost = (float) $iss->quantity * (float) ($iss->item?->cost_price ?? 0);
                $totalCost += $cost;
                $rows[] = [$iss->workOrder?->number, $iss->item?->sku, $iss->item?->name, $iss->lot?->lot_number, $iss->warehouse?->code, number_format((float) $iss->quantity, 2) . ' ' . ($iss->uom?->code ?? ''), number_format($cost, 2), $iss->issued_at?->format('Y-m-d H:i')];
            }
            $summary = ['Issue Transactions' => $issues->count(), 'Total Consumed Qty' => number_format((float) $issues->sum('quantity'), 2), 'Total Material Cost (BDT)' => number_format($totalCost, 2)];
        } elseif ($key === 'operational_expenses') {
            $exps = OperationalExpense::query()->with(['category', 'warehouse'])
                ->when($from, fn ($b) => $b->whereDate('expense_date', '>=', $from))
                ->when($to, fn ($b) => $b->whereDate('expense_date', '<=', $to))
                ->when($warehouseId, fn ($b) => $b->where('warehouse_id', $warehouseId))
                ->when($status, fn ($b) => $b->where('status', $status))
                ->latest('expense_date')->get();
            $headers = ['Expense #', 'Date', 'Category', 'Cost Type', 'Vendor', 'Method', 'Amount (BDT)', 'Status'];
            foreach ($exps as $e) {
                $rows[] = [$e->number, $e->expense_date?->format('Y-m-d'), $e->category?->name, $e->category?->cost_type, $e->vendor_name ?: '—', $e->payment_method, number_format((float) $e->amount, 2), $e->status];
            }
            $summary = ['Expense Records' => $exps->count(), 'Total Operational Spend (BDT)' => number_format((float) $exps->sum('amount'), 2)];
        } elseif ($key === 'outstanding_payments') {
            $invoices = SalesInvoice::query()->with(['customer', 'salesOrder'])
                ->where('balance_due', '>', 0)
                ->when($partnerId, fn ($b) => $b->where('customer_id', $partnerId))
                ->when($from, fn ($b) => $b->whereDate('invoice_date', '>=', $from))
                ->when($to, fn ($b) => $b->whereDate('invoice_date', '<=', $to))
                ->get();
            $supInvoices = \App\Models\SupplierInvoice::query()->with(['supplier', 'purchaseOrder'])
                ->where('balance_due', '>', 0)
                ->when($partnerId, fn ($b) => $b->where('supplier_id', $partnerId))
                ->when($from, fn ($b) => $b->whereDate('invoice_date', '>=', $from))
                ->when($to, fn ($b) => $b->whereDate('invoice_date', '<=', $to))
                ->get();
            $headers = ['Type', 'Document #', 'Partner', 'Date', 'Grand Total (BDT)', 'Paid (BDT)', 'Balance Due (BDT)'];
            foreach ($invoices as $inv) {
                $rows[] = ['Receivable (AR)', $inv->number, $inv->customer?->name, $inv->invoice_date?->format('Y-m-d'), number_format((float) $inv->grand_total, 2), number_format((float) $inv->paid_amount, 2), number_format((float) $inv->balance_due, 2)];
            }
            foreach ($supInvoices as $sinv) {
                $rows[] = ['Payable (AP)', $sinv->number, $sinv->supplier?->name, $sinv->invoice_date?->format('Y-m-d'), number_format((float) $sinv->grand_total, 2), number_format((float) $sinv->paid_amount, 2), number_format((float) $sinv->balance_due, 2)];
            }
            $summary = ['Total Receivables (BDT)' => number_format((float) $invoices->sum('balance_due'), 2), 'Total Payables (BDT)' => number_format((float) $supInvoices->sum('balance_due'), 2)];
        } elseif ($key === 'costs') {
            $q = WorkOrder::query()->with(['outputItem', 'warehouse'])
                ->when($from, fn ($b) => $b->whereDate('created_at', '>=', $from))
                ->when($to, fn ($b) => $b->whereDate('created_at', '<=', $to))
                ->when($warehouseId, fn ($b) => $b->where('warehouse_id', $warehouseId))
                ->when($itemId, fn ($b) => $b->where('output_item_id', $itemId))
                ->when($status, fn ($b) => $b->where('status', $status))
                ->latest()->get();
            $headers = ['Work Order #', 'Batch #', 'Product', 'Completed Qty', 'Material Cost', 'Packaging Cost', 'Overhead Cost', 'Total Cost (BDT)', 'Unit Cost (BDT)'];
            foreach ($q as $wo) {
                $rows[] = [$wo->number, $wo->batch_number ?: '—', $wo->outputItem?->name, number_format((float) $wo->completed_qty, 2), number_format((float) $wo->material_cost, 2), number_format((float) $wo->packaging_cost, 2), number_format((float) $wo->overhead_cost, 2), number_format((float) $wo->total_production_cost, 2), number_format((float) $wo->unit_production_cost, 4)];
            }
            $summary = ['Production Batches' => $q->count(), 'Total Batch Cost (BDT)' => number_format((float) $q->sum('total_production_cost'), 2), 'Total Overhead (BDT)' => number_format((float) $q->sum('overhead_cost'), 2)];
        } elseif (in_array($key, ['production', 'production_efficiency', 'expiry_wastage'], true)) {
            $q = WorkOrder::query()->with(['outputItem', 'warehouse'])
                ->when($from, fn ($b) => $b->whereDate('created_at', '>=', $from))
                ->when($to, fn ($b) => $b->whereDate('created_at', '<=', $to))
                ->when($warehouseId, fn ($b) => $b->where('warehouse_id', $warehouseId))
                ->when($itemId, fn ($b) => $b->where('output_item_id', $itemId))
                ->when($status, fn ($b) => $b->where('status', $status))
                ->latest()->get();
            $headers = ['Work Order #', 'Batch #', 'Product', 'Planned Qty', 'Good Output', 'Scrap/Wastage', 'Yield %', 'Total Cost (BDT)'];
            foreach ($q as $wo) {
                $yield = (float) $wo->planned_qty > 0 ? round(((float) $wo->completed_qty / (float) $wo->planned_qty) * 100, 1) : 0;
                $rows[] = [$wo->number, $wo->batch_number ?: '—', $wo->outputItem?->name, number_format((float) $wo->planned_qty, 2), number_format((float) $wo->completed_qty, 2), number_format((float) $wo->scrap_qty, 2), $yield . '%', number_format((float) $wo->total_production_cost, 2)];
            }
            $summary = ['Production Orders' => $q->count(), 'Total Good Output' => number_format((float) $q->sum('completed_qty'), 2), 'Total Scrap/Wastage' => number_format((float) $q->sum('scrap_qty'), 2)];
        } else {
            $fin = app(\App\Domain\Finance\FinancialReconciliationService::class)->reconcileFinancials($from, $to);
            $inv = app(\App\Domain\Finance\FinancialReconciliationService::class)->reconcileInventory($itemId, $warehouseId);
            $headers = ['Metric', 'Amount (BDT)', 'Reconciliation Basis'];
            $rows = [
                ['Gross Sales Revenue', number_format($fin['gross_sales_revenue'], 2), 'Posted invoices + fulfilled uninvoiced orders (no double count)'],
                ['Less: Sales Returns & Credits', number_format($fin['sales_returns_credits'], 2), 'Completed customer return credit notes / refunds'],
                ['Net Sales Revenue', number_format($fin['net_sales_revenue'], 2), 'Gross Sales Revenue − Returns & Credits'],
                ['Less: Cost of Goods Sold (COGS)', number_format($fin['cogs'], 2), 'Fulfilled units × historical unit cost (net of restocked returns)'],
                ['Gross Profit', number_format($fin['gross_profit'], 2), 'Net Sales Revenue − COGS'],
                ['Less: Period Operating Expenses', number_format($fin['operating_expenses'], 2), 'Non-capitalized operational expenses'],
                ['Estimated Operating Profit', number_format($fin['operating_profit'], 2), 'Gross Profit − Period Operating Expenses'],
                ['Capitalized Batch Production Costs', number_format($fin['capitalized_production_costs'], 2), 'Tracked in inventory valuation until sold via COGS'],
                ['Inventory Valuation (Released + Quarantine)', number_format($inv['inventory_valuation'], 2), 'FG: BDT ' . number_format($inv['finished_goods_valuation'], 2) . ' + Raw/Pkg: BDT ' . number_format($inv['raw_materials_valuation'], 2)],
                ['Outstanding Accounts Receivable (AR)', number_format($fin['receivables'], 2), 'Open customer/dealer/distributor invoice balances'],
                ['Outstanding Accounts Payable (AP)', number_format($fin['payables'], 2), 'Open supplier invoice balances'],
                ['Closing Cash Balance', number_format($fin['closing_cash'], 2), 'Opening Cash + Customer Receipts − Supplier Payments − Paid Expenses'],
                ['Total Assets (Cash + Inventory + AR)', number_format($fin['total_assets'], 2), 'Reconciled against Liabilities (BDT ' . number_format($fin['total_liabilities'], 2) . ') + Equity (BDT ' . number_format($fin['closing_equity'], 2) . ')'],
            ];
            $summary = [
                'Net Sales Revenue (BDT)' => number_format($fin['net_sales_revenue'], 2),
                'Gross Profit (BDT)' => number_format($fin['gross_profit'], 2),
                'Estimated Operating Profit (BDT)' => number_format($fin['operating_profit'], 2),
            ];
        }

        return compact('headers', 'rows', 'summary');
    }

    private function exportReport(string $format, string $title, array $report): Response
    {
        if ($format === 'pdf') {
            return \App\Support\SpreadsheetExporter::downloadPdf($title, $report['headers'], $report['rows'], $report['summary'] ?? []);
        }

        if (in_array($format, ['excel', 'xlsx'], true)) {
            return \App\Support\SpreadsheetExporter::downloadXlsx($title, $report['headers'], $report['rows'], $report['summary'] ?? []);
        }

        return \App\Support\SpreadsheetExporter::downloadCsv($title, $report['headers'], $report['rows']);
    }
}
