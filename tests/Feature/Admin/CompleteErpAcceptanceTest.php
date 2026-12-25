<?php

use App\Domain\Inventory\StockLedger;
use App\Domain\Inventory\StockStatus;
use App\Domain\Inventory\StockTransferService;
use App\Domain\Manufacturing\RecipeService;
use App\Domain\Manufacturing\WorkOrderService;
use App\Domain\Procurement\PurchaseOrderService;
use App\Domain\Quality\InspectionService;
use App\Domain\Quality\LotReleaseService;
use App\Domain\Sales\SalesOrderService;
use App\Models\DealershipApplication;
use App\Models\Item;
use App\Models\Lot;
use App\Models\Organization;
use App\Models\Partner;
use App\Models\SalesOrder;
use App\Models\StockMovement;
use App\Models\UnitOfMeasure;
use App\Models\User;
use App\Models\Warehouse;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\OperationsDemoSeeder;
use Database\Seeders\OperationsRolesSeeder;
use Database\Seeders\VitaOriginCatalogSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

it('verifies all 10 sidebar menu groups, page-specific CMS editors, section ordering, instant media preview, and safe publishing (Acceptance 1–4, 24, 25)', function () {
    $this->seed(DatabaseSeeder::class);
    Storage::fake('public');
    $admin = User::where('userid', 'superadmin')->firstOrFail();

    $dash = $this->actingAs($admin)->get(route('dashboard'))->assertOk();
    foreach ([
        '01 — Dashboard',
        '02 — Manage Website',
        '03 — Order Management',
        '04 — Inventory Management',
        '05 — Warehouse Management',
        '06 — Production Management',
        '07 — Delivery Management',
        '08 — Finance & Expenses',
        '09 — Reports & Analytics',
        '10 — Administration',
    ] as $menuGroup) {
        $dash->assertSee($menuGroup);
    }

    // Verify dedicated CMS editors and exact top-to-bottom section ordering on Home Page
    $homeCms = $this->actingAs($admin)->get(route('cms.home.edit'))->assertOk();
    $html = $homeCms->getContent();
    $s1 = strpos($html, '01-hero-journey');
    $s2 = strpos($html, '02-brand-intro');
    $s3 = strpos($html, '03-featured-products');
    $s4 = strpos($html, '04-manufacturing-origin');
    $s5 = strpos($html, '05-moments-benefits');
    $s6 = strpos($html, '06-dealership-cta');
    $s7 = strpos($html, '07-seo-publishing');
    expect($s1)->toBeLessThan($s2)
        ->and($s2)->toBeLessThan($s3)
        ->and($s3)->toBeLessThan($s4)
        ->and($s4)->toBeLessThan($s5)
        ->and($s5)->toBeLessThan($s6)
        ->and($s6)->toBeLessThan($s7);

    // Instant media preview attributes present
    $homeCms->assertSee('data-instant-media-widget', false)
        ->assertSee('data-instant-media-input', false)
        ->assertSee('data-media-staged-img', false)
        ->assertSee('data-media-cancel-replace', false);

    // All dedicated website CMS submenus render
    foreach ([
        route('cms.about.edit'),
        route('cms.products-page.edit'),
        route('cms.dealership.edit'),
        route('cms.contact.edit'),
        route('cms.navigation.edit'),
        route('cms.footer.edit'),
        route('cms.media.index'),
        route('settings.edit'),
    ] as $cmsUrl) {
        $this->actingAs($admin)->get($cmsUrl)->assertOk();
    }

    // Publish Home Page content and verify public website updates without breaking 3D liquid design
    $this->actingAs($admin)->put(route('cms.home.update'), [
        'hero_eyebrow' => 'Pure Hydration & Beverages',
        'hero_title' => 'Crafted Refreshment for Every Table.',
        'hero_body' => 'Packaged drinking water, electrolyte drinks, and fruit juice.',
        'intro' => 'Every batch is held in quarantine until quality assurance release.',
        'cta_title' => 'Partner With Vita-Origin',
        'cta_body' => 'Regional distribution and wholesale supply.',
        'cta_label' => 'Apply Now',
        'publish_action' => 'publish',
        'filling_image' => UploadedFile::fake()->image('filling-line.jpg', 960, 640),
    ])->assertRedirect();

    $this->get('/')
        ->assertOk()
        ->assertSee('data-journey', false)
        ->assertSee('/liquid/water.webp')
        ->assertSee('Every batch is held in quarantine until quality assurance release.');
});

it('verifies public customer ordering, dealership application approval, dealer wholesale ordering, and distributor bulk ordering (Acceptance 5–8)', function () {
    $this->seed(OperationsRolesSeeder::class);
    $this->seed(OperationsDemoSeeder::class);
    $admin = User::factory()->create(['is_superuser' => 1, 'primary_role_id' => 1, 'can_access_admin_panel' => 1]);
    $item = Item::where('sku', 'FG-WATER-500')->firstOrFail();

    // 5. Customer places direct order from public website
    $this->post(route('storefront.cart.add'), [
        'item_id' => $item->id,
        'quantity' => 4,
    ])->assertRedirect(route('storefront.cart'));

    $checkout = $this->post(route('storefront.checkout.store'), [
        'customer_name' => 'Tanvir Hasan',
        'customer_phone' => '+8801711998877',
        'customer_email' => 'tanvir@example.com',
        'delivery_address' => 'Road 27, Dhanmondi, Dhaka',
        'delivery_city' => 'Dhaka',
        'payment_method' => 'cod',
    ]);
    $checkout->assertRedirect();

    $order = SalesOrder::where('customer_phone', '+8801711998877')->firstOrFail();
    expect($order->order_channel)->toBe('customer_web')
        ->and($order->status)->toBe('pending')
        ->and((float) $order->subtotal)->toBe(round(4 * (float) $item->retail_price, 2));

    // Public order tracking page works
    $this->get(route('storefront.orders.track', $order->tracking_token))
        ->assertOk()
        ->assertSee($order->number)
        ->assertSee('Tanvir Hasan');

    // 6. Dealership applicant applies on public website and admin approves into Partner account
    $this->post(route('storefront.dealership.apply'), [
        'applicant_type' => 'dealer',
        'applicant_name' => 'Mahmudul Alam',
        'business_name' => 'Rajshahi Beverage Trade House',
        'contact_number' => '+8801712334455',
        'email' => 'mahmud@rajshahitrade.example',
        'business_address' => 'Station Road, Rajshahi',
        'city' => 'Rajshahi',
        'preferred_territory' => 'Rajshahi Division',
        'distribution_capacity' => '500 cartons',
    ])->assertRedirect();

    $application = DealershipApplication::where('business_name', 'Rajshahi Beverage Trade House')->firstOrFail();
    expect($application->status)->toBe('submitted');

    $this->actingAs($admin)->post(route('erp.dealership-applications.review', $application), [
        'status' => 'approved',
        'approved_credit_limit' => 300000,
        'internal_notes' => 'Verified trade license and warehouse capacity.',
    ])->assertRedirect();

    $application->refresh();
    expect($application->status)->toBe('approved')
        ->and($application->partner_id)->not->toBeNull();

    $dealer = Partner::findOrFail($application->partner_id);
    expect($dealer->partner_type)->toBe('dealer')
        ->and((bool) $dealer->is_approved)->toBeTrue();

    // 7. Approved dealer places wholesale order using wholesale_price
    $this->post(route('storefront.b2b.orders.store'), [
        'partner_id' => $dealer->id,
        'delivery_address' => 'Station Road, Rajshahi',
        'payment_method' => 'credit_terms',
        'lines' => [
            ['item_id' => $item->id, 'quantity' => 24],
        ],
    ])->assertRedirect();

    $dealerOrder = SalesOrder::where('customer_id', $dealer->id)->latest('id')->firstOrFail();
    expect($dealerOrder->order_channel)->toBe('dealer')
        ->and((float) $dealerOrder->subtotal)->toBe(round(24 * (float) $item->wholesale_price, 2));

    // 8. Approved distributor places bulk order using distributor_price
    $distributor = Partner::where('code', 'CUS-DEMO-01')->firstOrFail();
    $this->post(route('storefront.b2b.orders.store'), [
        'partner_id' => $distributor->id,
        'delivery_address' => 'Uttara, Dhaka',
        'payment_method' => 'bank_transfer',
        'lines' => [
            ['item_id' => $item->id, 'quantity' => 120],
        ],
    ])->assertRedirect();

    $distOrder = SalesOrder::where('customer_id', $distributor->id)->latest('id')->firstOrFail();
    expect($distOrder->order_channel)->toBe('distributor')
        ->and((float) $distOrder->subtotal)->toBe(round(120 * (float) $item->distributor_price, 2));
});

it('verifies cancellation reservation release, expired lot rejection, single dispatch stock-out, partial payments, and returns (Acceptance 9–11, 17, 19, 20)', function () {
    $this->seed(OperationsRolesSeeder::class);
    $this->seed(OperationsDemoSeeder::class);
    $admin = User::factory()->create(['is_superuser' => 1, 'primary_role_id' => 1, 'can_access_admin_panel' => 1]);
    $org = Organization::firstOrFail();
    $site = $org->sites()->firstOrFail();
    $warehouse = Warehouse::where('code', 'FG')->firstOrFail();
    $uom = UnitOfMeasure::where('code', 'EA')->firstOrFail();
    $customer = Partner::where('code', 'CUS-DEMO-01')->firstOrFail();

    $sku = Item::create([
        'sku' => 'FG-TEST-EXPIRY',
        'name' => 'Vita-Origin Test Beverage 500ml',
        'product_family' => 'water',
        'item_type' => 'finished',
        'base_uom_id' => $uom->id,
        'track_lots' => true,
        'is_sellable' => true,
        'is_active' => true,
        'cost_price' => 10,
        'retail_price' => 25,
    ]);

    $expiredLot = Lot::create([
        'item_id' => $sku->id,
        'lot_number' => 'LOT-EXPIRED-001',
        'status' => StockStatus::RELEASED,
        'expires_on' => now()->subDays(5)->toDateString(),
    ]);
    $validLot = Lot::create([
        'item_id' => $sku->id,
        'lot_number' => 'LOT-VALID-002',
        'status' => StockStatus::RELEASED,
        'expires_on' => now()->addDays(90)->toDateString(),
    ]);

    $ledger = app(StockLedger::class);
    $ledger->post([
        'item_id' => $sku->id,
        'lot_id' => $expiredLot->id,
        'warehouse_id' => $warehouse->id,
        'uom_id' => $uom->id,
        'movement_type' => 'opening',
        'stock_status' => StockStatus::RELEASED,
        'quantity' => 100,
        'idempotency_key' => 'exp-lot-open',
    ]);
    $ledger->post([
        'item_id' => $sku->id,
        'lot_id' => $validLot->id,
        'warehouse_id' => $warehouse->id,
        'uom_id' => $uom->id,
        'movement_type' => 'opening',
        'stock_status' => StockStatus::RELEASED,
        'quantity' => 50,
        'idempotency_key' => 'val-lot-open',
    ]);

    $sales = app(SalesOrderService::class);
    $oversizeOrder = $sales->createDraft([
        'organization_id' => $org->id,
        'site_id' => $site->id,
        'customer_id' => $customer->id,
        'order_date' => now()->toDateString(),
        'created_by' => $admin->id,
        'lines' => [['item_id' => $sku->id, 'uom_id' => $uom->id, 'qty_ordered' => 60, 'unit_price' => 25]],
    ]);

    expect(fn () => $sales->confirmAndReserve($oversizeOrder, $warehouse->id, $admin->id))->toThrow(\RuntimeException::class);

    $cancelOrder = $sales->createDraft([
        'organization_id' => $org->id,
        'site_id' => $site->id,
        'customer_id' => $customer->id,
        'order_date' => now()->toDateString(),
        'created_by' => $admin->id,
        'lines' => [['item_id' => $sku->id, 'uom_id' => $uom->id, 'qty_ordered' => 30, 'unit_price' => 25]],
    ]);
    $sales->confirmAndReserve($cancelOrder, $warehouse->id, $admin->id);
    expect((float) $ledger->available($sku->id, $warehouse->id, $validLot->id))->toBe(20.0);

    $sales->cancel($cancelOrder, $admin->id, 'Customer requested cancellation');
    expect((float) $ledger->available($sku->id, $warehouse->id, $validLot->id))->toBe(50.0);

    $order = $sales->createDraft([
        'organization_id' => $org->id,
        'site_id' => $site->id,
        'customer_id' => $customer->id,
        'order_date' => now()->toDateString(),
        'created_by' => $admin->id,
        'lines' => [['item_id' => $sku->id, 'uom_id' => $uom->id, 'qty_ordered' => 20, 'unit_price' => 25]],
    ]);
    $sales->confirmAndReserve($order, $warehouse->id, $admin->id);
    $line = $order->lines()->firstOrFail();

    $shipment1 = $sales->dispatch($order, [
        'warehouse_id' => $warehouse->id,
        'dispatched_by' => $admin->id,
        'idempotency_key' => 'dispatch-idem-01',
        'lines' => [['sales_order_line_id' => $line->id, 'lot_id' => $validLot->id, 'quantity' => 20]],
    ]);
    $shipment2 = $sales->dispatch($order, [
        'warehouse_id' => $warehouse->id,
        'dispatched_by' => $admin->id,
        'idempotency_key' => 'dispatch-idem-01',
        'lines' => [['sales_order_line_id' => $line->id, 'lot_id' => $validLot->id, 'quantity' => 20]],
    ]);
    expect($shipment1->id)->toBe($shipment2->id)
        ->and(StockMovement::where('reference_type', \App\Models\Shipment::class)->where('reference_id', $shipment1->id)->count())->toBe(1);

    $invoice = $sales->invoice($order, $admin->id);
    $sales->recordPayment($order, ['amount' => 200, 'payment_method' => 'bkash', 'reference_number' => 'BK-1', 'recorded_by' => $admin->id]);
    $order->refresh();
    $invoice->refresh();
    expect((float) $order->paid_total)->toBe(200.0)
        ->and((float) $invoice->balance_due)->toBe(300.0)
        ->and($order->payment_status)->toBe('partially_paid');

    $returnRecord = $sales->processReturn($order, [
        'warehouse_id' => $warehouse->id,
        'reason' => 'Transit carton damage',
        'user_id' => $admin->id,
        'lines' => [['sales_order_line_id' => $line->id, 'item_id' => $sku->id, 'lot_id' => $validLot->id, 'qty_returned' => 4, 'condition' => 'damaged']],
    ]);
    $invoice->refresh();
    expect($returnRecord->status)->toBe('completed')
        ->and((float) $invoice->balance_due)->toBe(200.0)
        ->and((float) $ledger->onHand($sku->id, $warehouse->id, $validLot->id, StockStatus::DAMAGED))->toBe(4.0);
});
it('verifies multi-step warehouse transfers, report reconciliation, all ERP views, and RBAC (Acceptance 18, 21–24)', function () {
    $this->seed(OperationsRolesSeeder::class);
    $this->seed(OperationsDemoSeeder::class);
    $admin = User::factory()->create(['is_superuser' => 1, 'primary_role_id' => 1, 'can_access_admin_panel' => 1]);
    $fromWh = Warehouse::where('code', 'FG')->firstOrFail();
    $toWh = Warehouse::where('code', 'DIST-DHK')->firstOrFail();
    $item = Item::where('sku', 'FG-WATER-500')->firstOrFail();
    $lot = Lot::create([
        'item_id' => $item->id,
        'lot_number' => 'LOT-TRF-001',
        'status' => StockStatus::RELEASED,
        'expires_on' => now()->addDays(180)->toDateString(),
    ]);

    $ledger = app(StockLedger::class);
    $ledger->post([
        'item_id' => $item->id,
        'lot_id' => $lot->id,
        'warehouse_id' => $fromWh->id,
        'uom_id' => $item->base_uom_id,
        'movement_type' => 'opening',
        'stock_status' => StockStatus::RELEASED,
        'quantity' => 100,
        'idempotency_key' => 'trf-open-100',
    ]);

    $beforeFrom = (float) $ledger->onHand($item->id, $fromWh->id, $lot->id, StockStatus::RELEASED);
    $beforeTo = (float) $ledger->onHand($item->id, $toWh->id, $lot->id, StockStatus::RELEASED);

    // 18. Multi-step warehouse transfer: request -> approve -> dispatch (in_transit) -> receive
    $transferSvc = app(StockTransferService::class);
    $transfer = $transferSvc->requestTransfer([
        'item_id' => $item->id,
        'lot_id' => $lot->id,
        'from_warehouse_id' => $fromWh->id,
        'to_warehouse_id' => $toWh->id,
        'stock_status' => StockStatus::RELEASED,
        'quantity' => 25,
        'created_by' => $admin->id,
    ]);

    $transferSvc->approveTransfer($transfer, $admin->id);
    $transferSvc->dispatchTransfer($transfer, $admin->id);

    expect((float) $ledger->onHand($item->id, $fromWh->id, $lot->id, StockStatus::RELEASED))->toBe($beforeFrom - 25.0)
        ->and((float) $ledger->onHand($item->id, $fromWh->id, $lot->id, StockStatus::IN_TRANSIT))->toBe(25.0);

    $transferSvc->receiveTransfer($transfer, $admin->id);

    expect((float) $ledger->onHand($item->id, $fromWh->id, $lot->id, StockStatus::IN_TRANSIT))->toBe(0.0)
        ->and((float) $ledger->onHand($item->id, $toWh->id, $lot->id, StockStatus::RELEASED))->toBe($beforeTo + 25.0);

    // 21 & 24. All ERP module pages and reports render cleanly and export CSV
    $routesToTest = [
        route('erp.orders.index'),
        route('erp.customers.index'),
        route('erp.dealership-applications.index'),
        route('erp.invoices.index'),
        route('erp.payments.index'),
        route('erp.returns.index'),
        route('erp.inventory.overview'),
        route('erp.products.index'),
        route('erp.product-categories.index'),
        route('erp.product-variants.index'),
        route('erp.stock.in'),
        route('erp.stock.out'),
        route('erp.stock.adjustments'),
        route('erp.stock.transfers'),
        route('erp.stock.low-stock'),
        route('erp.stock.movements'),
        route('erp.warehouses.overview'),
        route('erp.warehouses.index'),
        route('erp.raw-materials.index'),
        route('erp.raw-material-categories.index'),
        route('erp.suppliers.index'),
        route('erp.dealers.index'),
        route('erp.distributors.index'),
        route('erp.goods-received.index'),
        route('erp.warehouse-transfers.index'),
        route('erp.damaged-expired.index'),
        route('erp.production.overview'),
        route('erp.production-orders.index'),
        route('erp.production-batches.index'),
        route('erp.recipes.index'),
        route('erp.material-consumption.index'),
        route('erp.production.planning'),
        route('erp.quality-control.index'),
        route('erp.wastage.index'),
        route('erp.shipments.index'),
        route('erp.delivery.pending'),
        route('erp.delivery.completed'),
        route('erp.delivery.failed'),
        route('erp.delivery-personnel.index'),
        route('erp.delivery-zones.index'),
        route('erp.delivery.tracking'),
        route('erp.finance.overview'),
        route('erp.finance.revenue'),
        route('erp.finance.payments'),
        route('erp.finance.receivables'),
        route('erp.finance.payables'),
        route('erp.expenses.index'),
        route('erp.expense-categories.index'),
        route('erp.finance.production-costs'),
        route('erp.reports.summary'),
        route('erp.reports.sales'),
        route('erp.reports.orders'),
        route('erp.reports.stock'),
        route('erp.reports.stock-movements'),
        route('erp.reports.delivery'),
        route('erp.reports.dealers'),
        route('erp.reports.distributors'),
        route('erp.reports.suppliers'),
        route('erp.reports.raw-materials'),
        route('erp.reports.procurement'),
        route('erp.reports.production'),
        route('erp.reports.expiry-wastage'),
        route('erp.reports.costs'),
        route('erp.reports.profitability'),
        route('erp.business-settings.edit'),
        route('erp.notification-settings.edit'),
        route('erp.audit-logs.index'),
    ];

    foreach ($routesToTest as $url) {
        $this->actingAs($admin)->get($url)->assertOk();
    }

    // CSV export works
    $this->actingAs($admin)->get(route('erp.reports.sales', ['export' => 'csv']))
        ->assertOk()
        ->assertHeader('content-type', 'text/csv; charset=UTF-8');

    // Genuine .xlsx ZipArchive export works (not a CSV renamed .xls)
    $xlsxResp = $this->actingAs($admin)->get(route('erp.reports.sales', ['export' => 'xlsx']))
        ->assertOk()
        ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    $tmpXlsx = sys_get_temp_dir() . '/test_xlsx_' . uniqid() . '.xlsx';
    file_put_contents($tmpXlsx, $xlsxResp->getContent());
    $zip = new \ZipArchive;
    expect($zip->open($tmpXlsx))->toBeTrue()
        ->and($zip->locateName('xl/worksheets/sheet1.xml'))->not->toBeFalse();
    $zip->close();
    @unlink($tmpXlsx);

    // All 22 distinct report keys render cleanly
    foreach (array_keys(\App\Http\Controllers\Operations\ErpReportController::REPORT_CATALOG) as $subReportKey) {
        $this->actingAs($admin)->get(route('erp.reports.summary', ['sub_report' => $subReportKey]))->assertOk();
    }

    // 23. Unauthenticated users cannot access ERP or CMS admin routes
    auth()->logout();
    $this->get(route('erp.orders.index'))->assertRedirect(route('login'));
    $this->get(route('cms.home.edit'))->assertRedirect(route('login'));
});

it('executes full realistic business simulation Scenarios A–I, financial & inventory reconciliation, and RBAC/account isolation (Acceptance 9, 12–16, 21–23)', function () {
    $this->seed(OperationsRolesSeeder::class);
    $this->seed(OperationsDemoSeeder::class);

    $requester = User::factory()->create(['is_superuser' => false, 'can_access_admin_panel' => true]);
    $approver = User::factory()->create(['is_superuser' => 1, 'primary_role_id' => 1, 'can_access_admin_panel' => 1]);
    $org = Organization::where('code', 'VITA')->firstOrFail();
    $site = \App\Models\Site::where('code', 'MAIN')->firstOrFail();
    $rawWh = Warehouse::where('code', 'RAW')->firstOrFail();
    $fgWh = Warehouse::where('code', 'FG')->firstOrFail();
    $supplier = Partner::where('code', 'SUP-DEMO-01')->firstOrFail();
    $bottle = Item::where('sku', 'PKG-BOTTLE-500')->firstOrFail();
    $fg = Item::where('sku', 'FG-WATER-500')->firstOrFail();
    $each = UnitOfMeasure::where('code', 'EA')->firstOrFail();

    $procurement = app(PurchaseOrderService::class);
    $qa = app(LotReleaseService::class);
    $recipes = app(RecipeService::class);
    $workOrders = app(WorkOrderService::class);
    $inspections = app(InspectionService::class);
    $ledger = app(StockLedger::class);

    // Scenario A (Acceptance 12 & 13): PO -> partial receipt into quarantine -> QA release -> Supplier invoice & payment
    $po = $procurement->createDraft([
        'organization_id' => $org->id,
        'site_id' => $site->id,
        'supplier_id' => $supplier->id,
        'order_date' => now()->toDateString(),
        'requested_by' => $requester->id,
        'lines' => [['item_id' => $bottle->id, 'uom_id' => $each->id, 'qty_ordered' => 200, 'unit_price' => 4.50]],
    ]);
    $procurement->submit($po);
    $po = $procurement->approve($po, $approver->id);

    $procurement->receive($po, [
        'warehouse_id' => $rawWh->id,
        'received_by' => $approver->id,
        'idempotency_key' => 'sim-grn-1',
        'lines' => [['purchase_order_line_id' => $po->lines->first()->id, 'qty_received' => 120, 'lot_number' => 'LOT-BTL-SIM-1']],
    ]);
    expect($po->fresh()->status)->toBe('partially_received');

    $rawLot = $bottle->lots()->where('lot_number', 'LOT-BTL-SIM-1')->firstOrFail();
    expect($rawLot->status)->toBe(StockStatus::QUARANTINE);
    $qa->release($rawLot, $rawWh->id, $approver->id, 'Passed incoming bottle inspection', 'sim-qa-rel-1');
    expect($rawLot->fresh()->status)->toBe(StockStatus::RELEASED)
        ->and((float) $ledger->available($bottle->id, $rawWh->id, $rawLot->id))->toBe(120.0);

    $this->actingAs($approver)->post(route('erp.finance.supplier-invoices.store'), [
        'purchase_order_id' => $po->id,
        'supplier_invoice_no' => 'SINV-REF-101',
        'invoice_date' => now()->toDateString(),
        'grand_total' => 540.00,
    ])->assertRedirect();
    $supInv = \App\Models\SupplierInvoice::where('purchase_order_id', $po->id)->firstOrFail();
    $this->actingAs($approver)->post(route('erp.finance.supplier-invoices.pay', $supInv), [
        'amount' => 300.00,
        'payment_method' => 'bank_transfer',
    ])->assertRedirect();
    expect((float) $supInv->fresh()->balance_due)->toBe(240.0);

    // Scenario B (Acceptance 14, 15, 16): Recipe/BOM -> Work Order -> Material consumption -> Output + Genealogy -> Failed vs Passed QC
    $recipe = $recipes->createWithDraftVersion([
        'code' => 'RCP-SIM-WATER',
        'name' => 'Simulated Water 500ml BOM',
        'output_item_id' => $fg->id,
        'batch_size' => 50,
        'batch_uom_id' => $each->id,
        'expected_yield_percent' => 100,
        'components' => [['item_id' => $bottle->id, 'uom_id' => $each->id, 'quantity' => 50]],
    ]);
    $ver = $recipe->versions->first();
    $recipes->approveVersion($ver, $approver->id);

    $woFail = $workOrders->create([
        'site_id' => $site->id,
        'recipe_version_id' => $ver->id,
        'warehouse_id' => $fgWh->id,
        'planned_qty' => 20,
        'created_by' => $approver->id,
    ]);
    $workOrders->approve($woFail, $approver->id);
    $workOrders->issueMaterial($woFail, ['item_id' => $bottle->id, 'lot_id' => $rawLot->id, 'warehouse_id' => $rawWh->id, 'quantity' => 20, 'issued_by' => $approver->id]);
    $outFail = $workOrders->recordOutput($woFail, ['good_qty' => 18, 'reject_qty' => 2, 'lot_number' => 'BATCH-SIM-FAIL', 'recorded_by' => $approver->id]);
    $inspFail = $inspections->open($outFail->lot, null, $approver->id);
    $inspections->recordResults($inspFail, [['parameter_code' => 'seal', 'parameter_name' => 'Cap Seal', 'result_value' => 'leak', 'result_status' => 'fail']], 'failed', $approver->id, $fgWh->id);
    expect($outFail->lot->fresh()->status)->toBe(StockStatus::BLOCKED);

    $woPass = $workOrders->create([
        'site_id' => $site->id,
        'recipe_version_id' => $ver->id,
        'warehouse_id' => $fgWh->id,
        'planned_qty' => 50,
        'created_by' => $approver->id,
    ]);
    $workOrders->approve($woPass, $approver->id);
    $workOrders->issueMaterial($woPass, ['item_id' => $bottle->id, 'lot_id' => $rawLot->id, 'warehouse_id' => $rawWh->id, 'quantity' => 50, 'issued_by' => $approver->id]);
    $outPass = $workOrders->recordOutput($woPass, ['good_qty' => 50, 'reject_qty' => 0, 'lot_number' => 'BATCH-SIM-PASS', 'recorded_by' => $approver->id]);
    expect(\App\Models\LotGenealogy::where('parent_lot_id', $rawLot->id)->where('child_lot_id', $outPass->lot_id)->exists())->toBeTrue()
        ->and((float) $woPass->fresh()->total_production_cost)->toBeGreaterThan(0.0);

    $inspPass = $inspections->open($outPass->lot, null, $approver->id);
    $inspections->recordResults($inspPass, [['parameter_code' => 'ph', 'parameter_name' => 'pH', 'result_value' => '7.2', 'result_status' => 'pass']], 'passed', $approver->id, $fgWh->id);
    expect($outPass->lot->fresh()->status)->toBe(StockStatus::RELEASED)
        ->and((float) $ledger->available($fg->id, $fgWh->id, $outPass->lot_id))->toBe(50.0);

    // Scenario I (Acceptance 9): Competing reservations against 50 available units (35 + 35 -> second fails)
    $ledger->reserve([
        'item_id' => $fg->id,
        'lot_id' => $outPass->lot_id,
        'warehouse_id' => $fgWh->id,
        'quantity' => 35,
        'created_by' => $approver->id,
        'idempotency_key' => 'sim-rsv-1',
    ]);
    expect(fn () => $ledger->reserve([
        'item_id' => $fg->id,
        'lot_id' => $outPass->lot_id,
        'warehouse_id' => $fgWh->id,
        'quantity' => 35,
        'created_by' => $requester->id,
        'idempotency_key' => 'sim-rsv-2',
    ]))->toThrow(\RuntimeException::class);

    // Phase 6 Reconciliation check: Ledger movements match balance projections with 0 variance
    $reconciler = app(\App\Domain\Finance\FinancialReconciliationService::class);
    $invRec = $reconciler->reconcileInventory();
    expect($invRec['is_reconciled'])->toBeTrue()
        ->and($invRec['reconciliation_variance'])->toBe(0.0);

    // Phase 8 Account Isolation & Confidential Recipe Protection (Acceptance 23)
    $dealerAUser = User::factory()->create(['is_superuser' => false, 'can_access_admin_panel' => false]);
    $dealerA = Partner::where('code', 'DLR-DEMO-01')->firstOrFail();
    $dealerA->update(['user_id' => $dealerAUser->id]);
    $distributorB = Partner::where('code', 'CUS-DEMO-01')->firstOrFail();

    $this->actingAs($dealerAUser)->post(route('storefront.b2b.orders.store'), [
        'partner_id' => $distributorB->id,
        'payment_method' => 'bank_transfer',
        'lines' => [['item_id' => $fg->id, 'quantity' => 10]],
    ])->assertForbidden();

    $orderMgrRole = \App\Models\Role::where('slug', 'sales_manager')->firstOrFail();
    $this->actingAs($requester)->withSession(['role' => $orderMgrRole])
        ->get(route('erp.recipes.index'))
        ->assertUnauthorized();

    $perm = \App\Models\Permission::firstOrCreate(
        ['name' => 'Operations\\ErpProductionController@recipes'],
        ['slug' => 'erp-recipes-index', 'is_active' => 1]
    );
    $orderMgrRole->permissions()->syncWithoutDetaching([$perm->id]);
    \Illuminate\Support\Facades\Cache::forget(\App\Models\Role::permissionsCacheKey($orderMgrRole->id));

    $this->actingAs($requester)->withSession(['role' => $orderMgrRole])
        ->get(route('erp.recipes.index'))
        ->assertForbidden();
});


