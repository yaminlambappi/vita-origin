<?php

namespace App\Http\Controllers\Storefront;

use App\Domain\Inventory\StockLedger;
use App\Domain\Sales\SalesOrderService;
use App\Domain\Shared\DocumentNumberGenerator;
use App\Http\Controllers\Controller;
use App\Models\DealershipApplication;
use App\Models\DeliveryZone;
use App\Models\ErpNotification;
use App\Models\Item;
use App\Models\Organization;
use App\Models\Partner;
use App\Models\SalesOrder;
use App\Models\SalesOrderLine;
use App\Models\Service;
use App\Models\Site;
use App\Models\Warehouse;
use App\Services\Content\HomeHeroImages;
use App\Support\Seo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PublicOrderingController extends Controller
{
    public function __construct(
        private readonly DocumentNumberGenerator $numbers,
        private readonly SalesOrderService $salesOrders,
        private readonly StockLedger $ledger,
        private readonly \App\Domain\Sales\PricingResolutionService $pricing,
    ) {}

    public function cart(Request $request)
    {
        $cart = $this->resolvedCart(null);
        $zones = DeliveryZone::query()->where('is_active', true)->orderBy('delivery_charge')->orderBy('name')->get();
        if ($request->expectsJson()) {
            return $this->cartJsonResponse($cart, $zones, 'Shopping cart loaded.');
        }

        $featuredServices = Service::published()->with('category')->orderBy('sort_order')->take(3)->get();
        $seo = Seo::make('Shopping Cart | Vita-Origin', 'Review your beverage selection, adjust pack quantities, and proceed to checkout.')->noindex(true);

        return view('storefront.orders.cart', compact('cart', 'zones', 'featuredServices', 'seo'));
    }

    public function checkout(Request $request)
    {
        $cart = $this->resolvedCart(null);
        if (empty($cart['items'])) {
            return redirect()->route('storefront.cart')
                ->with('status', 'Your shopping cart is empty. Select beverages from our catalogue before checking out.');
        }

        $zones = DeliveryZone::query()->where('is_active', true)->orderBy('delivery_charge')->orderBy('name')->get();
        $savedPartner = auth()->check()
            ? Partner::query()->where('user_id', auth()->id())->first()
            : null;
        $seo = Seo::make('Checkout | Vita-Origin', 'Enter your delivery address and select a payment method to complete your beverage order.')->noindex(true);

        return view('storefront.orders.checkout', compact('cart', 'zones', 'savedPartner', 'seo'));
    }

    public function addToCart(Request $request)
    {
        $data = $request->validate([
            'item_id' => ['nullable', 'exists:items,id'],
            'service_id' => ['nullable', 'exists:services,id'],
            'quantity' => ['required', 'integer', 'min:1', 'max:100000'],
            'pack_unit' => ['nullable', 'in:bottle,carton,case'],
            'variant_code' => ['nullable', 'string', 'max:32'],
            'buy_now' => ['nullable'],
        ]);

        $item = null;
        if (! empty($data['item_id'])) {
            $item = Item::query()->find($data['item_id']);
        } elseif (! empty($data['service_id'])) {
            $service = Service::query()->findOrFail($data['service_id']);
            $item = $this->pricing->resolveItemForService($service, $data['variant_code'] ?? null);
        }

        if (! $item || ! $item->is_active || ! $item->is_sellable) {
            throw ValidationException::withMessages(['item_id' => 'This product is not currently available for online ordering.']);
        }

        $stockInfo = $this->pricing->availableStockForItem($item);
        if (! $stockInfo['is_purchasable']) {
            throw ValidationException::withMessages(['item_id' => "Cannot add {$item->name}: {$stockInfo['badge_label']}."]);
        }

        $packUnit = $data['pack_unit'] ?? 'bottle';
        $variantCode = $data['variant_code'] ?? null;
        $lineCalc = $this->pricing->resolveLinePrice($item, $packUnit, (float) $data['quantity'], null, $variantCode);

        $rawCart = session('vita_cart', []);
        $key = $item->id . ':' . $packUnit . ($variantCode ? ':' . $variantCode : '');
        $nextPackQty = ($rawCart[$key]['pack_qty'] ?? 0) + (int) $data['quantity'];
        $nextBaseQty = ($rawCart[$key]['base_qty'] ?? 0) + (int) $lineCalc['base_qty'];

        if ($stockInfo['has_tracked_stock'] && $nextBaseQty > $stockInfo['available_qty']) {
            throw ValidationException::withMessages(['quantity' => "Only {$stockInfo['available_qty']} released bottles of {$item->name} are currently available."]);
        }

        $recalc = $this->pricing->resolveLinePrice($item, $packUnit, (float) $nextPackQty, null, $variantCode);
        $rawCart[$key] = [
            'item_id' => $item->id,
            'item_name' => $item->name,
            'product_family' => in_array($item->product_family, ['water', 'electrolyte', 'juice'], true) ? $item->product_family : 'water',
            'pack_unit' => $packUnit,
            'variant_code' => $variantCode,
            'pack_qty' => $nextPackQty,
            'base_qty' => $nextBaseQty,
            'unit_price' => $recalc['unit_price'],
            'pack_price' => $recalc['pack_price'],
            'line_total' => $recalc['line_total'],
        ];
        $this->saveSessionCart($rawCart);

        $statusMsg = $item->name . ' (' . strtoupper($packUnit) . ') added to your cart.';

        if ($request->boolean('buy_now')) {
            if ($request->expectsJson()) {
                $zones = DeliveryZone::query()->where('is_active', true)->orderBy('delivery_charge')->get();

                return $this->cartJsonResponse($this->resolvedCart(null), $zones, $statusMsg, route('storefront.checkout'));
            }

            return redirect()->route('storefront.checkout')->with('status', $statusMsg);
        }

        if ($request->expectsJson()) {
            $zones = DeliveryZone::query()->where('is_active', true)->orderBy('delivery_charge')->get();

            return $this->cartJsonResponse($this->resolvedCart(null), $zones, $statusMsg);
        }

        return redirect()->route('storefront.cart')->with('status', $statusMsg);
    }

    public function removeFromCart(Request $request)
    {
        $key = (string) $request->input('cart_key', '');
        $rawCart = session('vita_cart', []);
        unset($rawCart[$key]);
        $this->saveSessionCart($rawCart);

        if ($request->expectsJson()) {
            $zones = DeliveryZone::query()->where('is_active', true)->orderBy('delivery_charge')->get();

            return $this->cartJsonResponse($this->resolvedCart(null), $zones, 'Item removed from your cart.');
        }

        return redirect()->route('storefront.cart')->with('status', 'Item removed from your cart.');
    }

    public function clearCart(Request $request)
    {
        $this->saveSessionCart([]);

        if ($request->expectsJson()) {
            $zones = DeliveryZone::query()->where('is_active', true)->orderBy('delivery_charge')->get();

            return $this->cartJsonResponse($this->resolvedCart(null), $zones, 'Your shopping cart has been cleared.');
        }

        return redirect()->route('storefront.cart')->with('status', 'Your shopping cart has been cleared.');
    }

    public function updateCart(Request $request)
    {
        $quantities = $request->input('quantities', []);
        if ($request->filled('cart_key') && $request->has('quantity')) {
            $quantities[(string) $request->input('cart_key')] = $request->input('quantity');
        }

        $rawCart = session('vita_cart', []);
        foreach ($quantities as $key => $qty) {
            if (! isset($rawCart[$key])) {
                continue;
            }
            $q = (int) $qty;
            if ($q <= 0) {
                unset($rawCart[$key]);
            } else {
                $item = Item::query()->find($rawCart[$key]['item_id']);
                if (! $item) {
                    unset($rawCart[$key]);

                    continue;
                }
                $packUnit = $rawCart[$key]['pack_unit'] ?? 'bottle';
                $variantCode = $rawCart[$key]['variant_code'] ?? null;
                $mult = match ($packUnit) {
                    'carton' => (int) $item->units_per_carton > 1 ? (int) $item->units_per_carton : 12,
                    'case' => (int) $item->units_per_case > 1 ? (int) $item->units_per_case : 24,
                    default => 1,
                };
                $stockInfo = $this->pricing->availableStockForItem($item);
                if ($stockInfo['has_tracked_stock'] && ($q * $mult) > $stockInfo['available_qty']) {
                    $maxPacks = max(1, (int) floor($stockInfo['available_qty'] / $mult));
                    $q = min($q, $maxPacks);
                }

                $recalc = $this->pricing->resolveLinePrice($item, $packUnit, (float) $q, null, $variantCode);
                $rawCart[$key]['pack_qty'] = $q;
                $rawCart[$key]['base_qty'] = $q * $mult;
                $rawCart[$key]['unit_price'] = $recalc['unit_price'];
                $rawCart[$key]['pack_price'] = $recalc['pack_price'];
                $rawCart[$key]['line_total'] = $recalc['line_total'];
            }
        }
        $this->saveSessionCart($rawCart);

        if ($request->expectsJson()) {
            $zones = DeliveryZone::query()->where('is_active', true)->orderBy('delivery_charge')->get();

            return $this->cartJsonResponse($this->resolvedCart(null), $zones, 'Cart quantities updated.');
        }

        return redirect()->route('storefront.cart')->with('status', 'Cart updated.');
    }

    public function placeOrder(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'customer_name' => ['required', 'string', 'max:150'],
            'customer_email' => ['required', 'email', 'max:190'],
            'customer_phone' => ['required', 'string', 'max:50'],
            'delivery_address' => ['required', 'string', 'max:1000'],
            'delivery_city' => ['nullable', 'string', 'max:100'],
            'delivery_area' => ['nullable', 'string', 'max:120'],
            'delivery_instructions' => ['nullable', 'string', 'max:500'],
            'delivery_zone_id' => ['nullable', 'exists:delivery_zones,id'],
            'payment_method' => ['required', 'in:cod,bank_transfer,bkash,nagad,cash'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'idempotency_key' => ['nullable', 'string', 'max:100'],
            'lines' => ['nullable', 'array'],
            'lines.*.item_id' => ['required_with:lines', 'exists:items,id'],
            'lines.*.quantity' => ['required_with:lines', 'numeric', 'min:1'],
        ]);

        if (! empty($data['idempotency_key'])) {
            $existing = SalesOrder::query()->where('idempotency_key', $data['idempotency_key'])->first();
            if ($existing) {
                return redirect()->route('storefront.orders.confirmation', ['token' => $existing->tracking_token])
                    ->with('status', "Order {$existing->number} received!");
            }
        }

        // B2C checkout always resolves retail pricing unless an approved dealer uses the dedicated B2B endpoint
        $cart = ! empty($data['lines'])
            ? $this->resolveDirectLines($data['lines'], null)
            : $this->resolvedCart(null);

        if (empty($cart['items'])) {
            throw ValidationException::withMessages(['cart' => 'Your cart is empty.']);
        }

        foreach ($cart['items'] as $cLine) {
            $stockInfo = $this->pricing->availableStockForItem($cLine['item']);
            if (! $stockInfo['is_purchasable'] || ($stockInfo['has_tracked_stock'] && $cLine['base_qty'] > $stockInfo['available_qty'])) {
                throw ValidationException::withMessages([
                    'cart' => "Insufficient available released stock for {$cLine['item']->name}.",
                ]);
            }
        }

        $partner = $this->activeCustomerPartner($data);
        $order = $this->persistSalesOrder($partner, $cart, 'customer_web', $data);
        $this->saveSessionCart([]);

        return redirect()->route('storefront.orders.confirmation', ['token' => $order->tracking_token])
            ->with('status', "Order {$order->number} received!");
    }

    public function confirmation(Request $request, string $token)
    {
        $order = SalesOrder::query()
            ->with(['lines.item', 'deliveryZone', 'shipments', 'invoices'])
            ->where('tracking_token', $token)
            ->firstOrFail();

        $this->enforceOrderVisibility($order);

        $seo = Seo::make("Order Confirmed ({$order->number}) | Vita-Origin", 'Your Vita-Origin beverage order has been confirmed.')->noindex(true);

        return view('storefront.orders.confirmation', compact('order', 'seo'));
    }

    public function placeB2bOrder(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'partner_id' => ['required', 'exists:partners,id'],
            'payment_method' => ['required', 'in:credit_terms,bank_transfer,cod,advance'],
            'delivery_address' => ['nullable', 'string', 'max:1000'],
            'delivery_zone_id' => ['nullable', 'exists:delivery_zones,id'],
            'po_reference' => ['nullable', 'string', 'max:100'],
            'requested_delivery_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'idempotency_key' => ['nullable', 'string', 'max:100'],
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.item_id' => ['required', 'exists:items,id'],
            'lines.*.quantity' => ['required', 'numeric', 'min:1'],
            'lines.*.pack_unit' => ['nullable', 'in:bottle,carton,case'],
        ]);

        if (! empty($data['idempotency_key'])) {
            $existing = SalesOrder::query()->where('idempotency_key', $data['idempotency_key'])->first();
            if ($existing) {
                return redirect()->route('storefront.orders.track', ['token' => $existing->tracking_token])
                    ->with('status', "Wholesale order {$existing->number} submitted.");
            }
        }

        $partner = Partner::query()->findOrFail($data['partner_id']);
        if (! $partner->is_approved || ! $partner->is_active || $partner->status !== 'active' || ! in_array($partner->partner_type, ['dealer', 'distributor'], true)) {
            abort(403, 'Only approved and active dealer or distributor accounts may place wholesale B2B orders.');
        }

        if (auth()->check()) {
            $user = auth()->user();
            $roleSlug = session('role')?->slug ?? (($user->getAttributes()['primary_role_id'] ?? null) ? $user->role?->slug : null);
            $isCommercialStaff = $user->is_superuser || in_array($roleSlug, ['admin', 'super_administrator', 'business_owner', 'order_manager', 'dealer_distributor_manager', 'sales', 'sales_manager'], true);
            $ownPartner = $this->activePartner();

            if (! $isCommercialStaff) {
                if (! $ownPartner || (int) $ownPartner->id !== (int) $partner->id) {
                    abort(403, 'Account isolation policy: you may only place wholesale orders for your own authorized partner account.');
                }
            }
        } elseif ($partner->user_id !== null) {
            abort(403, 'Authentication is required to place orders for this bound partner account.');
        }

        $cart = $this->resolveDirectLines($data['lines'], $partner);
        $totalBaseUnits = collect($cart['items'])->sum('base_qty');
        $minOrderQty = $this->pricing->minimumOrderQtyForPartner($partner);
        if ($totalBaseUnits < $minOrderQty) {
            throw ValidationException::withMessages([
                'lines' => "Minimum wholesale order quantity for {$partner->partner_type} accounts is {$minOrderQty} bottles (selected: {$totalBaseUnits}).",
            ]);
        }

        foreach ($cart['items'] as $cLine) {
            $stockInfo = $this->pricing->availableStockForItem($cLine['item']);
            if (! $stockInfo['is_purchasable'] || ($stockInfo['has_tracked_stock'] && $cLine['base_qty'] > $stockInfo['available_qty'])) {
                throw ValidationException::withMessages([
                    'lines' => "Insufficient available released stock for {$cLine['item']->name}.",
                ]);
            }
        }

        $order = DB::transaction(function () use ($partner, $cart, $data) {
            $lockedPartner = Partner::query()->whereKey($partner->id)->lockForUpdate()->firstOrFail();
            if (! $lockedPartner->is_approved || ! $lockedPartner->is_active || $lockedPartner->status !== 'active') {
                abort(403, 'Partner account is not active for ordering.');
            }

            $grandTotal = number_format($cart['subtotal'] + $cart['tax_total'], 2, '.', '');
            if ($data['payment_method'] === 'credit_terms') {
                if ($lockedPartner->credit_limit === null || bccomp((string) $lockedPartner->credit_limit, '0', 2) <= 0) {
                    throw ValidationException::withMessages(['credit_limit' => 'Credit purchases are not enabled for this partner account.']);
                }
                $projected = bcadd((string) $lockedPartner->outstanding_balance, $grandTotal, 2);
                if (bccomp($projected, (string) $lockedPartner->credit_limit, 2) > 0) {
                    throw ValidationException::withMessages(['credit_limit' => 'Order exceeds approved credit limit for this partner.']);
                }
                $lockedPartner->outstanding_balance = $projected;
                $lockedPartner->save();
            }

            $notesParts = array_filter([
                $data['notes'] ?? null,
                ! empty($data['po_reference']) ? 'PO Ref: ' . $data['po_reference'] : null,
                ! empty($data['requested_delivery_date']) ? 'Requested Delivery: ' . $data['requested_delivery_date'] : null,
            ]);

            return $this->persistSalesOrder($lockedPartner, $cart, $lockedPartner->partner_type, [
                'customer_name' => $lockedPartner->name,
                'customer_email' => $lockedPartner->email ?? 'b2b@vita-origin.local',
                'customer_phone' => $lockedPartner->phone ?? '',
                'delivery_address' => $data['delivery_address'] ?? $lockedPartner->address ?? $lockedPartner->territory ?? 'Warehouse pickup',
                'delivery_zone_id' => $data['delivery_zone_id'] ?? null,
                'payment_method' => $data['payment_method'],
                'idempotency_key' => $data['idempotency_key'] ?? null,
                'notes' => implode(' | ', $notesParts) ?: null,
            ]);
        });

        return redirect()->route('storefront.orders.track', ['token' => $order->tracking_token])
            ->with('status', "Wholesale {$partner->partner_type} order {$order->number} submitted.");
    }

    public function applyDealership(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'applicant_type' => ['nullable', 'in:dealer,distributor'],
            'applicant_name' => ['required', 'string', 'max:150'],
            'business_name' => ['required', 'string', 'max:180'],
            'contact_number' => ['required', 'string', 'max:50'],
            'email' => ['required', 'email', 'max:190'],
            'business_address' => ['required', 'string', 'max:1000'],
            'city' => ['nullable', 'string', 'max:100'],
            'preferred_territory' => ['required', 'string', 'max:150'],
            'business_experience' => ['nullable', 'string', 'max:150'],
            'distribution_capacity' => ['nullable', 'string', 'max:255'],
            'product_categories' => ['nullable', 'array'],
            'additional_info' => ['nullable', 'string', 'max:2000'],
            'supporting_document' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
        ]);

        $docPath = $request->hasFile('supporting_document')
            ? $request->file('supporting_document')->store('dealership-docs', 'local')
            : null;

        $app = DealershipApplication::query()->create([
            'reference' => $this->numbers->next('dealership_application', 'DLA'),
            'applicant_type' => $data['applicant_type'] ?? 'dealer',
            'applicant_name' => $data['applicant_name'],
            'business_name' => $data['business_name'],
            'contact_number' => $data['contact_number'],
            'email' => strtolower($data['email']),
            'business_address' => $data['business_address'],
            'city' => $data['city'] ?? null,
            'preferred_territory' => $data['preferred_territory'],
            'business_experience' => $data['business_experience'] ?? null,
            'distribution_capacity' => $data['distribution_capacity'] ?? null,
            'product_categories' => $data['product_categories'] ?? ['water', 'electrolyte', 'juice'],
            'supporting_document_path' => $docPath,
            'additional_info' => $data['additional_info'] ?? null,
            'status' => 'submitted',
        ]);

        ErpNotification::query()->create([
            'type' => 'dealership_application',
            'severity' => 'info',
            'title' => 'New Dealership Application ' . $app->reference,
            'message' => "{$app->business_name} ({$app->applicant_name}) applied for {$app->preferred_territory}.",
            'action_url' => '/admin/erp/dealership-applications',
            'reference_type' => DealershipApplication::class,
            'reference_id' => $app->id,
        ]);

        return back()->with('status', "Dealership application {$app->reference} submitted and is under review.");
    }

    public function trackOrder(Request $request, ?string $token = null)
    {
        $order = null;
        $lookupAttempted = false;

        if ($token) {
            $order = SalesOrder::query()
                ->with(['lines.item', 'deliveryZone', 'shipments', 'invoices'])
                ->where('tracking_token', $token)
                ->firstOrFail();
        } elseif ($request->filled('order_number') && $request->filled('contact')) {
            $lookupAttempted = true;
            $orderNumber = strtoupper(trim((string) $request->input('order_number')));
            $contact = strtolower(trim((string) $request->input('contact')));
            $contactDigits = preg_replace('/\D+/', '', $contact);

            $order = SalesOrder::query()
                ->with(['lines.item', 'deliveryZone', 'shipments', 'invoices'])
                ->whereRaw('UPPER(number) = ?', [$orderNumber])
                ->where(function ($q) use ($contact, $contactDigits) {
                    $q->whereRaw('LOWER(customer_email) = ?', [$contact])
                        ->orWhere('customer_phone', $contact);
                    if (strlen($contactDigits) >= 7) {
                        $q->orWhere('customer_phone', 'like', '%' . substr($contactDigits, -10));
                    }
                })
                ->first();
        }

        if ($order) {
            $this->enforceOrderVisibility($order);
        }

        $seo = Seo::make('Order Tracking | Vita-Origin', 'Track your beverage order status, quality-released lot allocation, and delivery progress.')->noindex(true);

        return view('storefront.orders.track', compact('order', 'lookupAttempted', 'seo'));
    }

    private function enforceOrderVisibility(SalesOrder $order): void
    {
        if (! auth()->check()) {
            return;
        }
        $user = auth()->user();
        $roleSlug = session('role')?->slug ?? (($user->getAttributes()['primary_role_id'] ?? null) ? $user->role?->slug : null);
        $isStaff = $user->is_superuser || $user->can_access_admin_panel || in_array($roleSlug, ['admin', 'super_administrator', 'business_owner', 'order_manager'], true);
        $ownPartner = $this->activePartner();
        if (! $isStaff && $ownPartner && $order->customer_id && (int) $order->customer_id !== (int) $ownPartner->id) {
            abort(403, 'Account isolation policy: you cannot view orders belonging to another partner account.');
        }
    }

    private function cartJsonResponse(array $cart, $zones, string $message, ?string $redirectUrl = null): \Illuminate\Http\JsonResponse
    {
        $defaultZone = $zones->first();
        $estDelivery = $defaultZone ? (float) $defaultZone->delivery_charge : 80.0;
        $freeMin = $defaultZone && $defaultZone->free_delivery_min_amount ? (float) $defaultZone->free_delivery_min_amount : 0.0;
        if ($freeMin > 0 && $cart['subtotal'] >= $freeMin) {
            $estDelivery = 0.0;
        }
        if (empty($cart['items'])) {
            $estDelivery = 0.0;
        }

        $totalPacks = collect($cart['items'])->sum(fn ($l) => (int) $l['pack_qty']);
        $totalBottles = collect($cart['items'])->sum(fn ($l) => (int) $l['base_qty']);
        $estTotal = round($cart['subtotal'] + $cart['tax_total'] + $estDelivery, 2);

        $serializedItems = collect($cart['items'])->map(function (array $line) {
            $fam = in_array($line['item']->product_family, ['water', 'electrolyte', 'juice'], true) ? $line['item']->product_family : 'water';
            $mult = max(1, (int) round($line['base_qty'] / max(1, $line['pack_qty'])));

            return [
                'key' => $line['key'],
                'item_id' => $line['item']->id,
                'name' => $line['item']->name,
                'family' => $fam,
                'thumb' => HomeHeroImages::url($fam),
                'pack_unit' => $line['pack_unit'],
                'pack_label' => ucfirst($line['pack_unit']) . ($mult > 1 ? " ({$mult}×)" : ''),
                'variant_code' => $line['variant_code'] ?: ((int) ($line['item']->volume_ml ?: 500) . 'ml'),
                'pack_qty' => (int) $line['pack_qty'],
                'base_qty' => (int) $line['base_qty'],
                'unit_price' => round((float) $line['unit_price'], 2),
                'unit_price_fmt' => number_format((float) $line['unit_price'], 2),
                'pack_price' => round((float) $line['unit_price'] * $mult, 2),
                'pack_price_fmt' => number_format((float) $line['unit_price'] * $mult, 2),
                'line_total' => round((float) $line['line_total'], 2),
                'line_total_fmt' => number_format((float) $line['line_total'], 2),
            ];
        })->values()->all();

        return response()->json([
            'ok' => true,
            'message' => $message,
            'redirect_url' => $redirectUrl,
            'cart_count' => $totalPacks,
            'total_bottles' => $totalBottles,
            'subtotal' => $cart['subtotal'],
            'subtotal_fmt' => number_format($cart['subtotal'], 2),
            'discount_total' => $cart['discount_total'],
            'discount_total_fmt' => number_format($cart['discount_total'], 2),
            'tax_total' => $cart['tax_total'],
            'tax_total_fmt' => number_format($cart['tax_total'], 2),
            'est_delivery' => $estDelivery,
            'est_delivery_fmt' => $estDelivery > 0 ? 'BDT ' . number_format($estDelivery, 2) : 'FREE',
            'free_delivery_min' => $freeMin,
            'free_delivery_remaining' => $freeMin > 0 ? max(0.0, round($freeMin - $cart['subtotal'], 2)) : 0.0,
            'est_total' => $estTotal,
            'est_total_fmt' => number_format($estTotal, 2),
            'items' => $serializedItems,
            'cart_url' => route('storefront.cart'),
            'checkout_url' => route('storefront.checkout'),
        ]);
    }

    private function persistSalesOrder(Partner $partner, array $cart, string $channel, array $data): SalesOrder
    {
        $zone = ! empty($data['delivery_zone_id']) ? DeliveryZone::query()->find($data['delivery_zone_id']) : null;
        $deliveryCharge = $zone ? (float) $zone->delivery_charge : 0.0;
        if ($zone && $zone->free_delivery_min_amount && $cart['subtotal'] >= (float) $zone->free_delivery_min_amount) {
            $deliveryCharge = 0.0;
        }

        return DB::transaction(function () use ($partner, $cart, $channel, $data, $zone, $deliveryCharge) {
            $org = Organization::query()->first() ?? Organization::query()->create(['code' => 'VITA', 'name' => 'Vita-Origin', 'currency_code' => 'BDT', 'timezone' => 'Asia/Dhaka']);
            $site = Site::query()->where('organization_id', $org->id)->first() ?? Site::query()->create(['organization_id' => $org->id, 'code' => 'MAIN', 'name' => 'Main Site']);
            $fgWh = Warehouse::query()->where('code', 'FG')->first() ?? Warehouse::query()->first();

            $subtotal = number_format($cart['subtotal'], 2, '.', '');
            $discountTotal = number_format($cart['discount_total'] ?? 0, 2, '.', '');
            $taxTotal = number_format($cart['tax_total'], 2, '.', '');
            $delivFmt = number_format($deliveryCharge, 2, '.', '');
            $grandTotal = bcadd(bcadd($subtotal, $taxTotal, 2), $delivFmt, 2);

            $notesParts = array_filter([
                $data['notes'] ?? null,
                ! empty($data['delivery_area']) ? 'Area: ' . $data['delivery_area'] : null,
                ! empty($data['delivery_instructions']) ? 'Instructions: ' . $data['delivery_instructions'] : null,
            ]);

            $so = SalesOrder::query()->create([
                'number' => $this->numbers->next('sales_order', 'SO'),
                'organization_id' => $org->id,
                'site_id' => $site->id,
                'warehouse_id' => $fgWh?->id,
                'delivery_zone_id' => $zone?->id,
                'customer_id' => $partner->id,
                'order_channel' => $channel,
                'status' => 'pending',
                'payment_status' => 'unpaid',
                'payment_method' => $data['payment_method'] ?? 'cod',
                'customer_name' => $data['customer_name'],
                'customer_email' => $data['customer_email'],
                'customer_phone' => $data['customer_phone'],
                'delivery_address' => $data['delivery_address'],
                'delivery_city' => $data['delivery_city'] ?? null,
                'currency_code' => 'BDT',
                'subtotal' => $subtotal,
                'discount_total' => $discountTotal,
                'tax_total' => $taxTotal,
                'delivery_charge' => $delivFmt,
                'grand_total' => $grandTotal,
                'order_date' => now()->toDateString(),
                'created_by' => auth()->id(),
                'tracking_token' => Str::random(40),
                'idempotency_key' => $data['idempotency_key'] ?? null,
                'notes' => implode(' | ', $notesParts) ?: null,
            ]);

            foreach (array_values($cart['items']) as $idx => $line) {
                SalesOrderLine::query()->create([
                    'sales_order_id' => $so->id,
                    'item_id' => $line['item']->id,
                    'uom_id' => $line['item']->base_uom_id,
                    'line_no' => $idx + 1,
                    'item_name' => $line['item']->name,
                    'sku_snapshot' => $line['item']->sku,
                    'packaging_snapshot' => $line['pack_unit'] . (! empty($line['variant_code']) ? ' (' . $line['variant_code'] . ')' : ''),
                    'qty_ordered' => number_format($line['base_qty'], 6, '.', ''),
                    'unit_price' => number_format($line['unit_price'], 6, '.', ''),
                    'unit_cost_snapshot' => (float) ($line['item']->cost_price ?? 0) > 0 ? number_format((float) $line['item']->cost_price, 4, '.', '') : null,
                    'discount_amount' => number_format($line['discount_amount'] ?? 0, 2, '.', ''),
                    'tax_rate' => number_format($line['tax_rate'], 4, '.', ''),
                    'tax_amount' => number_format($line['tax_amount'], 2, '.', ''),
                    'line_total' => number_format($line['line_total'], 2, '.', ''),
                ]);
            }

            // If tracked released stock exists in FG warehouse, reserve it atomically right now
            $canAutoReserve = $fgWh && collect($cart['items'])->every(function ($l) use ($fgWh) {
                $st = $this->pricing->availableStockForItem($l['item'], $fgWh->id);

                return $st['has_tracked_stock'] && $st['available_qty'] >= $l['base_qty'];
            });
            if ($canAutoReserve) {
                $actorId = auth()->id() ?: \App\Models\User::query()->value('id');
                $this->salesOrders->confirmAndReserve($so, $fgWh->id, $actorId ? (int) $actorId : null);
            }

            ErpNotification::query()->create([
                'type' => 'new_order',
                'severity' => 'info',
                'title' => 'New Order ' . $so->number,
                'message' => "Order {$so->number} placed by {$so->customer_name} ({$so->order_channel}) for BDT {$so->grand_total}.",
                'action_url' => '/admin/erp/orders/' . $so->id,
                'reference_type' => SalesOrder::class,
                'reference_id' => $so->id,
            ]);

            return $so;
        });
    }

    private function resolvedCart(?Partner $partner = null): array
    {
        return $this->resolveDirectLines(array_values(session('vita_cart', [])), $partner, true);
    }

    private function resolveDirectLines(array $lines, ?Partner $partner = null, bool $fromSession = false): array
    {
        $items = [];
        $subtotal = 0.0;
        $discountTotal = 0.0;
        $taxTotal = 0.0;

        foreach ($lines as $row) {
            $item = Item::query()->where('is_active', true)->find($row['item_id'] ?? null);
            if (! $item) {
                continue;
            }
            $packUnit = $row['pack_unit'] ?? 'bottle';
            $variantCode = $row['variant_code'] ?? null;
            $packQty = (float) ($row['pack_qty'] ?? $row['quantity'] ?? 1);

            $calc = $this->pricing->resolveLinePrice($item, $packUnit, $packQty, $partner, $variantCode);
            $subtotal += $calc['line_subtotal'];
            $discountTotal += $calc['discount_amount'];
            $taxTotal += $calc['tax_amount'];

            $key = $item->id . ':' . $packUnit . ($variantCode ? ':' . $variantCode : '');
            $items[$key] = [
                'key' => $key,
                'item' => $item,
                'pack_unit' => $packUnit,
                'variant_code' => $variantCode,
                'pack_qty' => $calc['pack_qty'],
                'base_qty' => $calc['base_qty'],
                'regular_unit_price' => $calc['regular_unit_price'],
                'unit_price' => $calc['unit_price'],
                'discount_amount' => $calc['discount_amount'],
                'tax_rate' => $calc['tax_rate'],
                'tax_amount' => $calc['tax_amount'],
                'line_total' => $calc['line_total'],
            ];
        }

        return [
            'items' => $items,
            'subtotal' => round($subtotal, 2),
            'discount_total' => round($discountTotal, 2),
            'tax_total' => round($taxTotal, 2),
        ];
    }

    private function activeCustomerPartner(array $data): Partner
    {
        if (auth()->check()) {
            $existing = Partner::query()->where('user_id', auth()->id())->first();
            if ($existing) {
                return $existing;
            }
        }

        $partner = Partner::query()->firstOrCreate(
            ['email' => strtolower($data['customer_email']), 'partner_type' => 'customer'],
            [
                'code' => $this->numbers->next('customer_partner', 'CUS'),
                'user_id' => auth()->id(),
                'name' => $data['customer_name'],
                'phone' => $data['customer_phone'],
                'address' => $data['delivery_address'],
                'city' => $data['delivery_city'] ?? null,
                'price_tier' => 'retail',
                'is_approved' => true,
                'is_active' => true,
                'status' => 'active',
                'currency_code' => 'BDT',
            ]
        );

        if (auth()->check() && ! $partner->user_id) {
            $partner->update(['user_id' => auth()->id()]);
        }

        return $partner;
    }

    private function saveSessionCart(array $rawCart): void
    {
        session(['vita_cart' => $rawCart]);
        if (auth()->check() && \Illuminate\Support\Facades\Schema::hasTable('business_configurations')) {
            \App\Models\BusinessConfiguration::setValue('user_carts', 'cart_user_' . auth()->id(), $rawCart, auth()->id());
        }
    }

    private function activePartner(): ?Partner
    {
        if (! auth()->check()) {
            return null;
        }

        return Partner::query()->where('user_id', auth()->id())->where('is_active', true)->first();
    }
}
