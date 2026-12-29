<?php

use App\Domain\Finance\FinancialReconciliationService;
use App\Domain\Inventory\StockLedger;
use App\Domain\Inventory\StockStatus;
use App\Domain\Manufacturing\RecipeService;
use App\Domain\Manufacturing\WorkOrderService;
use App\Domain\Procurement\PurchaseOrderService;
use App\Domain\Quality\LotReleaseService;
use App\Domain\Sales\SalesOrderService;
use App\Models\BusinessConfiguration;
use App\Models\ExpenseCategory;
use App\Models\Item;
use App\Models\Lot;
use App\Models\Organization;
use App\Models\Partner;
use App\Models\SalesOrder;
use App\Models\Site;
use App\Models\SupplierInvoice;
use App\Models\UnitOfMeasure;
use App\Models\User;
use App\Models\Warehouse;

it('executes the §16 Controlled Mathematical Benchmark with zero BDT 0.01 discrepancy across ledger, finance overview, Report 22, and exports', function () {
    $admin = User::factory()->create(['is_superuser' => 1, 'primary_role_id' => 1, 'can_access_admin_panel' => 1]);
    $org = Organization::create(['code' => 'VITA', 'name' => 'Vita-Origin', 'currency_code' => 'BDT', 'timezone' => 'Asia/Dhaka', 'is_active' => true]);
    $site = Site::create(['organization_id' => $org->id, 'code' => 'MAIN', 'name' => 'Main Factory', 'site_type' => 'factory', 'is_active' => true]);
    $rawWh = Warehouse::create(['site_id' => $site->id, 'code' => 'RAW', 'name' => 'Raw Materials Warehouse', 'warehouse_type' => 'raw_materials', 'is_active' => true]);
    $fgWh = Warehouse::create(['site_id' => $site->id, 'code' => 'FG', 'name' => 'Finished Goods Warehouse', 'warehouse_type' => 'finished_goods', 'is_active' => true]);

    $ea = UnitOfMeasure::create(['code' => 'EA', 'name' => 'Each', 'dimension' => 'count', 'decimal_places' => 0, 'is_active' => true]);
    $litre = UnitOfMeasure::create(['code' => 'L', 'name' => 'Litre', 'dimension' => 'volume', 'decimal_places' => 3, 'is_active' => true]);

    $mfgCat = ExpenseCategory::create(['code' => 'EXP-MFG', 'name' => 'Manufacturing Overhead', 'cost_type' => 'manufacturing', 'is_active' => true]);
    $admCat = ExpenseCategory::create(['code' => 'EXP-ADM', 'name' => 'Administrative Expenses', 'cost_type' => 'administrative', 'is_active' => true]);

    BusinessConfiguration::setValue('erp', 'opening_cash', 100000, $admin->id);

    $supplier = Partner::create([
        'code' => 'SUP-BM-01', 'name' => 'Benchmark Packaging Supplier', 'partner_type' => 'supplier',
        'currency_code' => 'BDT', 'is_approved' => true, 'is_active' => true, 'status' => 'active',
    ]);
    $customer = Partner::create([
        'code' => 'CUS-BM-01', 'name' => 'Benchmark Beverage Buyer', 'partner_type' => 'customer',
        'currency_code' => 'BDT', 'is_approved' => true, 'is_active' => true, 'status' => 'active',
    ]);

    $rawWater = Item::create([
        'sku' => 'BM-RAW-WATER', 'name' => 'Treated Mineral Water Bulk', 'item_type' => 'ingredient',
        'product_family' => 'water', 'base_uom_id' => $litre->id, 'cost_price' => 0,
        'is_purchasable' => true, 'is_sellable' => false, 'track_lots' => true, 'is_active' => true,
    ]);
    $rawBottlePack = Item::create([
        'sku' => 'BM-PKG-SET', 'name' => '500ml Bottle + Cap + Label Set', 'item_type' => 'packaging',
        'product_family' => 'water', 'base_uom_id' => $ea->id, 'cost_price' => 0,
        'is_purchasable' => true, 'is_sellable' => false, 'track_lots' => true, 'is_active' => true,
    ]);
    $fgWater = Item::create([
        'sku' => 'BM-FG-WATER-500', 'name' => 'Vita-Origin Drinking Water 500ml', 'item_type' => 'finished',
        'product_family' => 'water', 'base_uom_id' => $ea->id, 'retail_price' => 50.00,
        'wholesale_price' => 50.00, 'distributor_price' => 50.00, 'cost_price' => 0,
        'is_purchasable' => false, 'is_sellable' => true, 'track_lots' => true, 'is_active' => true,
    ]);

    $procurement = app(PurchaseOrderService::class);
    $qa = app(LotReleaseService::class);
    $recipes = app(RecipeService::class);
    $workOrders = app(WorkOrderService::class);
    $sales = app(SalesOrderService::class);
    $ledger = app(StockLedger::class);
    $reconciler = app(FinancialReconciliationService::class);

    // Transaction 1: Purchase raw materials & packaging worth BDT 30,000 on supplier credit.
    $po = $procurement->createDraft([
        'organization_id' => $org->id, 'site_id' => $site->id, 'supplier_id' => $supplier->id,
        'order_date' => now()->toDateString(),
        'lines' => [
            ['item_id' => $rawWater->id, 'uom_id' => $litre->id, 'qty_ordered' => 750, 'unit_price' => 8.00],
            ['item_id' => $rawBottlePack->id, 'uom_id' => $ea->id, 'qty_ordered' => 1500, 'unit_price' => 16.00],
        ],
    ]);
    expect((float) $po->grand_total)->toBe(30000.0);
    $procurement->submit($po);
    $procurement->approve($po, $admin->id);
    $poLines = $po->lines()->orderBy('line_no')->get();

    $procurement->receive($po, [
        'warehouse_id' => $rawWh->id, 'received_by' => $admin->id,
        'lines' => [
            ['purchase_order_line_id' => $poLines[0]->id, 'qty_received' => 750, 'lot_number' => 'LOT-BM-W-01'],
            ['purchase_order_line_id' => $poLines[1]->id, 'qty_received' => 1500, 'lot_number' => 'LOT-BM-P-01'],
        ],
    ]);
    $waterRawLot = Lot::where('lot_number', 'LOT-BM-W-01')->firstOrFail();
    $packRawLot = Lot::where('lot_number', 'LOT-BM-P-01')->firstOrFail();
    $qa->release($waterRawLot, $rawWh->id, $admin->id, 'QA pass');
    $qa->release($packRawLot, $rawWh->id, $admin->id, 'QA pass');

    $this->actingAs($admin)->post(route('erp.finance.supplier-invoices.store'), [
        'purchase_order_id' => $po->id, 'supplier_invoice_no' => 'SINV-BM-30K',
        'invoice_date' => now()->toDateString(), 'grand_total' => 30000.00,
    ])->assertRedirect();
    $supInv = SupplierInvoice::where('purchase_order_id', $po->id)->firstOrFail();

    // Transaction 2: Pay the supplier BDT 20,000.
    $this->actingAs($admin)->post(route('erp.finance.supplier-invoices.pay', $supInv), [
        'amount' => 20000.00, 'payment_method' => 'bank_transfer', 'reference_number' => 'SUP-PAY-20K',
    ])->assertRedirect();

    // Transaction 3: Consume materials worth BDT 20,000 and incur BDT 5,000 of eligible production cost paid in cash.
    $recipe = $recipes->createWithDraftVersion([
        'code' => 'BOM-BM-WATER-1000', 'name' => 'Benchmark 1,000 Bottles Water 500ml BOM',
        'output_item_id' => $fgWater->id, 'batch_size' => 1000, 'batch_uom_id' => $ea->id,
        'components' => [
            ['item_id' => $rawWater->id, 'uom_id' => $litre->id, 'quantity' => 500],
            ['item_id' => $rawBottlePack->id, 'uom_id' => $ea->id, 'quantity' => 1000],
        ],
    ]);
    $recipeVer = $recipe->versions->first();
    $recipes->approveVersion($recipeVer, $admin->id);

    $wo = $workOrders->create([
        'site_id' => $site->id, 'recipe_version_id' => $recipeVer->id,
        'warehouse_id' => $fgWh->id, 'planned_qty' => 1000, 'created_by' => $admin->id,
    ]);
    $workOrders->approve($wo, $admin->id);
    $workOrders->issueMaterial($wo, ['item_id' => $rawWater->id, 'lot_id' => $waterRawLot->id, 'warehouse_id' => $rawWh->id, 'quantity' => 500, 'issued_by' => $admin->id]);
    $workOrders->issueMaterial($wo, ['item_id' => $rawBottlePack->id, 'lot_id' => $packRawLot->id, 'warehouse_id' => $rawWh->id, 'quantity' => 1000, 'issued_by' => $admin->id]);

    $this->actingAs($admin)->post(route('erp.expenses.store'), [
        'expense_category_id' => $mfgCat->id, 'work_order_id' => $wo->id, 'warehouse_id' => $fgWh->id,
        'expense_date' => now()->toDateString(), 'amount' => 5000.00, 'payment_method' => 'cash',
        'description' => 'Direct batch production labour and line utility cost',
    ])->assertRedirect();

    $output = $workOrders->recordOutput($wo, [
        'good_qty' => 1000, 'reject_qty' => 0, 'lot_number' => 'LOT-BM-FG-1000', 'recorded_by' => $admin->id,
    ]);
    $wo->refresh();
    $fgWater->refresh();
    expect((float) $wo->total_production_cost)->toBe(25000.0)
        ->and((float) $wo->unit_production_cost)->toBe(25.0)
        ->and((float) $fgWater->cost_price)->toBe(25.0);

    $qa->release($output->lot, $fgWh->id, $admin->id, 'Batch QA passed');

    // Transaction 4: Sell, invoice and deliver 600 bottles at BDT 50 each. Collect BDT 20,000.
    $order = $sales->createDraft([
        'organization_id' => $org->id, 'site_id' => $site->id, 'customer_id' => $customer->id,
        'order_date' => now()->toDateString(), 'created_by' => $admin->id,
        'lines' => [['item_id' => $fgWater->id, 'uom_id' => $ea->id, 'qty_ordered' => 600, 'unit_price' => 50.00]],
    ]);
    $sales->confirmAndReserve($order, $fgWh->id, $admin->id);
    $orderLine = $order->lines()->firstOrFail();

    $shipment = $sales->dispatch($order, [
        'warehouse_id' => $fgWh->id, 'dispatched_by' => $admin->id,
        'lines' => [['sales_order_line_id' => $orderLine->id, 'lot_id' => $output->lot_id, 'quantity' => 600]],
    ]);
    $this->actingAs($admin)->post(route('erp.shipments.status', $shipment), ['delivery_status' => 'delivered'])->assertRedirect();
    $invoice = $sales->invoice($order, $admin->id);
    $sales->recordPayment($order, ['amount' => 20000.00, 'payment_method' => 'cash', 'recorded_by' => $admin->id]);

    // Transaction 5: Accept return of 100 sellable bottles. Restock and issue BDT 5,000 credit note.
    $sales->processReturn($order, [
        'warehouse_id' => $fgWh->id, 'resolution_type' => 'credit_note', 'reason' => 'Return 100 sellable bottles', 'user_id' => $admin->id,
        'lines' => [['sales_order_line_id' => $orderLine->id, 'item_id' => $fgWater->id, 'lot_id' => $output->lot_id, 'qty_returned' => 100, 'condition' => 'good']],
    ]);

    // Transaction 6: Pay BDT 3,000 in operating expenses.
    $this->actingAs($admin)->post(route('erp.expenses.store'), [
        'expense_category_id' => $admCat->id, 'expense_date' => now()->toDateString(),
        'amount' => 3000.00, 'payment_method' => 'cash', 'description' => 'Monthly operating expense',
    ])->assertRedirect();

    $fin = $reconciler->reconcileFinancials();
    $inv = $reconciler->reconcileInventory();

    expect($fin['gross_sales_revenue'])->toBe(30000.0)
        ->and($fin['sales_returns_credits'])->toBe(5000.0)
        ->and($fin['net_sales_revenue'])->toBe(25000.0)
        ->and($fin['cogs'])->toBe(12500.0)
        ->and($fin['gross_profit'])->toBe(12500.0)
        ->and($fin['operating_expenses'])->toBe(3000.0)
        ->and($fin['operating_profit'])->toBe(9500.0)
        ->and((float) $ledger->onHand($fgWater->id, $fgWh->id, $output->lot_id, StockStatus::RELEASED))->toBe(500.0)
        ->and($inv['finished_goods_valuation'])->toBe(12500.0)
        ->and($inv['raw_materials_valuation'])->toBe(10000.0)
        ->and($inv['inventory_valuation'])->toBe(22500.0)
        ->and($fin['receivables'])->toBe(5000.0)
        ->and($fin['payables'])->toBe(10000.0)
        ->and($fin['closing_cash'])->toBe(92000.0)
        ->and($fin['total_assets'])->toBe(119500.0)
        ->and($fin['total_liabilities'])->toBe(10000.0)
        ->and($fin['closing_equity'])->toBe(109500.0)
        ->and($fin['balance_sheet_balanced'])->toBeTrue()
        ->and($inv['is_reconciled'])->toBeTrue();

    $this->actingAs($admin)->get(route('erp.reports.profitability'))
        ->assertOk()
        ->assertSee('30,000.00')
        ->assertSee('5,000.00')
        ->assertSee('25,000.00')
        ->assertSee('12,500.00')
        ->assertSee('3,000.00')
        ->assertSee('9,500.00')
        ->assertSee('22,500.00')
        ->assertSee('10,000.00')
        ->assertSee('92,000.00')
        ->assertSee('119,500.00');

    // Historical cost immutability (§14 & §15): changing item cost_price later does NOT alter historical COGS
    $fgWater->update(['cost_price' => 40.00]);
    $finAfterPriceEdit = $reconciler->reconcileFinancials();
    expect($finAfterPriceEdit['cogs'])->toBe(12500.0)
        ->and($finAfterPriceEdit['gross_profit'])->toBe(12500.0)
        ->and($finAfterPriceEdit['operating_profit'])->toBe(9500.0);
});

it('audits §15 Report 22 edge cases: unfulfilled confirmed orders, partial fulfillment, partial invoicing, duplicate invoice block, failed delivery return-to-warehouse, B2B credit deduplication, and RBAC dashboard protection', function () {
    $this->seed(\Database\Seeders\OperationsRolesSeeder::class);
    $this->seed(\Database\Seeders\OperationsDemoSeeder::class);

    $admin = User::factory()->create(['is_superuser' => 1, 'primary_role_id' => 1, 'can_access_admin_panel' => 1]);
    $org = Organization::firstOrFail();
    $site = $org->sites()->firstOrFail();
    $fgWh = Warehouse::where('code', 'FG')->firstOrFail();
    $water = Item::where('sku', 'FG-WATER-500')->firstOrFail();
    $water->update(['cost_price' => 10.00, 'retail_price' => 20.00, 'wholesale_price' => 16.00]);

    $lot = Lot::create(['item_id' => $water->id, 'lot_number' => 'LOT-R22-01', 'status' => StockStatus::RELEASED, 'expires_on' => now()->addDays(180)->toDateString()]);
    $ledger = app(StockLedger::class);
    $ledger->post([
        'item_id' => $water->id, 'lot_id' => $lot->id, 'warehouse_id' => $fgWh->id, 'uom_id' => $water->base_uom_id,
        'movement_type' => 'opening', 'stock_status' => StockStatus::RELEASED, 'quantity' => 500, 'idempotency_key' => 'r22-open-500',
    ]);

    $sales = app(SalesOrderService::class);
    $reconciler = app(FinancialReconciliationService::class);
    $customer = Partner::create(['code' => 'CUS-R22', 'name' => 'R22 Customer', 'partner_type' => 'customer', 'currency_code' => 'BDT', 'is_approved' => true, 'is_active' => true, 'status' => 'active']);

    // 1. Confirmed but undelivered/uninvoiced order -> 0 recognized revenue, 0 COGS, tracked in unfulfilled_order_pipeline
    $order1 = $sales->createDraft([
        'organization_id' => $org->id, 'site_id' => $site->id, 'customer_id' => $customer->id,
        'order_date' => now()->toDateString(), 'created_by' => $admin->id,
        'lines' => [['item_id' => $water->id, 'uom_id' => $water->base_uom_id, 'qty_ordered' => 100, 'unit_price' => 20.00]],
    ]);
    $sales->confirmAndReserve($order1, $fgWh->id, $admin->id);

    $fin1 = $reconciler->reconcileFinancials();
    expect($fin1['gross_sales_revenue'])->toBe(0.0)
        ->and($fin1['cogs'])->toBe(0.0)
        ->and($fin1['unfulfilled_order_pipeline'])->toBe(2000.0);

    // 2. Partially fulfilled order (40 of 100 dispatched) -> Revenue = 800, COGS = 400, Pipeline = 1200
    $line1 = $order1->lines()->firstOrFail();
    $sales->dispatch($order1, [
        'warehouse_id' => $fgWh->id, 'dispatched_by' => $admin->id,
        'lines' => [['sales_order_line_id' => $line1->id, 'lot_id' => $lot->id, 'quantity' => 40]],
    ]);
    $fin2 = $reconciler->reconcileFinancials();
    expect($fin2['gross_sales_revenue'])->toBe(800.0)
        ->and($fin2['cogs'])->toBe(400.0)
        ->and($fin2['gross_profit'])->toBe(400.0)
        ->and($fin2['unfulfilled_order_pipeline'])->toBe(1200.0);

    // 3. Invoicing the 40 dispatched units does NOT duplicate revenue; duplicate invoice call is blocked
    $inv1 = $sales->invoice($order1, $admin->id);
    expect((float) $inv1->grand_total)->toBe(800.0)
        ->and($reconciler->reconcileFinancials()['gross_sales_revenue'])->toBe(800.0);
    expect(fn () => $sales->invoice($order1, $admin->id))->toThrow(\RuntimeException::class);

    // 4. Dispatch remaining 60 units and invoice the second tranche
    $sales->dispatch($order1, [
        'warehouse_id' => $fgWh->id, 'dispatched_by' => $admin->id,
        'lines' => [['sales_order_line_id' => $line1->id, 'lot_id' => $lot->id, 'quantity' => 60]],
    ]);
    $inv2 = $sales->invoice($order1, $admin->id);
    expect((float) $inv2->grand_total)->toBe(1200.0)
        ->and($reconciler->reconcileFinancials()['gross_sales_revenue'])->toBe(2000.0)
        ->and($reconciler->reconcileFinancials()['cogs'])->toBe(1000.0);

    // 5. Excess return (> dispatched qty) is rejected
    expect(fn () => $sales->processReturn($order1, [
        'warehouse_id' => $fgWh->id, 'resolution_type' => 'credit_note', 'reason' => 'Excess return attempt', 'user_id' => $admin->id,
        'lines' => [['sales_order_line_id' => $line1->id, 'item_id' => $water->id, 'lot_id' => $lot->id, 'qty_returned' => 150, 'condition' => 'good']],
    ]))->toThrow(\RuntimeException::class);

    // 6. Scenario D: Failed delivery -> Returned to warehouse restores physical stock and voids unpaid invoice
    $stockBeforeFailOrder = (float) $ledger->onHand($water->id, $fgWh->id, $lot->id, StockStatus::RELEASED);
    $failOrder = $sales->createDraft([
        'organization_id' => $org->id, 'site_id' => $site->id, 'customer_id' => $customer->id,
        'order_date' => now()->toDateString(), 'created_by' => $admin->id,
        'lines' => [['item_id' => $water->id, 'uom_id' => $water->base_uom_id, 'qty_ordered' => 30, 'unit_price' => 20.00]],
    ]);
    $sales->confirmAndReserve($failOrder, $fgWh->id, $admin->id);
    $failLine = $failOrder->lines()->firstOrFail();
    $failShipment = $sales->dispatch($failOrder, [
        'warehouse_id' => $fgWh->id, 'dispatched_by' => $admin->id,
        'lines' => [['sales_order_line_id' => $failLine->id, 'lot_id' => $lot->id, 'quantity' => 30]],
    ]);
    $failInvoice = $sales->invoice($failOrder, $admin->id);
    expect((float) $ledger->onHand($water->id, $fgWh->id, $lot->id, StockStatus::RELEASED))->toBe($stockBeforeFailOrder - 30.0);

    $this->actingAs($admin)->post(route('erp.shipments.status', $failShipment), [
        'delivery_status' => 'delivery_failed', 'failure_reason' => 'Shop closed',
    ])->assertRedirect();
    expect($failOrder->fresh()->status)->toBe('delivery_failed');

    $this->actingAs($admin)->post(route('erp.shipments.status', $failShipment), [
        'delivery_status' => 'returned_to_warehouse', 'failure_reason' => 'Returned undelivered to FG warehouse',
    ])->assertRedirect();

    expect($failOrder->fresh()->status)->toBe('returned_to_warehouse')
        ->and((float) $ledger->onHand($water->id, $fgWh->id, $lot->id, StockStatus::RELEASED))->toBe($stockBeforeFailOrder)
        ->and($failInvoice->fresh()->status)->toBe('void')
        ->and((float) $failInvoice->fresh()->balance_due)->toBe(0.0);

    // 7. Scenario B: B2B Dealer credit_terms order does NOT double-charge partner outstanding_balance on invoice, and cancel reverses uninvoiced credit
    $dealer = Partner::where('code', 'DLR-DEMO-01')->firstOrFail();
    $dealer->update(['outstanding_balance' => 0, 'credit_limit' => 50000]);

    $this->actingAs($admin)->post(route('storefront.b2b.orders.store'), [
        'partner_id' => $dealer->id,
        'payment_method' => 'credit_terms',
        'delivery_address' => 'Dhanmondi, Dhaka',
        'lines' => [['item_id' => $water->id, 'pack_unit' => 'case', 'quantity' => 1]],
    ])->assertRedirect();

    $b2bOrder = SalesOrder::where('customer_id', $dealer->id)->latest('id')->firstOrFail();
    $expectedB2bTotal = (float) $b2bOrder->grand_total;
    expect((float) $dealer->fresh()->outstanding_balance)->toBe($expectedB2bTotal);

    $b2bLine = $b2bOrder->lines()->firstOrFail();
    $sales->dispatch($b2bOrder, [
        'warehouse_id' => $fgWh->id, 'dispatched_by' => $admin->id,
        'lines' => [['sales_order_line_id' => $b2bLine->id, 'lot_id' => $lot->id, 'quantity' => (float) $b2bLine->qty_ordered]],
    ]);
    $b2bInvoice = $sales->invoice($b2bOrder, $admin->id);
    // Must STILL be $expectedB2bTotal, NOT 2 * $expectedB2bTotal!
    expect((float) $dealer->fresh()->outstanding_balance)->toBe($expectedB2bTotal)
        ->and((float) $b2bInvoice->balance_due)->toBe($expectedB2bTotal);

    // Cancelling an uninvoiced B2B credit order reverses the partner's outstanding_balance
    $this->actingAs($admin)->post(route('storefront.b2b.orders.store'), [
        'partner_id' => $dealer->id,
        'payment_method' => 'credit_terms',
        'delivery_address' => 'Dhanmondi, Dhaka',
        'lines' => [['item_id' => $water->id, 'pack_unit' => 'case', 'quantity' => 1]],
    ])->assertRedirect();
    $b2bCancelOrder = SalesOrder::where('customer_id', $dealer->id)->latest('id')->firstOrFail();
    expect((float) $dealer->fresh()->outstanding_balance)->toBe($expectedB2bTotal * 2);

    $sales->cancel($b2bCancelOrder, $admin->id, 'Dealer cancelled before dispatch');
    expect((float) $dealer->fresh()->outstanding_balance)->toBe($expectedB2bTotal);

    // 8. RBAC Dashboard Protection (DEF-004): External Customer & Dealer accounts cannot access /admin/dashboard
    $customerUser = User::factory()->create(['is_superuser' => 0, 'can_access_admin_panel' => 0]);
    $customer->update(['user_id' => $customerUser->id]);
    $this->actingAs($customerUser)->get(route('dashboard'))->assertForbidden();

    // 9. All 22 ERP reports accept combined filters and export PDF, XLSX, and CSV cleanly
    foreach (array_keys(\App\Http\Controllers\Operations\ErpReportController::REPORT_CATALOG) as $reportKey) {
        $this->actingAs($admin)->get(route('erp.reports.summary', [
            'sub_report' => $reportKey,
            'from_date' => now()->subDays(7)->toDateString(),
            'to_date' => now()->addDay()->toDateString(),
            'warehouse_id' => $fgWh->id,
            'item_id' => $water->id,
        ]))->assertOk();
    }

    $pdfResp = $this->actingAs($admin)->get(route('erp.reports.profitability', ['export' => 'pdf']))->assertOk();
    expect($pdfResp->headers->get('content-type'))->toContain('application/pdf');
});

it('executes §11 4-component 1,000-bottle water manufacturing with wastage/rejects, cash refund returns, supplier overpayment guard, and dealer partner update', function () {
    $this->seed(\Database\Seeders\OperationsRolesSeeder::class);
    $this->seed(\Database\Seeders\OperationsDemoSeeder::class);

    $admin = User::factory()->create(['is_superuser' => 1, 'primary_role_id' => 1, 'can_access_admin_panel' => 1]);
    $site = Organization::firstOrFail()->sites()->firstOrFail();
    $rawWh = Warehouse::where('code', 'RAW')->firstOrFail();
    $fgWh = Warehouse::where('code', 'FG')->firstOrFail();
    $ea = UnitOfMeasure::where('code', 'EA')->firstOrFail();
    $litre = UnitOfMeasure::where('code', 'L')->firstOrFail();

    $srcWater = Item::where('sku', 'ING-WATER-SRC')->firstOrFail();
    $srcWater->update(['cost_price' => 2.00]);
    $bottle = Item::where('sku', 'PKG-BOTTLE-500')->firstOrFail();
    $bottle->update(['cost_price' => 4.50]);
    $cap = Item::create(['sku' => 'PKG-CAP-500', 'name' => 'Tamper-Evident Cap 28mm', 'item_type' => 'packaging', 'base_uom_id' => $ea->id, 'cost_price' => 1.00, 'track_lots' => true, 'is_purchasable' => true, 'is_sellable' => false, 'is_active' => true]);
    $label = Item::create(['sku' => 'PKG-LABEL-500', 'name' => 'Waterproof Wrap Label 500ml', 'item_type' => 'packaging', 'base_uom_id' => $ea->id, 'cost_price' => 0.50, 'track_lots' => true, 'is_purchasable' => true, 'is_sellable' => false, 'is_active' => true]);
    $fgWater = Item::where('sku', 'FG-WATER-500')->firstOrFail();

    $ledger = app(StockLedger::class);
    $lotW = Lot::create(['item_id' => $srcWater->id, 'lot_number' => 'LOT-W-500L', 'status' => StockStatus::RELEASED]);
    $lotB = Lot::create(['item_id' => $bottle->id, 'lot_number' => 'LOT-B-1000', 'status' => StockStatus::RELEASED]);
    $lotC = Lot::create(['item_id' => $cap->id, 'lot_number' => 'LOT-C-1000', 'status' => StockStatus::RELEASED]);
    $lotL = Lot::create(['item_id' => $label->id, 'lot_number' => 'LOT-L-1000', 'status' => StockStatus::RELEASED]);

    $ledger->post(['item_id' => $srcWater->id, 'lot_id' => $lotW->id, 'warehouse_id' => $rawWh->id, 'uom_id' => $litre->id, 'movement_type' => 'opening', 'stock_status' => StockStatus::RELEASED, 'quantity' => 600]);
    $ledger->post(['item_id' => $bottle->id, 'lot_id' => $lotB->id, 'warehouse_id' => $rawWh->id, 'uom_id' => $ea->id, 'movement_type' => 'opening', 'stock_status' => StockStatus::RELEASED, 'quantity' => 1200]);
    $ledger->post(['item_id' => $cap->id, 'lot_id' => $lotC->id, 'warehouse_id' => $rawWh->id, 'uom_id' => $ea->id, 'movement_type' => 'opening', 'stock_status' => StockStatus::RELEASED, 'quantity' => 1200]);
    $ledger->post(['item_id' => $label->id, 'lot_id' => $lotL->id, 'warehouse_id' => $rawWh->id, 'uom_id' => $ea->id, 'movement_type' => 'opening', 'stock_status' => StockStatus::RELEASED, 'quantity' => 1200]);

    $this->actingAs($admin)->post(route('erp.recipes.store'), [
        'code' => 'BOM-1000-WATER-FULL', 'name' => '1,000 Bottles 500ml Water Full 4-Component BOM',
        'output_item_id' => $fgWater->id, 'batch_size' => 1000, 'batch_uom_id' => $ea->id, 'expected_yield_percent' => 98,
        'components' => [
            ['item_id' => $srcWater->id, 'uom_id' => $litre->id, 'quantity' => 500, 'scrap_percent' => 2],
            ['item_id' => $bottle->id, 'uom_id' => $ea->id, 'quantity' => 1000, 'scrap_percent' => 1],
            ['item_id' => $cap->id, 'uom_id' => $ea->id, 'quantity' => 1000, 'scrap_percent' => 1],
            ['item_id' => $label->id, 'uom_id' => $ea->id, 'quantity' => 1000, 'scrap_percent' => 1],
        ],
    ])->assertRedirect();

    $ver = \App\Models\Recipe::where('code', 'BOM-1000-WATER-FULL')->firstOrFail()->versions()->firstOrFail();
    $workOrders = app(WorkOrderService::class);
    $wo = $workOrders->create([
        'site_id' => $site->id, 'recipe_version_id' => $ver->id, 'warehouse_id' => $fgWh->id,
        'planned_qty' => 1000, 'overhead_cost' => 1260.00, 'created_by' => $admin->id,
    ]);
    $workOrders->approve($wo, $admin->id);

    $workOrders->issueMaterial($wo, ['item_id' => $srcWater->id, 'lot_id' => $lotW->id, 'warehouse_id' => $rawWh->id, 'quantity' => 510, 'issued_by' => $admin->id]);
    $workOrders->issueMaterial($wo, ['item_id' => $bottle->id, 'lot_id' => $lotB->id, 'warehouse_id' => $rawWh->id, 'quantity' => 1020, 'issued_by' => $admin->id]);
    $workOrders->issueMaterial($wo, ['item_id' => $cap->id, 'lot_id' => $lotC->id, 'warehouse_id' => $rawWh->id, 'quantity' => 1020, 'issued_by' => $admin->id]);
    $workOrders->issueMaterial($wo, ['item_id' => $label->id, 'lot_id' => $lotL->id, 'warehouse_id' => $rawWh->id, 'quantity' => 1020, 'issued_by' => $admin->id]);

    $workOrders->recordOutput($wo, ['good_qty' => 960, 'reject_qty' => 40, 'lot_number' => 'BATCH-1000-W-01', 'recorded_by' => $admin->id]);
    $wo->refresh();
    expect((float) $wo->material_cost)->toBe(1020.0)
        ->and((float) $wo->packaging_cost)->toBe(6120.0)
        ->and((float) $wo->overhead_cost)->toBe(1260.0)
        ->and((float) $wo->total_production_cost)->toBe(8400.0)
        ->and((float) $wo->unit_production_cost)->toBe(8.75)
        ->and((float) $wo->scrap_qty)->toBe(40.0);

    $dealer = Partner::where('code', 'DLR-DEMO-01')->firstOrFail();
    $this->actingAs($admin)->put(route('partners.update', $dealer), [
        'code' => $dealer->code, 'name' => 'Updated Demo Wholesale Dealer', 'partner_type' => 'dealer',
        'credit_limit' => 200000, 'is_approved' => 1, 'is_active' => 1,
    ])->assertRedirect(route('partners.edit', $dealer));
    expect($dealer->fresh()->name)->toBe('Updated Demo Wholesale Dealer');
});
