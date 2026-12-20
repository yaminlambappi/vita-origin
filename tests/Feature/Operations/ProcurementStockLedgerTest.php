<?php

use App\Domain\Inventory\StockLedger;
use App\Domain\Inventory\StockStatus;
use App\Domain\Inventory\StockTransferService;
use App\Domain\Procurement\PurchaseOrderService;
use App\Domain\Quality\LotReleaseService;
use App\Models\Item;
use App\Models\Organization;
use App\Models\Partner;
use App\Models\Site;
use App\Models\StockBalance;
use App\Models\StockReservation;
use App\Models\UnitOfMeasure;
use App\Models\User;
use App\Models\Warehouse;
use Database\Seeders\OperationsDemoSeeder;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $this->seed(OperationsDemoSeeder::class);
});

function opsContext(): array
{
    $org = Organization::query()->where('code', 'VITA')->firstOrFail();
    $site = Site::query()->where('code', 'MAIN')->firstOrFail();
    $warehouse = Warehouse::query()->where('code', 'RAW')->firstOrFail();
    $fg = Warehouse::query()->where('code', 'FG')->firstOrFail();
    $supplier = Partner::query()->where('code', 'SUP-DEMO-01')->firstOrFail();
    $item = Item::query()->where('sku', 'PKG-BOTTLE-500')->firstOrFail();
    $uom = UnitOfMeasure::query()->where('code', 'EA')->firstOrFail();
    $requester = User::factory()->create();
    $approver = User::factory()->superuser()->create();

    return compact('org', 'site', 'warehouse', 'fg', 'supplier', 'item', 'uom', 'requester', 'approver');
}

it('supports partial goods receipt into quarantine then QA release', function () {
    $ctx = opsContext();
    /** @var PurchaseOrderService $procurement */
    $procurement = app(PurchaseOrderService::class);
    /** @var LotReleaseService $qa */
    $qa = app(LotReleaseService::class);

    $po = $procurement->createDraft([
        'organization_id' => $ctx['org']->id,
        'site_id' => $ctx['site']->id,
        'supplier_id' => $ctx['supplier']->id,
        'order_date' => now()->toDateString(),
        'requested_by' => $ctx['requester']->id,
        'lines' => [[
            'item_id' => $ctx['item']->id,
            'uom_id' => $ctx['uom']->id,
            'qty_ordered' => 100,
            'unit_price' => 12.5,
        ]],
    ]);

    $procurement->submit($po);
    $po = $procurement->approve($po, $ctx['approver']->id);

    $receipt = $procurement->receive($po, [
        'warehouse_id' => $ctx['warehouse']->id,
        'received_by' => $ctx['approver']->id,
        'idempotency_key' => 'test-grn-partial-1',
        'lines' => [[
            'purchase_order_line_id' => $po->lines->first()->id,
            'qty_received' => 40,
            'lot_number' => 'LOT-PKG-001',
        ]],
    ]);

    expect($receipt->number)->toStartWith('GRN')
        ->and($po->fresh()->status)->toBe('partially_received');

    $lot = $ctx['item']->lots()->where('lot_number', 'LOT-PKG-001')->firstOrFail();
    expect($lot->status)->toBe(StockStatus::QUARANTINE);

    $balance = StockBalance::query()
        ->where('item_id', $ctx['item']->id)
        ->where('lot_id', $lot->id)
        ->where('warehouse_id', $ctx['warehouse']->id)
        ->where('stock_status', StockStatus::QUARANTINE)
        ->firstOrFail();

    expect((string) $balance->on_hand)->toBe('40.000000');

    $qa->release($lot, $ctx['warehouse']->id, $ctx['approver']->id, 'QA release demo', 'qa-release-1');

    expect($lot->fresh()->status)->toBe(StockStatus::RELEASED)
        ->and(app(StockLedger::class)->available($ctx['item']->id, $ctx['warehouse']->id, $lot->id))->toBe('40.000000');
});

it('prevents overselling under concurrent reservations', function () {
    $ctx = opsContext();
    $ledger = app(StockLedger::class);
    $procurement = app(PurchaseOrderService::class);
    $qa = app(LotReleaseService::class);

    $po = $procurement->createDraft([
        'organization_id' => $ctx['org']->id,
        'site_id' => $ctx['site']->id,
        'supplier_id' => $ctx['supplier']->id,
        'order_date' => now()->toDateString(),
        'requested_by' => $ctx['requester']->id,
        'lines' => [[
            'item_id' => $ctx['item']->id,
            'uom_id' => $ctx['uom']->id,
            'qty_ordered' => 10,
        ]],
    ]);
    $procurement->submit($po);
    $po = $procurement->approve($po, $ctx['approver']->id);
    $procurement->receive($po, [
        'warehouse_id' => $ctx['warehouse']->id,
        'received_by' => $ctx['approver']->id,
        'lines' => [[
            'purchase_order_line_id' => $po->lines->first()->id,
            'qty_received' => 10,
            'lot_number' => 'LOT-CONCUR-1',
        ]],
    ]);
    $lot = $ctx['item']->lots()->where('lot_number', 'LOT-CONCUR-1')->firstOrFail();
    $qa->release($lot, $ctx['warehouse']->id, $ctx['approver']->id);

    $errors = 0;
    $ok = 0;

    // Serialize two competing reservations against 10 units requesting 8 each.
    DB::transaction(function () use ($ledger, $ctx, $lot, &$ok, &$errors) {
        try {
            $ledger->reserve([
                'item_id' => $ctx['item']->id,
                'lot_id' => $lot->id,
                'warehouse_id' => $ctx['warehouse']->id,
                'quantity' => 8,
                'created_by' => $ctx['approver']->id,
                'idempotency_key' => 'rsv-a',
            ]);
            $ok++;
        } catch (Throwable $e) {
            $errors++;
        }
    });

    try {
        $ledger->reserve([
            'item_id' => $ctx['item']->id,
            'lot_id' => $lot->id,
            'warehouse_id' => $ctx['warehouse']->id,
            'quantity' => 8,
            'created_by' => $ctx['requester']->id,
            'idempotency_key' => 'rsv-b',
        ]);
        $ok++;
    } catch (Throwable $e) {
        $errors++;
        expect($e->getMessage())->toContain('Insufficient available stock');
    }

    expect($ok)->toBe(1)
        ->and($errors)->toBe(1)
        ->and(StockReservation::query()->where('status', 'active')->count())->toBe(1)
        ->and($ledger->available($ctx['item']->id, $ctx['warehouse']->id, $lot->id))->toBe('2.000000');
});

it('transfers stock between warehouses without losing quantity', function () {
    $ctx = opsContext();
    $procurement = app(PurchaseOrderService::class);
    $qa = app(LotReleaseService::class);
    $transfers = app(StockTransferService::class);
    $ledger = app(StockLedger::class);

    $po = $procurement->createDraft([
        'organization_id' => $ctx['org']->id,
        'site_id' => $ctx['site']->id,
        'supplier_id' => $ctx['supplier']->id,
        'order_date' => now()->toDateString(),
        'requested_by' => $ctx['requester']->id,
        'lines' => [[
            'item_id' => $ctx['item']->id,
            'uom_id' => $ctx['uom']->id,
            'qty_ordered' => 25,
        ]],
    ]);
    $procurement->submit($po);
    $po = $procurement->approve($po, $ctx['approver']->id);
    $procurement->receive($po, [
        'warehouse_id' => $ctx['warehouse']->id,
        'received_by' => $ctx['approver']->id,
        'lines' => [[
            'purchase_order_line_id' => $po->lines->first()->id,
            'qty_received' => 25,
            'lot_number' => 'LOT-TRF-1',
        ]],
    ]);
    $lot = $ctx['item']->lots()->where('lot_number', 'LOT-TRF-1')->firstOrFail();
    $qa->release($lot, $ctx['warehouse']->id, $ctx['approver']->id);

    $transfers->transfer([
        'item_id' => $ctx['item']->id,
        'lot_id' => $lot->id,
        'from_warehouse_id' => $ctx['warehouse']->id,
        'to_warehouse_id' => $ctx['fg']->id,
        'stock_status' => StockStatus::RELEASED,
        'quantity' => 25,
        'created_by' => $ctx['approver']->id,
        'idempotency_key' => 'trf-demo-1',
    ]);

    expect($ledger->available($ctx['item']->id, $ctx['warehouse']->id, $lot->id))->toBe('0.000000')
        ->and($ledger->available($ctx['item']->id, $ctx['fg']->id, $lot->id))->toBe('25.000000');
});

it('blocks self-approval of purchase orders', function () {
    $ctx = opsContext();
    $procurement = app(PurchaseOrderService::class);

    $po = $procurement->createDraft([
        'organization_id' => $ctx['org']->id,
        'site_id' => $ctx['site']->id,
        'supplier_id' => $ctx['supplier']->id,
        'order_date' => now()->toDateString(),
        'requested_by' => $ctx['requester']->id,
        'lines' => [[
            'item_id' => $ctx['item']->id,
            'uom_id' => $ctx['uom']->id,
            'qty_ordered' => 5,
        ]],
    ]);
    $procurement->submit($po);

    $procurement->approve($po, $ctx['requester']->id);
})->throws(RuntimeException::class, 'Requester cannot approve their own purchase order.');

it('is idempotent on repeated goods receipt posting', function () {
    $ctx = opsContext();
    $procurement = app(PurchaseOrderService::class);

    $po = $procurement->createDraft([
        'organization_id' => $ctx['org']->id,
        'site_id' => $ctx['site']->id,
        'supplier_id' => $ctx['supplier']->id,
        'order_date' => now()->toDateString(),
        'requested_by' => $ctx['requester']->id,
        'lines' => [[
            'item_id' => $ctx['item']->id,
            'uom_id' => $ctx['uom']->id,
            'qty_ordered' => 15,
        ]],
    ]);
    $procurement->submit($po);
    $po = $procurement->approve($po, $ctx['approver']->id);

    $payload = [
        'warehouse_id' => $ctx['warehouse']->id,
        'received_by' => $ctx['approver']->id,
        'idempotency_key' => 'grn-idem-1',
        'lines' => [[
            'purchase_order_line_id' => $po->lines->first()->id,
            'qty_received' => 15,
            'lot_number' => 'LOT-IDEM-1',
        ]],
    ];

    $first = $procurement->receive($po, $payload);
    $second = $procurement->receive($po, $payload);

    expect($second->id)->toBe($first->id)
        ->and($po->fresh()->lines->first()->qty_received)->toBe('15.000000');
});
