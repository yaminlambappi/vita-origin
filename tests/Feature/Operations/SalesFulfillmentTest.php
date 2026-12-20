<?php

use App\Domain\Inventory\StockStatus;
use App\Domain\Manufacturing\RecipeService;
use App\Domain\Manufacturing\WorkOrderService;
use App\Domain\Procurement\PurchaseOrderService;
use App\Domain\Quality\InspectionService;
use App\Domain\Quality\LotReleaseService;
use App\Domain\Sales\SalesOrderService;
use App\Models\Item;
use App\Models\Organization;
use App\Models\Partner;
use App\Models\Site;
use App\Models\UnitOfMeasure;
use App\Models\User;
use App\Models\Warehouse;
use Database\Seeders\OperationsDemoSeeder;

beforeEach(fn () => $this->seed(OperationsDemoSeeder::class));

function makeReleasedFinishedGoods(int $qty = 30): array
{
    $org = Organization::query()->where('code', 'VITA')->firstOrFail();
    $site = Site::query()->where('code', 'MAIN')->firstOrFail();
    $rawWh = Warehouse::query()->where('code', 'RAW')->firstOrFail();
    $fgWh = Warehouse::query()->where('code', 'FG')->firstOrFail();
    $supplier = Partner::query()->where('code', 'SUP-DEMO-01')->firstOrFail();
    $customer = Partner::query()->where('code', 'CUS-DEMO-01')->firstOrFail();
    $bottle = Item::query()->where('sku', 'PKG-BOTTLE-500')->firstOrFail();
    $fg = Item::query()->where('sku', 'FG-WATER-500')->firstOrFail();
    $each = UnitOfMeasure::query()->where('code', 'EA')->firstOrFail();
    $requester = User::factory()->create();
    $approver = User::factory()->superuser()->create();

    $procurement = app(PurchaseOrderService::class);
    $qa = app(LotReleaseService::class);
    $recipes = app(RecipeService::class);
    $workOrders = app(WorkOrderService::class);
    $inspections = app(InspectionService::class);

    $po = $procurement->createDraft([
        'organization_id' => $org->id,
        'site_id' => $site->id,
        'supplier_id' => $supplier->id,
        'order_date' => now()->toDateString(),
        'requested_by' => $requester->id,
        'lines' => [['item_id' => $bottle->id, 'uom_id' => $each->id, 'qty_ordered' => $qty]],
    ]);
    $procurement->submit($po);
    $po = $procurement->approve($po, $approver->id);
    $procurement->receive($po, [
        'warehouse_id' => $rawWh->id,
        'received_by' => $approver->id,
        'lines' => [[
            'purchase_order_line_id' => $po->lines->first()->id,
            'qty_received' => $qty,
            'lot_number' => 'SALES-PKG-' . $qty,
        ]],
    ]);
    $pkgLot = $bottle->lots()->where('lot_number', 'SALES-PKG-' . $qty)->firstOrFail();
    $qa->release($pkgLot, $rawWh->id, $approver->id);

    $recipe = $recipes->createWithDraftVersion([
        'code' => 'RCP-SALES-' . $qty,
        'name' => 'Sales demo recipe',
        'output_item_id' => $fg->id,
        'batch_size' => $qty,
        'batch_uom_id' => $each->id,
        'components' => [['item_id' => $bottle->id, 'uom_id' => $each->id, 'quantity' => $qty]],
    ]);
    $version = $recipes->approveVersion($recipe->versions->first(), $approver->id);
    $wo = $workOrders->create([
        'site_id' => $site->id,
        'recipe_version_id' => $version->id,
        'warehouse_id' => $fgWh->id,
        'planned_qty' => $qty,
        'created_by' => $approver->id,
    ]);
    $workOrders->approve($wo, $approver->id);
    $workOrders->issueMaterial($wo, [
        'item_id' => $bottle->id,
        'lot_id' => $pkgLot->id,
        'warehouse_id' => $rawWh->id,
        'quantity' => $qty,
        'issued_by' => $approver->id,
    ]);
    $out = $workOrders->recordOutput($wo, [
        'good_qty' => $qty,
        'lot_number' => 'SALES-FG-' . $qty,
        'recorded_by' => $approver->id,
    ]);
    $inspection = $inspections->open($out->lot, null, $approver->id);
    $inspections->recordResults($inspection, [[
        'parameter_code' => 'ok',
        'parameter_name' => 'OK',
        'result_status' => 'pass',
    ]], 'passed', $approver->id, $fgWh->id);

    return compact('org', 'site', 'fgWh', 'customer', 'fg', 'each', 'approver', 'out');
}

it('fulfills a sales order with partial dispatch, lot trace and invoice', function () {
    $ctx = makeReleasedFinishedGoods(30);
    $sales = app(SalesOrderService::class);

    $order = $sales->createDraft([
        'organization_id' => $ctx['org']->id,
        'site_id' => $ctx['site']->id,
        'customer_id' => $ctx['customer']->id,
        'order_date' => now()->toDateString(),
        'created_by' => $ctx['approver']->id,
        'lines' => [[
            'item_id' => $ctx['fg']->id,
            'uom_id' => $ctx['each']->id,
            'qty_ordered' => 20,
            'unit_price' => 25,
        ]],
    ]);

    $order = $sales->confirmAndReserve($order, $ctx['fgWh']->id, $ctx['approver']->id);
    expect($order->status)->toBe('confirmed');

    $shipment = $sales->dispatch($order, [
        'warehouse_id' => $ctx['fgWh']->id,
        'dispatched_by' => $ctx['approver']->id,
        'idempotency_key' => 'ship-partial-1',
        'lines' => [[
            'sales_order_line_id' => $order->lines->first()->id,
            'lot_id' => $ctx['out']->lot_id,
            'quantity' => 12,
        ]],
    ]);

    expect($shipment->number)->toStartWith('SHP')
        ->and($order->fresh()->status)->toBe('partially_dispatched')
        ->and($shipment->lines->first()->lot_id)->toBe($ctx['out']->lot_id);

    $sales->dispatch($order->fresh(), [
        'warehouse_id' => $ctx['fgWh']->id,
        'dispatched_by' => $ctx['approver']->id,
        'lines' => [[
            'sales_order_line_id' => $order->lines->first()->id,
            'lot_id' => $ctx['out']->lot_id,
            'quantity' => 8,
        ]],
    ]);

    expect($order->fresh()->status)->toBe('dispatched');

    $invoice = $sales->invoice($order->fresh(), $ctx['approver']->id, 'inv-1');
    expect($invoice->grand_total)->toBe('500.00');
});

it('refuses dispatch of blocked lots', function () {
    $ctx = makeReleasedFinishedGoods(10);
    $ctx['out']->lot->update(['status' => StockStatus::BLOCKED]);

    $sales = app(SalesOrderService::class);
    $order = $sales->createDraft([
        'organization_id' => $ctx['org']->id,
        'site_id' => $ctx['site']->id,
        'customer_id' => $ctx['customer']->id,
        'order_date' => now()->toDateString(),
        'created_by' => $ctx['approver']->id,
        'lines' => [[
            'item_id' => $ctx['fg']->id,
            'uom_id' => $ctx['each']->id,
            'qty_ordered' => 5,
            'unit_price' => 10,
        ]],
    ]);

    // confirmAndReserve should fail because lot is blocked (not released)
    $sales->confirmAndReserve($order, $ctx['fgWh']->id, $ctx['approver']->id);
})->throws(RuntimeException::class);
