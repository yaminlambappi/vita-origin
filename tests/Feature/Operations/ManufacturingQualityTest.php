<?php

use App\Domain\Inventory\StockStatus;
use App\Domain\Manufacturing\RecipeService;
use App\Domain\Manufacturing\WorkOrderService;
use App\Domain\Procurement\PurchaseOrderService;
use App\Domain\Quality\InspectionService;
use App\Domain\Quality\LotReleaseService;
use App\Models\Item;
use App\Models\LotGenealogy;
use App\Models\Organization;
use App\Models\Partner;
use App\Models\Site;
use App\Models\UnitOfMeasure;
use App\Models\User;
use App\Models\Warehouse;
use Database\Seeders\OperationsDemoSeeder;

beforeEach(function () {
    $this->seed(OperationsDemoSeeder::class);
});

it('runs a beverage batch with genealogy, failed QC block, and approved release', function () {
    $org = Organization::query()->where('code', 'VITA')->firstOrFail();
    $site = Site::query()->where('code', 'MAIN')->firstOrFail();
    $rawWh = Warehouse::query()->where('code', 'RAW')->firstOrFail();
    $fgWh = Warehouse::query()->where('code', 'FG')->firstOrFail();
    $supplier = Partner::query()->where('code', 'SUP-DEMO-01')->firstOrFail();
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

    // Receive packaging into quarantine, then QA-release for production issue.
    $po = $procurement->createDraft([
        'organization_id' => $org->id,
        'site_id' => $site->id,
        'supplier_id' => $supplier->id,
        'order_date' => now()->toDateString(),
        'requested_by' => $requester->id,
        'lines' => [[
            'item_id' => $bottle->id,
            'uom_id' => $each->id,
            'qty_ordered' => 100,
        ]],
    ]);
    $procurement->submit($po);
    $po = $procurement->approve($po, $approver->id);
    $procurement->receive($po, [
        'warehouse_id' => $rawWh->id,
        'received_by' => $approver->id,
        'lines' => [[
            'purchase_order_line_id' => $po->lines->first()->id,
            'qty_received' => 100,
            'lot_number' => 'PKG-LOT-A',
        ]],
    ]);
    $inputLot = $bottle->lots()->where('lot_number', 'PKG-LOT-A')->firstOrFail();
    $qa->release($inputLot, $rawWh->id, $approver->id);

    // Demo recipe — quantities are placeholders, not client formulas.
    $recipe = $recipes->createWithDraftVersion([
        'code' => 'RCP-WATER-500-DEMO',
        'name' => 'Drinking water 500ml (demo placeholder)',
        'output_item_id' => $fg->id,
        'batch_size' => 50,
        'batch_uom_id' => $each->id,
        'expected_yield_percent' => 100,
        'components' => [[
            'item_id' => $bottle->id,
            'uom_id' => $each->id,
            'quantity' => 50,
            'is_critical' => true,
        ]],
        'notes' => 'DEMO only — replace with client-approved formula.',
    ]);
    $version = $recipe->versions->first();
    $recipes->approveVersion($version, $approver->id);

    $wo = $workOrders->create([
        'site_id' => $site->id,
        'recipe_version_id' => $version->id,
        'warehouse_id' => $fgWh->id,
        'planned_qty' => 50,
        'created_by' => $approver->id,
    ]);
    $workOrders->approve($wo, $approver->id);
    $workOrders->issueMaterial($wo, [
        'item_id' => $bottle->id,
        'lot_id' => $inputLot->id,
        'warehouse_id' => $rawWh->id,
        'quantity' => 50,
        'issued_by' => $approver->id,
    ]);
    $output = $workOrders->recordOutput($wo, [
        'good_qty' => 50,
        'lot_number' => 'FG-LOT-FAIL',
        'recorded_by' => $approver->id,
    ]);

    expect($output->stock_status)->toBe(StockStatus::QUARANTINE)
        ->and(LotGenealogy::query()->where('child_lot_id', $output->lot_id)->count())->toBe(1);

    $fgLot = $output->lot;
    $inspection = $inspections->open($fgLot, null, $approver->id);
    $inspections->recordResults($inspection, [[
        'parameter_code' => 'sensory',
        'parameter_name' => 'Sensory check',
        'result_value' => 'fail',
        'result_status' => 'fail',
    ]], 'failed', $approver->id, $fgWh->id);

    expect($fgLot->fresh()->status)->toBe(StockStatus::BLOCKED);

    // Second batch that passes QC.
    $wo2 = $workOrders->create([
        'site_id' => $site->id,
        'recipe_version_id' => $version->fresh()->id,
        'warehouse_id' => $fgWh->id,
        'planned_qty' => 40,
        'created_by' => $approver->id,
        'idempotency_key' => 'wo-pass-1',
    ]);
    $workOrders->approve($wo2, $approver->id);
    $workOrders->issueMaterial($wo2, [
        'item_id' => $bottle->id,
        'lot_id' => $inputLot->id,
        'warehouse_id' => $rawWh->id,
        'quantity' => 40,
        'issued_by' => $approver->id,
        'idempotency_key' => 'wo-pass-issue-1',
    ]);
    $passOut = $workOrders->recordOutput($wo2, [
        'good_qty' => 40,
        'lot_number' => 'FG-LOT-PASS',
        'recorded_by' => $approver->id,
        'idempotency_key' => 'wo-pass-out-1',
    ]);
    $passInspection = $inspections->open($passOut->lot, null, $approver->id);
    $inspections->recordResults($passInspection, [[
        'parameter_code' => 'sensory',
        'parameter_name' => 'Sensory check',
        'result_value' => 'ok',
        'result_status' => 'pass',
    ]], 'passed', $approver->id, $fgWh->id);

    expect($passOut->lot->fresh()->status)->toBe(StockStatus::RELEASED);
});
