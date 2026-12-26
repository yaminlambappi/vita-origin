@extends('storefront.layouts.app')
@section('tone', 'ink')
@section('room', 'checkout')

@section('content')
    @php
        $totalPacks = collect($cart['items'] ?? [])->sum(fn ($l) => (int) $l['pack_qty']);
        $totalBottles = collect($cart['items'] ?? [])->sum(fn ($l) => (int) $l['base_qty']);
        $selectedZoneId = old('delivery_zone_id', $zones->first()?->id);
        $activeZone = $zones->firstWhere('id', (int) $selectedZoneId) ?? $zones->first();
        $deliveryCharge = $activeZone ? (float) $activeZone->delivery_charge : 0.0;
        if ($activeZone && $activeZone->free_delivery_min_amount && $cart['subtotal'] >= (float) $activeZone->free_delivery_min_amount) {
            $deliveryCharge = 0.0;
        }
        $grandTotal = $cart['subtotal'] + $cart['tax_total'] + $deliveryCharge;
        $selectedPayment = old('payment_method', 'cod');
    @endphp

    <section class="commerce-shell editorial-section" aria-labelledby="checkout-page-title" data-checkout-page data-subtotal="{{ $cart['subtotal'] }}" data-tax="{{ $cart['tax_total'] }}">
        <span class="editorial-bg-word" aria-hidden="true">CHECKOUT</span>
        <div class="container-page commerce-container">
            <x-storefront.commerce-steps step="checkout" />

            <header class="commerce-page-header">
                <div>
                    <p class="eyebrow"><x-storefront.liquid-icon name="truck"/> Fast &amp; Secure Checkout</p>
                    <h1 id="checkout-page-title">Complete your <em>order.</em></h1>
                    <p class="commerce-subtitle">Enter your delivery details and select how you would like to pay.</p>
                </div>
                <div class="commerce-header-actions">
                    <a href="{{ route('storefront.cart') }}" class="pill pill-sm pill-ghost">← Return to Cart</a>
                </div>
            </header>

            @if (session('status'))
                <div class="receipt-plate mb-4" role="status"><p style="margin:0">{{ session('status') }}</p></div>
            @endif
            @if ($errors->any())
                <div class="notice-error mb-4" role="alert">
                    <strong>Please review the highlighted fields:</strong> {{ $errors->first() }}
                </div>
            @endif

            <form id="checkout-form" method="POST" action="{{ route('storefront.checkout.store') }}" class="commerce-split-layout" data-loading-form>
                @csrf
                <input type="hidden" name="idempotency_key" value="{{ (string) \Illuminate\Support\Str::uuid() }}">

                <div class="commerce-main-col">
                    @guest
                        <div class="checkout-guest-banner">
                            <div>
                                <strong>Checking out as a Guest</strong>
                                <span>No account registration is required. Your order confirmation and live tracking link will be generated immediately.</span>
                            </div>
                            <a href="{{ route('login') }}" class="text-link">Have an account? Sign in →</a>
                        </div>
                    @else
                        <div class="checkout-guest-banner">
                            <div>
                                <strong>Signed in as {{ auth()->user()->name }}</strong>
                                <span>Your saved contact and delivery details have been pre-filled below.</span>
                            </div>
                            <a href="{{ route('storefront.account.index') }}" class="text-link">My Account →</a>
                        </div>
                    @endguest

                    <div class="checkout-panel">
                        <h2 class="checkout-panel-title"><span>01</span> Contact Information</h2>
                        <div class="checkout-grid-3">
                            <div>
                                <label class="checkout-label" for="customer_name">Full Name <span aria-hidden="true">*</span></label>
                                <input id="customer_name" name="customer_name" value="{{ old('customer_name', auth()->user()?->name ?: $savedPartner?->name) }}" required autocomplete="name" placeholder="Your full name" class="input" @error('customer_name') aria-invalid="true" @enderror>
                                @error('customer_name')<p class="field-error">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label class="checkout-label" for="customer_phone">Mobile Phone <span aria-hidden="true">*</span></label>
                                <input id="customer_phone" name="customer_phone" type="tel" value="{{ old('customer_phone', auth()->user()?->phone ?: $savedPartner?->phone) }}" required autocomplete="tel" placeholder="+880 17XX-XXXXXX" class="input" @error('customer_phone') aria-invalid="true" @enderror>
                                @error('customer_phone')<p class="field-error">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label class="checkout-label" for="customer_email">Email Address <span aria-hidden="true">*</span></label>
                                <input id="customer_email" type="email" name="customer_email" value="{{ old('customer_email', auth()->user()?->email ?: $savedPartner?->email) }}" required autocomplete="email" placeholder="you@example.com" class="input" @error('customer_email') aria-invalid="true" @enderror>
                                @error('customer_email')<p class="field-error">{{ $message }}</p>@enderror
                            </div>
                        </div>
                    </div>
                    <div class="checkout-panel">
                        <h2 class="checkout-panel-title"><span>02</span> Delivery Address</h2>
                        <div class="checkout-grid-3">
                            @if ($zones->isNotEmpty())
                                <div>
                                    <label class="checkout-label" for="delivery_zone_id">Delivery Zone</label>
                                    <select id="delivery_zone_id" name="delivery_zone_id" class="input" data-checkout-zone-select>
                                        @foreach ($zones as $zone)
                                            <option value="{{ $zone->id }}"
                                                    data-charge="{{ (float) $zone->delivery_charge }}"
                                                    data-free-min="{{ (float) ($zone->free_delivery_min_amount ?: 0) }}"
                                                    @selected((int) $selectedZoneId === (int) $zone->id)>
                                                {{ $zone->name }} — BDT {{ number_format((float) $zone->delivery_charge, 0) }}{{ $zone->free_delivery_min_amount ? ' (Free over BDT ' . number_format((float) $zone->free_delivery_min_amount, 0) . ')' : '' }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            @endif
                            <div>
                                <label class="checkout-label" for="delivery_city">City / District</label>
                                <input id="delivery_city" name="delivery_city" value="{{ old('delivery_city', $savedPartner?->city ?: 'Dhaka') }}" placeholder="Dhaka" class="input">
                            </div>
                            <div>
                                <label class="checkout-label" for="delivery_area">Area / Neighbourhood</label>
                                <input id="delivery_area" name="delivery_area" value="{{ old('delivery_area') }}" placeholder="Gulshan, Dhanmondi, Uttara…" class="input">
                            </div>
                        </div>

                        <div class="mt-3">
                            <label class="checkout-label" for="delivery_address">Street Address (House, Road, Floor &amp; Landmark) <span aria-hidden="true">*</span></label>
                            <textarea id="delivery_address" name="delivery_address" rows="2" required class="input" placeholder="e.g. House 14, Road 71, Apt 4B, near Gulshan Circle 2" @error('delivery_address') aria-invalid="true" @enderror>{{ old('delivery_address', auth()->user()?->address ?: $savedPartner?->address) }}</textarea>
                            @error('delivery_address')<p class="field-error">{{ $message }}</p>@enderror
                        </div>

                        <div class="mt-3">
                            <label class="checkout-label" for="delivery_instructions">Delivery Instructions <span class="normal-case">(optional)</span></label>
                            <input id="delivery_instructions" name="delivery_instructions" value="{{ old('delivery_instructions') }}" placeholder="Gate code, preferred delivery window, or reception drop-off note" class="input">
                        </div>
                    </div>

                    <div class="checkout-panel">
                        <h2 class="checkout-panel-title"><span>03</span> Payment Method</h2>
                        <div class="payment-method-grid" role="radiogroup" aria-label="Payment method">
                            <label class="payment-option-card">
                                <input type="radio" name="payment_method" value="cod" @checked($selectedPayment === 'cod') required>
                                <div class="payment-option-body">
                                    <strong>Cash on Delivery (COD)</strong>
                                    <span>Pay in cash when your order arrives at your doorstep</span>
                                </div>
                            </label>
                            <label class="payment-option-card">
                                <input type="radio" name="payment_method" value="bkash" @checked($selectedPayment === 'bkash')>
                                <div class="payment-option-body">
                                    <strong>bKash Mobile Payment</strong>
                                    <span>Fast mobile wallet payment upon order confirmation</span>
                                </div>
                            </label>
                            <label class="payment-option-card">
                                <input type="radio" name="payment_method" value="nagad" @checked($selectedPayment === 'nagad')>
                                <div class="payment-option-body">
                                    <strong>Nagad Mobile Payment</strong>
                                    <span>Instant Nagad transfer with order reference</span>
                                </div>
                            </label>
                            <label class="payment-option-card">
                                <input type="radio" name="payment_method" value="bank_transfer" @checked($selectedPayment === 'bank_transfer')>
                                <div class="payment-option-body">
                                    <strong>Bank Transfer</strong>
                                    <span>Direct bank deposit or electronic fund transfer</span>
                                </div>
                            </label>
                        </div>
                        @error('payment_method')<p class="field-error mt-2">{{ $message }}</p>@enderror
                    </div>
                </div>
                <aside class="commerce-aside-col" aria-label="Checkout order summary">
                    <div class="commerce-summary-card commerce-summary-sticky">
                        <div class="commerce-summary-head-row">
                            <h2 class="commerce-summary-heading" style="margin:0">Order Summary</h2>
                            <a href="{{ route('storefront.cart') }}" class="text-link" style="padding:0;font-size:13px">Edit Cart ({{ $totalPacks }})</a>
                        </div>

                        <ul class="checkout-mini-list">
                            @foreach ($cart['items'] as $line)
                                @php
                                    $fam = in_array($line['item']->product_family, ['water', 'electrolyte', 'juice'], true) ? $line['item']->product_family : 'water';
                                    $vLabel = $line['variant_code'] ?: ((int) ($line['item']->volume_ml ?: 500) . 'ml');
                                @endphp
                                <li class="checkout-mini-item">
                                    <img src="{{ asset('liquid/'.$fam.'.webp') }}" alt="" width="34" height="48" class="commerce-thumb">
                                    <div class="checkout-mini-info">
                                        <strong>{{ $line['item']->name }}</strong>
                                        <span>{{ ucfirst($line['pack_unit']) }} ({{ $vLabel }}) × {{ (int) $line['pack_qty'] }} · {{ (int) $line['base_qty'] }} bottles</span>
                                    </div>
                                    <strong class="mono checkout-mini-price">BDT {{ number_format($line['line_total'], 2) }}</strong>
                                </li>
                            @endforeach
                        </ul>

                        <div class="commerce-summary-lines">
                            <div class="commerce-summary-line">
                                <span>Subtotal ({{ $totalBottles }} bottles)</span>
                                <strong class="mono">BDT {{ number_format($cart['subtotal'], 2) }}</strong>
                            </div>
                            @if (($cart['discount_total'] ?? 0) > 0)
                                <div class="commerce-summary-line commerce-summary-line--discount">
                                    <span>Case / Pack Discount</span>
                                    <strong class="mono">−BDT {{ number_format($cart['discount_total'], 2) }}</strong>
                                </div>
                            @endif
                            <div class="commerce-summary-line">
                                <span>Delivery Charge</span>
                                <strong class="mono" data-checkout-delivery>{{ $deliveryCharge > 0 ? 'BDT ' . number_format($deliveryCharge, 2) : 'FREE' }}</strong>
                            </div>
                            <div class="commerce-summary-line commerce-summary-line--total">
                                <strong>Total Payable</strong>
                                <strong class="mono" data-checkout-total>BDT {{ number_format($grandTotal, 2) }}</strong>
                            </div>
                        </div>

                        <button type="submit" class="transmit commerce-primary-cta" data-loading-text="Placing Order…" data-checkout-submit-btn>
                            <span data-button-label>Confirm &amp; Place Order · BDT <span data-checkout-btn-total>{{ number_format($grandTotal, 2) }}</span></span>
                            <x-storefront.liquid-icon name="out"/>
                        </button>

                        <ul class="commerce-trust-list" aria-label="Checkout assurance">
                            <li><x-storefront.liquid-icon name="shield"/> Atomic FEFO lot reservation on confirmation</li>
                            <li><x-storefront.liquid-icon name="check"/> Instant order reference &amp; tracking link</li>
                        </ul>
                    </div>
                </aside>
            </form>
        </div>
    </section>
@endsection
