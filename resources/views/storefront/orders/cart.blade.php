@extends('storefront.layouts.app')
@section('tone', 'ink')
@section('room', 'inquiry')

@section('content')
    <x-storefront.correspondence title="Order Beverages & Checkout" eyebrow="Vita-Origin Direct & Wholesale" lead="Select pack sizes, review server-verified totals, and submit your beverage order.">
        @if (session('status'))
            <div class="receipt-plate mb-4" role="status"><p>{{ session('status') }}</p></div>
        @endif

        <div class="mb-6">
            <h2 class="sheet-title">01 · Add Beverage Products to Cart</h2>
            <form method="POST" action="{{ route('storefront.cart.add') }}" class="brief-form">
                @csrf
                <div class="brief-grid">
                    <div>
                        <label class="eyebrow" for="item_id">Product SKU</label>
                        <select id="item_id" name="item_id" class="input" required>
                            @foreach ($products as $prod)
                                <option value="{{ $prod->id }}">{{ $prod->name }} ({{ $prod->sku }}) — BDT {{ number_format((float) ($prod->retail_price ?: 20), 2) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="eyebrow" for="pack_unit">Packaging Format</label>
                        <select id="pack_unit" name="pack_unit" class="input">
                            <option value="bottle">Single Bottle</option>
                            <option value="carton">Carton (12 units)</option>
                            <option value="case">Case (24 units)</option>
                        </select>
                    </div>
                    <div>
                        <label class="eyebrow" for="quantity">Quantity</label>
                        <input type="number" id="quantity" name="quantity" value="1" min="1" class="input" required>
                    </div>
                </div>
                <button type="submit" class="pill mt-3">Add to Cart <x-storefront.liquid-icon name="next"/></button>
            </form>
        </div>

        @if (! empty($cart['items']))
            <div class="mb-6">
                <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:.5rem;margin-bottom:.75rem">
                    <h2 class="sheet-title" style="margin:0">02 · Your Cart Summary ({{ collect($cart['items'])->sum('pack_qty') }} packs)</h2>
                    <a href="{{ route('storefront.products.index') }}" class="pill pill-ghost">← Continue Shopping</a>
                </div>
                <form method="POST" action="{{ route('storefront.cart.update') }}">
                    @csrf
                    @foreach ($cart['items'] as $key => $line)
                        <div class="brief-grid mb-2" style="align-items:center">
                            <div>
                                <strong>{{ $line['item']->name }}</strong>
                                ({{ strtoupper($line['pack_unit']) }}{{ !empty($line['variant_code']) ? ' · ' . $line['variant_code'] : '' }} · {{ (int) $line['base_qty'] }} bottles @ BDT {{ number_format($line['unit_price'], 2) }})
                            </div>
                            <div><input type="number" name="quantities[{{ $key }}]" value="{{ (int) $line['pack_qty'] }}" min="0" class="input"></div>
                            <div class="mono">BDT {{ number_format($line['line_total'], 2) }}</div>
                        </div>
                    @endforeach
                    @php
                        $defaultZone = $zones->first();
                        $estDelivery = $defaultZone ? (float) $defaultZone->delivery_charge : 80.0;
                        if ($defaultZone && $defaultZone->free_delivery_min_amount && $cart['subtotal'] >= (float) $defaultZone->free_delivery_min_amount) {
                            $estDelivery = 0.0;
                        }
                    @endphp
                    <div class="mt-3" style="padding:.85rem 1rem;border-radius:12px;background:rgba(6,24,42,.55);border:1px solid rgba(157,225,255,.16)">
                        <p style="margin:.15rem 0">Subtotal: <strong>BDT {{ number_format($cart['subtotal'], 2) }}</strong></p>
                        @if(($cart['discount_total'] ?? 0) > 0)
                            <p style="margin:.15rem 0;color:#6ee7b7">Pack Discount: <strong>−BDT {{ number_format($cart['discount_total'], 2) }}</strong></p>
                        @endif
                        <p style="margin:.15rem 0">Estimated Delivery: <strong>{{ $estDelivery > 0 ? 'BDT ' . number_format($estDelivery, 2) : 'FREE' }}</strong></p>
                        <p style="margin:.35rem 0 0;font-size:1.08rem;color:#9de1ff"><strong>Estimated Payable: BDT {{ number_format($cart['subtotal'] + $cart['tax_total'] + $estDelivery, 2) }}</strong></p>
                    </div>
                    <div style="display:flex;gap:.65rem;flex-wrap:wrap;margin-top:.85rem">
                        <button type="submit" class="pill pill-ghost">Update Quantities</button>
                        <a href="#checkout-section" class="pill">Proceed to Checkout <x-storefront.liquid-icon name="next"/></a>
                    </div>
                </form>
            </div>
        @endif

        <details class="brief-options mb-6" @if(empty($cart['items'])) open @endif>
            <summary>Quick-Add Beverage to Cart</summary>
            <form method="POST" action="{{ route('storefront.cart.add') }}" class="brief-form mt-3">
                @csrf
                <div class="brief-grid">
                    <div>
                        <label class="eyebrow" for="item_id">Product</label>
                        <select id="item_id" name="item_id" class="input" required>
                            @foreach ($products as $prod)
                                <option value="{{ $prod->id }}">{{ $prod->name }} ({{ $prod->sku }}) — BDT {{ number_format((float) ($prod->retail_price ?: 20), 2) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="eyebrow" for="pack_unit">Packaging Format</label>
                        <select id="pack_unit" name="pack_unit" class="input">
                            <option value="bottle">Single Bottle</option>
                            <option value="carton">Carton (12 units)</option>
                            <option value="case">Case (24 units)</option>
                        </select>
                    </div>
                    <div>
                        <label class="eyebrow" for="quantity">Quantity</label>
                        <input type="number" id="quantity" name="quantity" value="1" min="1" class="input" required>
                    </div>
                </div>
                <button type="submit" class="pill mt-3">Add to Cart <x-storefront.liquid-icon name="next"/></button>
            </form>
        </details>

        <div id="checkout-section">
            <h2 class="sheet-title">02 · Customer Delivery &amp; Checkout</h2>
            <form method="POST" action="{{ route('storefront.checkout.store') }}" class="brief-form">
                @csrf
                <input type="hidden" name="idempotency_key" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
                <div class="brief-grid">
                    <div><label class="eyebrow" for="customer_name">Full Name *</label><input id="customer_name" name="customer_name" value="{{ old('customer_name', auth()->user()?->name) }}" required class="input"></div>
                    <div><label class="eyebrow" for="customer_email">Email Address *</label><input id="customer_email" type="email" name="customer_email" value="{{ old('customer_email', auth()->user()?->email) }}" required class="input"></div>
                    <div><label class="eyebrow" for="customer_phone">Phone Number *</label><input id="customer_phone" name="customer_phone" value="{{ old('customer_phone', auth()->user()?->phone) }}" required class="input"></div>
                </div>
                <div class="brief-grid mt-3">
                    <div><label class="eyebrow" for="delivery_zone_id">Delivery Zone</label>
                        <select id="delivery_zone_id" name="delivery_zone_id" class="input">
                            @foreach ($zones as $zone)
                                <option value="{{ $zone->id }}">{{ $zone->name }} (BDT {{ number_format((float) $zone->delivery_charge, 2) }}{{ $zone->free_delivery_min_amount ? ' · Free over BDT ' . number_format((float) $zone->free_delivery_min_amount, 0) : '' }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div><label class="eyebrow" for="delivery_city">City / District</label><input id="delivery_city" name="delivery_city" value="{{ old('delivery_city', 'Dhaka') }}" class="input"></div>
                    <div><label class="eyebrow" for="delivery_area">Area / Neighbourhood</label><input id="delivery_area" name="delivery_area" value="{{ old('delivery_area') }}" placeholder="Dhanmondi, Gulshan, Uttara…" class="input"></div>
                </div>
                <div class="brief-block mt-3">
                    <label class="eyebrow" for="delivery_address">Street Delivery Address *</label>
                    <textarea id="delivery_address" name="delivery_address" rows="2" required class="input" placeholder="House, road, floor, and landmark">{{ old('delivery_address', auth()->user()?->address) }}</textarea>
                </div>
                <div class="brief-grid mt-3">
                    <div><label class="eyebrow" for="payment_method">Payment Method *</label>
                        <select id="payment_method" name="payment_method" class="input" required>
                            <option value="cod">Cash on Delivery (COD)</option>
                            <option value="bank_transfer">Bank Transfer</option>
                            <option value="bkash">bKash Mobile Payment</option>
                            <option value="nagad">Nagad Mobile Payment</option>
                        </select>
                    </div>
                    <div><label class="eyebrow" for="delivery_instructions">Delivery Instructions (Optional)</label><input id="delivery_instructions" name="delivery_instructions" value="{{ old('delivery_instructions') }}" placeholder="Gate code or preferred delivery window" class="input"></div>
                    <div><label class="eyebrow" for="notes">Order Notes (Optional)</label><input id="notes" name="notes" value="{{ old('notes') }}" class="input"></div>
                </div>
                <button type="submit" class="transmit mt-4"><span>Confirm &amp; Place Order</span><x-storefront.liquid-icon name="out"/></button>
            </form>
        </div>
    </x-storefront.correspondence>
@endsection
