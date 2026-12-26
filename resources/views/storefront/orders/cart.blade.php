@extends('storefront.layouts.app')
@section('tone', 'ink')
@section('room', 'cart')

@section('content')
    @php
        $hasItems = ! empty($cart['items']);
        $totalPacks = collect($cart['items'] ?? [])->sum(fn ($l) => (int) $l['pack_qty']);
        $totalBottles = collect($cart['items'] ?? [])->sum(fn ($l) => (int) $l['base_qty']);
        $defaultZone = $zones->first();
        $estDelivery = $defaultZone ? (float) $defaultZone->delivery_charge : 80.0;
        $freeMin = $defaultZone && $defaultZone->free_delivery_min_amount ? (float) $defaultZone->free_delivery_min_amount : 0.0;
        if ($freeMin > 0 && ($cart['subtotal'] ?? 0) >= $freeMin) {
            $estDelivery = 0.0;
        }
        if (! $hasItems) {
            $estDelivery = 0.0;
        }
        $estTotal = ($cart['subtotal'] ?? 0) + ($cart['tax_total'] ?? 0) + $estDelivery;
    @endphp

    <section class="commerce-shell editorial-section" aria-labelledby="cart-page-title" data-cart-page>
        <span class="editorial-bg-word" aria-hidden="true">CART</span>
        <div class="container-page commerce-container">
            <x-storefront.commerce-steps step="cart" />

            <header class="commerce-page-header">
                <div>
                    <p class="eyebrow"><x-storefront.liquid-icon name="waves"/> Vita-Origin Direct Store</p>
                    <h1 id="cart-page-title">Shopping <em>cart.</em></h1>
                    <p class="commerce-subtitle" data-cart-header-summary>
                        @if ($hasItems)
                            Review your selected beverages ({{ $totalPacks }} {{ \Illuminate\Support\Str::plural('pack', $totalPacks) }} · {{ $totalBottles }} {{ \Illuminate\Support\Str::plural('bottle', $totalBottles) }}) before proceeding to checkout.
                        @else
                            Your shopping cart is currently empty.
                        @endif
                    </p>
                </div>
                <div class="commerce-header-actions">
                    <a href="{{ route('storefront.products.index') }}" class="pill pill-sm pill-ghost">← Continue Shopping</a>
                    @if ($hasItems)
                        <form method="POST" action="{{ route('storefront.cart.clear') }}" data-cart-clear-form>
                            @csrf
                            <button type="submit" class="pill pill-sm pill-ghost cart-clear-btn">Clear Cart</button>
                        </form>
                    @endif
                </div>
            </header>

            @if (session('status'))
                <div class="receipt-plate mb-4" role="status" data-cart-status-banner>
                    <p style="margin:0">{{ session('status') }}</p>
                </div>
            @endif
            @if ($errors->any())
                <div class="notice-error mb-4" role="alert">{{ $errors->first() }}</div>
            @endif

            <div class="commerce-split-layout" data-cart-filled-view @if(! $hasItems) hidden @endif>
                <div class="commerce-main-col">
                    <form method="POST" action="{{ route('storefront.cart.update') }}" data-cart-update-form>
                        @csrf
                        <div class="commerce-list" data-cart-items-list>
                            @foreach ($cart['items'] as $key => $line)
                                @php
                                    $fam = in_array($line['item']->product_family, ['water', 'electrolyte', 'juice'], true) ? $line['item']->product_family : 'water';
                                    $mult = max(1, (int) round($line['base_qty'] / max(1, $line['pack_qty'])));
                                    $packLabel = match ($line['pack_unit']) {
                                        'carton' => "Carton ({$mult}× bottles)",
                                        'case' => "Case ({$mult}× bottles · 5% Off)",
                                        default => 'Single Bottle (1×)',
                                    };
                                    $variantLabel = $line['variant_code'] ?: ((int) ($line['item']->volume_ml ?: 500) . 'ml');
                                    $packPrice = round((float) $line['unit_price'] * $mult, 2);
                                @endphp
                                <article class="commerce-row cart-line-card" data-cart-row="{{ $key }}">
                                    <img src="{{ asset('liquid/'.$fam.'.webp') }}" alt="{{ $line['item']->name }}" class="commerce-thumb" width="48" height="68">
                                    <div class="commerce-row-info">
                                        <div class="cart-line-title-row">
                                            <strong>{{ $line['item']->name }}</strong>
                                            <span class="cart-pack-chip">{{ $packLabel }} · {{ $variantLabel }}</span>
                                        </div>
                                        <span class="commerce-row-meta" data-cart-row-meta="{{ $key }}">
                                            BDT {{ number_format($packPrice, 2) }} / {{ $line['pack_unit'] }}
                                            · <span data-cart-row-bottles="{{ $key }}">{{ (int) $line['base_qty'] }}</span> bottles @ BDT {{ number_format($line['unit_price'], 2) }} each
                                        </span>
                                    </div>
                                    <div class="commerce-row-qty">
                                        <label class="sr-only" for="qty_{{ md5($key) }}">Quantity for {{ $line['item']->name }}</label>
                                        <div class="qty-stepper">
                                            <button type="button" class="qty-stepper-btn" data-cart-qty-step="-1" data-cart-key="{{ $key }}" aria-label="Decrease quantity for {{ $line['item']->name }}">−</button>
                                            <input id="qty_{{ md5($key) }}" type="number" name="quantities[{{ $key }}]" value="{{ (int) $line['pack_qty'] }}" min="0" max="500" class="input commerce-qty-field" data-cart-qty-input="{{ $key }}">
                                            <button type="button" class="qty-stepper-btn" data-cart-qty-step="1" data-cart-key="{{ $key }}" aria-label="Increase quantity for {{ $line['item']->name }}">+</button>
                                        </div>
                                    </div>
                                    <div class="cart-line-end">
                                        <div class="commerce-row-total mono" data-cart-line-total="{{ $key }}">BDT {{ number_format($line['line_total'], 2) }}</div>
                                        <button type="button" class="cart-remove-link" data-cart-remove-btn="{{ $key }}" aria-label="Remove {{ $line['item']->name }} from cart">Remove</button>
                                    </div>
                                </article>
                            @endforeach
                        </div>
                        <div class="commerce-actions-row cart-manual-bar">
                            <button type="submit" class="pill pill-sm pill-ghost" data-cart-manual-submit>Update Quantities</button>
                        </div>
                    </form>
                </div>
                <aside class="commerce-aside-col" aria-label="Order summary">
                    <div class="commerce-summary-card commerce-summary-sticky">
                        <h2 class="commerce-summary-heading">Order Summary</h2>

                        @if ($freeMin > 0)
                            @php
                                $remainingForFree = max(0.0, $freeMin - ($cart['subtotal'] ?? 0));
                                $freeProgressPct = min(100, (int) round((($cart['subtotal'] ?? 0) / $freeMin) * 100));
                            @endphp
                            <div class="free-delivery-meter" data-free-delivery-box data-free-min="{{ $freeMin }}">
                                <p data-free-delivery-text>
                                    @if ($remainingForFree > 0)
                                        Add <strong>BDT {{ number_format($remainingForFree, 2) }}</strong> more for <strong>FREE delivery</strong>
                                    @else
                                        ✓ Qualifies for <strong>FREE standard delivery</strong>!
                                    @endif
                                </p>
                                <div class="free-delivery-bar" aria-hidden="true">
                                    <span style="width: {{ $freeProgressPct }}%" data-free-delivery-fill></span>
                                </div>
                            </div>
                        @endif

                        <div class="commerce-summary-lines">
                            <div class="commerce-summary-line">
                                <span>Subtotal (<span data-cart-summary-packs>{{ $totalPacks }}</span> {{ \Illuminate\Support\Str::plural('pack', $totalPacks) }})</span>
                                <strong class="mono" data-cart-subtotal>BDT {{ number_format($cart['subtotal'], 2) }}</strong>
                            </div>
                            <div class="commerce-summary-line commerce-summary-line--discount" data-cart-discount-row @if(($cart['discount_total'] ?? 0) <= 0) hidden @endif>
                                <span>Case / Pack Discount</span>
                                <strong class="mono" data-cart-discount>−BDT {{ number_format($cart['discount_total'] ?? 0, 2) }}</strong>
                            </div>
                            <div class="commerce-summary-line">
                                <span>Estimated Delivery</span>
                                <strong class="mono" data-cart-delivery>{{ $estDelivery > 0 ? 'BDT ' . number_format($estDelivery, 2) : 'FREE' }}</strong>
                            </div>
                            <div class="commerce-summary-line commerce-summary-line--total">
                                <strong>Estimated Total</strong>
                                <strong class="mono" data-cart-total>BDT {{ number_format($estTotal, 2) }}</strong>
                            </div>
                        </div>

                        <a href="{{ route('storefront.checkout') }}" class="pill commerce-primary-cta" data-proceed-checkout>
                            <span>Proceed to Checkout</span>
                            <x-storefront.liquid-icon name="next"/>
                        </a>

                        <ul class="commerce-trust-list" aria-label="Shopping guarantees">
                            <li><x-storefront.liquid-icon name="shield"/> Guest checkout available — no account required</li>
                            <li><x-storefront.liquid-icon name="truck"/> Cash on Delivery, bKash, Nagad &amp; Bank Transfer</li>
                            <li><x-storefront.liquid-icon name="flask"/> Every bottle allocated from QA-released lots</li>
                        </ul>
                    </div>
                </aside>
            </div>

            <div class="commerce-empty-card" data-cart-empty-view @if($hasItems) hidden @endif>
                <div class="commerce-empty-inner">
                    <span class="commerce-empty-icon"><x-storefront.liquid-icon name="waves"/></span>
                    <h2>Your beverage cart is empty</h2>
                    <p>Choose single bottles, 12-pack cartons, or 24-pack cases from our drinking water, electrolyte, and fruit juice collections.</p>
                    <div class="commerce-empty-actions">
                        <a href="{{ route('storefront.products.index') }}" class="pill">Explore Product Catalogue <x-storefront.liquid-icon name="next"/></a>
                        <a href="{{ route('storefront.orders.track') }}" class="pill pill-ghost">Track an Existing Order</a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <form id="cart-single-remove-form" method="POST" action="{{ route('storefront.cart.remove') }}" hidden>
        @csrf
        <input type="hidden" name="cart_key" id="cart-single-remove-key" value="">
    </form>
@endsection
