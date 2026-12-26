<?php

use App\Domain\Inventory\StockLedger;
use App\Domain\Inventory\StockStatus;
use App\Domain\Sales\SalesOrderService;
use App\Models\BusinessConfiguration;
use App\Models\DealershipApplication;
use App\Models\Item;
use App\Models\Lot;
use App\Models\Partner;
use App\Models\SalesOrder;
use App\Models\User;
use App\Models\Warehouse;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\OperationsDemoSeeder;
use Database\Seeders\OperationsRolesSeeder;
use Database\Seeders\VitaOriginCatalogSeeder;

it('completes the full B2C individual customer shopping, cart, guest checkout, confirmation, tracking, and admin fulfillment journey (B2C Scenarios 1–14)', function () {
    $this->seed(DatabaseSeeder::class);
    $this->seed(VitaOriginCatalogSeeder::class);
    $this->seed(OperationsRolesSeeder::class);
    $this->seed(OperationsDemoSeeder::class);

    $admin = User::factory()->create(['is_superuser' => 1, 'primary_role_id' => 1, 'can_access_admin_panel' => 1]);
    $fgWh = Warehouse::where('code', 'FG')->firstOrFail();
    $waterItem = Item::where('sku', 'FG-WATER-500')->firstOrFail();
    $elecItem = Item::where('sku', 'FG-ELEC-500')->firstOrFail();

    $ledger = app(StockLedger::class);
    $waterLot = Lot::create(['item_id' => $waterItem->id, 'lot_number' => 'LOT-B2C-W1', 'status' => StockStatus::RELEASED, 'expires_on' => now()->addDays(180)->toDateString()]);
    $elecLot = Lot::create(['item_id' => $elecItem->id, 'lot_number' => 'LOT-B2C-E1', 'status' => StockStatus::RELEASED, 'expires_on' => now()->addDays(180)->toDateString()]);
    $ledger->post(['item_id' => $waterItem->id, 'lot_id' => $waterLot->id, 'warehouse_id' => $fgWh->id, 'uom_id' => $waterItem->base_uom_id, 'movement_type' => 'opening', 'stock_status' => StockStatus::RELEASED, 'quantity' => 200, 'idempotency_key' => 'b2c-w-200']);
    $ledger->post(['item_id' => $elecItem->id, 'lot_id' => $elecLot->id, 'warehouse_id' => $fgWh->id, 'uom_id' => $elecItem->base_uom_id, 'movement_type' => 'opening', 'stock_status' => StockStatus::RELEASED, 'quantity' => 100, 'idempotency_key' => 'b2c-e-100']);

    $this->get('/')->assertOk()->assertSee('data-cart-drawer-toggle', false)->assertSee('Add to Cart')->assertSee('Buy Now')->assertSee('product--borderless', false)->assertSee('editorial-bg-word', false)->assertSee('product-ground-shadow', false);
    $this->get(route('storefront.products.index', ['q' => 'Water', 'sort' => 'price_asc']))->assertOk()->assertSee('Drinking water')->assertSee('Add to Cart')->assertSee('gallery--borderless', false);
    $this->get('/products/drinking-water')->assertOk()->assertSee('data-detail-purchase-form', false)->assertSee('data-sticky-buy-bar', false)->assertSee('detail-commerce-card', false)->assertSee('editorial-bg-word--detail', false)->assertSee('Single Bottle')->assertSee('Carton')->assertSee('Case');

    $this->post(route('storefront.cart.add'), ['item_id' => $waterItem->id, 'pack_unit' => 'carton', 'variant_code' => '500ml', 'quantity' => 2])->assertRedirect(route('storefront.cart'));
    $this->post(route('storefront.cart.add'), ['item_id' => $elecItem->id, 'pack_unit' => 'bottle', 'quantity' => 6])->assertRedirect(route('storefront.cart'));

    // Verify dedicated Shopping Cart page (/order & /cart) has NO SKU dropdowns, NO business enquiry cards, and NO embedded checkout form
    $this->get(route('storefront.cart'))
        ->assertOk()
        ->assertSee($waterItem->name)
        ->assertSee($elecItem->name)
        ->assertSee('Proceed to Checkout')
        ->assertDontSee('Product SKU')
        ->assertDontSee('General Business Enquiries')
        ->assertDontSee('Distributor & Wholesale Applications');

    $this->get(route('storefront.cart.view'))->assertOk()->assertSee($waterItem->name);

    // Verify instant JSON quantity update & removal
    $jsonUpdate = $this->postJson(route('storefront.cart.update'), [
        'quantities' => [$waterItem->id . ':carton:500ml' => 1, $elecItem->id . ':bottle' => 4],
    ])->assertOk()->assertJsonPath('ok', true)->assertJsonPath('cart_count', 5);
    expect((float) $jsonUpdate->json('subtotal'))->toBe(420.0);

    // Verify dedicated Checkout page (/checkout) renders cleanly with Guest Checkout support and sticky Order Summary
    $this->get(route('storefront.checkout'))
        ->assertOk()
        ->assertSee('Checking out as a Guest')
        ->assertSee('Contact Information')
        ->assertSee('Delivery Address')
        ->assertSee('Payment Method')
        ->assertSee('Confirm & Place Order')
        ->assertDontSee('General Business Enquiries');

    $idemKey = 'b2c-checkout-idem-001';
    $checkoutPayload = [
        'customer_name' => 'Nusrat Jahan',
        'customer_email' => 'nusrat@example.com',
        'customer_phone' => '+8801711223344',
        'delivery_city' => 'Dhaka',
        'delivery_area' => 'Gulshan 2',
        'delivery_address' => 'House 14, Road 71, Gulshan 2, Dhaka',
        'delivery_instructions' => 'Leave with reception',
        'payment_method' => 'cod',
        'idempotency_key' => $idemKey,
    ];
    $order = null;
    $this->post(route('storefront.checkout.store'), $checkoutPayload)->assertRedirect();
    $this->post(route('storefront.checkout.store'), $checkoutPayload)->assertRedirect();
    expect(SalesOrder::where('idempotency_key', $idemKey)->count())->toBe(1);

    $order = SalesOrder::where('idempotency_key', $idemKey)->firstOrFail();
    expect($order->order_channel)->toBe('customer_web')
        ->and($order->status)->toBe('confirmed')
        ->and((float) $order->subtotal)->toBe(420.0)
        ->and((float) $ledger->available($waterItem->id, $fgWh->id, $waterLot->id))->toBe(188.0);

    // Stage 4: Dedicated Order Confirmation page (/order/confirmation/{token})
    $this->get(route('storefront.orders.confirmation', $order->tracking_token))
        ->assertOk()
        ->assertSee($order->number)
        ->assertSee('Thank you')
        ->assertSee('Nusrat Jahan')
        ->assertSee('Track Live Order Status')
        ->assertDontSee('General Business Enquiries');

    // Stage 5: Dedicated Order Tracking page (/track-order/{token} and reference lookup)
    $this->get(route('storefront.orders.track', $order->tracking_token))
        ->assertOk()
        ->assertSee($order->number)
        ->assertSee('Nusrat Jahan')
        ->assertSee('Confirmed & QA Lot Reserved')
        ->assertDontSee('General Business Enquiries');

    $this->get(route('storefront.orders.track', ['order_number' => $order->number, 'contact' => '01711223344']))
        ->assertOk()
        ->assertSee($order->number);

    // Empty cart visiting /checkout redirects back to /order
    $this->get(route('storefront.checkout'))->assertRedirect(route('storefront.cart'));

    // Buy Now redirects directly to /checkout
    $this->post(route('storefront.cart.add'), [
        'item_id' => $waterItem->id,
        'pack_unit' => 'bottle',
        'quantity' => 2,
        'buy_now' => 1,
    ])->assertRedirect(route('storefront.checkout'));
    $this->post(route('storefront.cart.clear'))->assertRedirect(route('storefront.cart'));
    $this->actingAs($admin)->get(route('erp.orders.customers'))->assertOk()->assertSee($order->number);

    $salesSvc = app(SalesOrderService::class);
    $dispatchLines = $order->lines->map(fn ($l) => [
        'sales_order_line_id' => $l->id,
        'lot_id' => $l->item_id === $waterItem->id ? $waterLot->id : $elecLot->id,
        'quantity' => (float) $l->qty_ordered,
    ])->all();
    $salesSvc->dispatch($order, ['warehouse_id' => $fgWh->id, 'dispatched_by' => $admin->id, 'idempotency_key' => 'b2c-disp-1', 'lines' => $dispatchLines]);
    $invoice = $salesSvc->invoice($order, $admin->id);
    $salesSvc->recordPayment($order, ['amount' => $invoice->grand_total, 'payment_method' => 'cod', 'recorded_by' => $admin->id]);

    expect($order->fresh()->status)->toBe('dispatched')
        ->and($invoice->fresh()->payment_status)->toBe('paid')
        ->and((float) $ledger->onHand($waterItem->id, $fgWh->id, $waterLot->id, StockStatus::RELEASED))->toBe(188.0);
});

it('completes the full B2B dealer application, admin approval, secure account activation, dealer portal login, wholesale catalog, bulk order, and fulfillment journey (B2B Scenarios 1–15)', function () {
    $this->seed(OperationsRolesSeeder::class);
    $this->seed(OperationsDemoSeeder::class);

    $admin = User::factory()->create(['is_superuser' => 1, 'primary_role_id' => 1, 'can_access_admin_panel' => 1]);
    $fgWh = Warehouse::where('code', 'FG')->firstOrFail();
    $waterItem = Item::where('sku', 'FG-WATER-500')->firstOrFail();
    $juiceItem = Item::where('sku', 'FG-JUICE-500')->firstOrFail();

    $ledger = app(StockLedger::class);
    $waterLot = Lot::create(['item_id' => $waterItem->id, 'lot_number' => 'LOT-B2B-W1', 'status' => StockStatus::RELEASED, 'expires_on' => now()->addDays(180)->toDateString()]);
    $juiceLot = Lot::create(['item_id' => $juiceItem->id, 'lot_number' => 'LOT-B2B-J1', 'status' => StockStatus::RELEASED, 'expires_on' => now()->addDays(180)->toDateString()]);
    $ledger->post(['item_id' => $waterItem->id, 'lot_id' => $waterLot->id, 'warehouse_id' => $fgWh->id, 'uom_id' => $waterItem->base_uom_id, 'movement_type' => 'opening', 'stock_status' => StockStatus::RELEASED, 'quantity' => 500, 'idempotency_key' => 'b2b-w-500']);
    $ledger->post(['item_id' => $juiceItem->id, 'lot_id' => $juiceLot->id, 'warehouse_id' => $fgWh->id, 'uom_id' => $juiceItem->base_uom_id, 'movement_type' => 'opening', 'stock_status' => StockStatus::RELEASED, 'quantity' => 500, 'idempotency_key' => 'b2b-j-500']);

    $this->get(route('storefront.dealership.index'))->assertOk()->assertSee('Become a Vita-Origin Dealer or Distributor')->assertSee('Dealer Sign In');

    $this->post(route('storefront.dealership.apply'), [
        'applicant_type' => 'dealer',
        'applicant_name' => 'Kamrul Hasan',
        'business_name' => 'Chattogram Metro Beverage Agency',
        'contact_number' => '+8801811445566',
        'email' => 'kamrul@ctgbeverage.example',
        'business_address' => 'Agrabad Commercial Area, Chattogram',
        'city' => 'Chattogram',
        'preferred_territory' => 'Chattogram Metro',
        'business_experience' => '6 years beverage wholesale',
        'distribution_capacity' => '800 cases/month',
    ])->assertRedirect();

    $app = DealershipApplication::where('email', 'kamrul@ctgbeverage.example')->firstOrFail();

    $this->actingAs($admin)->post(route('erp.dealership-applications.review', $app), [
        'status' => 'approved',
        'assigned_territory' => 'Chattogram Metro',
        'approved_credit_limit' => 50000,
        'approved_payment_terms' => 'Net 15',
    ])->assertRedirect();

    $app->refresh();
    $dealerPartner = Partner::findOrFail($app->partner_id);
    $activationToken = BusinessConfiguration::getValue('partner_activation_token_' . $dealerPartner->id);
    expect($activationToken)->not->toBeEmpty();

    auth()->logout();
    $this->get(route('storefront.dealer.activate', $activationToken))->assertOk()->assertSee($dealerPartner->name);

    $this->post(route('storefront.dealer.activate.store', $activationToken), [
        'password' => 'DealerPass123!',
        'password_confirmation' => 'DealerPass123!',
    ])->assertRedirect(route('storefront.dealer.dashboard'));

    $this->get(route('storefront.dealer.activate', $activationToken))->assertNotFound();

    auth()->logout();
    $this->post('/login', ['userid' => 'kamrul@ctgbeverage.example', 'password' => 'DealerPass123!'])
        ->assertRedirect(route('storefront.dealer.dashboard'));

    $this->get(route('storefront.dealer.dashboard'))->assertOk()->assertSee($dealerPartner->code)->assertSee('50,000.00')->assertSee('16.00')->assertSee('44.00');

    // MOQ validation: ordering 6 bottles (< 24 MOQ) fails
    $this->post(route('storefront.dealer.orders.store'), [
        'payment_method' => 'credit_terms',
        'delivery_address' => 'Agrabad, Chattogram',
        'lines' => [['item_id' => $waterItem->id, 'pack_unit' => 'bottle', 'quantity' => 6]],
    ])->assertSessionHasErrors('lines');

    // Multi-product bulk order: 2 cases water (48 * 16 = 768) + 1 carton juice (12 * 44 = 528) = 1,296 BDT
    $this->post(route('storefront.dealer.orders.store'), [
        'payment_method' => 'credit_terms',
        'po_reference' => 'CTG-PO-9001',
        'delivery_address' => 'Agrabad Commercial Area, Chattogram',
        'lines' => [
            ['item_id' => $waterItem->id, 'pack_unit' => 'case', 'quantity' => 2],
            ['item_id' => $juiceItem->id, 'pack_unit' => 'carton', 'quantity' => 1],
        ],
    ])->assertRedirect();

    $dealerOrder = SalesOrder::where('customer_id', $dealerPartner->id)->latest('id')->firstOrFail();
    $dealerPartner->refresh();
    expect($dealerOrder->order_channel)->toBe('dealer')
        ->and((float) $dealerOrder->subtotal)->toBe(1296.0)
        ->and((float) $dealerPartner->outstanding_balance)->toBe(1296.0);

    // Credit limit enforcement (> 50,000 BDT)
    $this->post(route('storefront.dealer.orders.store'), [
        'payment_method' => 'credit_terms',
        'delivery_address' => 'Agrabad, Chattogram',
        'lines' => [['item_id' => $juiceItem->id, 'pack_unit' => 'case', 'quantity' => 100]],
    ])->assertSessionHasErrors();

    $this->actingAs($admin)->get(route('erp.orders.dealers'))->assertOk()->assertSee($dealerOrder->number);
});

it('enforces customer account isolation, suspended dealer blocking, and prevents retail users from accessing wholesale pricing', function () {
    $this->seed(OperationsRolesSeeder::class);
    $this->seed(OperationsDemoSeeder::class);

    $fgWh = Warehouse::where('code', 'FG')->firstOrFail();
    $waterItem = Item::where('sku', 'FG-WATER-500')->firstOrFail();
    $ledger = app(StockLedger::class);
    $lot = Lot::create(['item_id' => $waterItem->id, 'lot_number' => 'LOT-SEC-W1', 'status' => StockStatus::RELEASED, 'expires_on' => now()->addDays(90)->toDateString()]);
    $ledger->post(['item_id' => $waterItem->id, 'lot_id' => $lot->id, 'warehouse_id' => $fgWh->id, 'uom_id' => $waterItem->base_uom_id, 'movement_type' => 'opening', 'stock_status' => StockStatus::RELEASED, 'quantity' => 100, 'idempotency_key' => 'sec-w-100']);

    $this->post(route('storefront.register.store'), [
        'name' => 'Customer A',
        'email' => 'customera@example.com',
        'phone' => '+8801700000011',
        'address' => 'Banani, Dhaka',
        'password' => 'CustomerPass123!',
        'password_confirmation' => 'CustomerPass123!',
    ])->assertRedirect(route('storefront.account.index'));

    $customerA = auth()->user();
    $this->actingAs($customerA)->get(route('storefront.dealer.dashboard'))->assertForbidden();

    $dealer = Partner::where('code', 'DLR-DEMO-01')->firstOrFail();
    $this->actingAs($customerA)->post(route('storefront.checkout.store'), [
        'partner_id' => $dealer->id,
        'customer_name' => 'Customer A',
        'customer_email' => 'customera@example.com',
        'customer_phone' => '+8801700000011',
        'delivery_address' => 'Banani, Dhaka',
        'payment_method' => 'cod',
        'lines' => [['item_id' => $waterItem->id, 'quantity' => 5]],
    ])->assertRedirect();

    $orderA = SalesOrder::where('customer_email', 'customera@example.com')->firstOrFail();
    expect((float) $orderA->subtotal)->toBe(100.0);

    $customerB = User::factory()->create(['is_superuser' => false, 'can_access_admin_panel' => false]);
    $this->actingAs($customerB)->post(route('storefront.account.orders.cancel', $orderA))->assertForbidden();
    $this->actingAs($customerB)->post(route('storefront.account.orders.reorder', $orderA))->assertForbidden();

    expect((float) $ledger->available($waterItem->id, $fgWh->id, $lot->id))->toBe(95.0);
    $this->actingAs($customerA)->post(route('storefront.account.orders.cancel', $orderA))->assertRedirect();
    expect($orderA->fresh()->status)->toBe('cancelled')
        ->and((float) $ledger->available($waterItem->id, $fgWh->id, $lot->id))->toBe(100.0);

    $dealerUser = User::factory()->create(['is_superuser' => false, 'can_access_admin_panel' => false]);
    $dealer->update(['user_id' => $dealerUser->id, 'status' => 'suspended', 'is_active' => false]);
    $this->actingAs($dealerUser)->get(route('storefront.dealer.dashboard'))->assertForbidden();
    $this->actingAs($dealerUser)->post(route('storefront.dealer.orders.store'), [
        'payment_method' => 'cod',
        'lines' => [['item_id' => $waterItem->id, 'pack_unit' => 'case', 'quantity' => 1]],
    ])->assertForbidden();
});

