@extends('storefront.layouts.app')
@section('tone', 'ink')
@section('room', 'track')

@section('content')
    <section class="commerce-shell editorial-section" aria-labelledby="track-page-title">
        <span class="editorial-bg-word" aria-hidden="true">TRACK</span>
        <div class="container-page commerce-container">
            <x-storefront.commerce-steps step="track" :token="$order?->tracking_token" />

            <header class="commerce-page-header">
                <div>
                    <p class="eyebrow"><x-storefront.liquid-icon name="truck"/> Vita-Origin Fulfillment &amp; Logistics</p>
                    <h1 id="track-page-title">Track your <em>order.</em></h1>
                    <p class="commerce-subtitle">Check real-time order confirmation, quality-released lot allocation, and delivery status.</p>
                </div>
                <div class="commerce-header-actions">
                    <a href="{{ route('storefront.products.index') }}" class="pill pill-sm pill-ghost">← Browse Products</a>
                </div>
            </header>

            @if (session('status'))
                <div class="receipt-plate mb-4" role="status">
                    <p style="margin:0">{{ session('status') }}</p>
                </div>
            @endif

            @if (($lookupAttempted ?? false) && ! $order)
                <div class="notice-error mb-4" role="alert">
                    No matching order was found for Order Number <strong>{{ request('order_number') }}</strong> and contact <strong>{{ request('contact') }}</strong>. Please check your details and try again.
                </div>
            @endif

            @if ($order)
                @php
                    $statusStep = match ($order->status) {
                        'confirmed', 'processing' => 2,
                        'partially_dispatched', 'dispatched' => 3,
                        'delivered', 'completed' => 4,
                        default => 1,
                    };
                    $isCancelled = in_array($order->status, ['cancelled', 'returned'], true);
                @endphp

                <div class="commerce-card mb-6" data-order-confirmation>
                    <div class="commerce-card-head">
                        <div>
                            <p class="eyebrow" style="margin-bottom:.25rem">Order Reference: {{ $order->number }} · {{ $order->order_date?->format('d M Y') }}</p>
                            <h2 class="chapter-title" style="margin:0">Status: {{ ucfirst(str_replace('_', ' ', $order->status)) }}</h2>
                        </div>
                        <span class="product-stock-pill product-stock-pill--{{ $isCancelled ? 'danger' : 'success' }}">{{ strtoupper(str_replace('_', ' ', $order->order_channel)) }}</span>
                    </div>

                    @unless ($isCancelled)
                        <ol class="tracking-timeline" aria-label="Order fulfillment milestones">
                            <li class="{{ $statusStep >= 1 ? 'is-complete' : '' }}">
                                <span class="tracking-dot">1</span>
                                <strong>Order Placed</strong>
                                <small>{{ $order->order_date?->format('d M Y') }}</small>
                            </li>
                            <li class="{{ $statusStep >= 2 ? 'is-complete' : '' }}">
                                <span class="tracking-dot">2</span>
                                <strong>Confirmed &amp; QA Lot Reserved</strong>
                                <small>{{ $statusStep >= 2 ? 'FEFO stock allocated' : 'Awaiting confirmation' }}</small>
                            </li>
                            <li class="{{ $statusStep >= 3 ? 'is-complete' : '' }}">
                                <span class="tracking-dot">3</span>
                                <strong>Dispatched for Delivery</strong>
                                <small>{{ $order->shipments->isNotEmpty() ? ('Shipment ' . $order->shipments->first()->number) : 'Preparing dispatch' }}</small>
                            </li>
                            <li class="{{ $statusStep >= 4 ? 'is-complete' : '' }}">
                                <span class="tracking-dot">4</span>
                                <strong>Delivered</strong>
                                <small>{{ $statusStep >= 4 ? 'Completed' : 'In transit / scheduled' }}</small>
                            </li>
                        </ol>
                    @endunless
                    <div class="confirmation-info-grid mt-3">
                        <div>
                            <p class="commerce-meta-p"><strong>Customer:</strong> {{ $order->customer_name ?: $order->customer?->name }} ({{ $order->customer_phone }})</p>
                            <p class="commerce-meta-p"><strong>Delivery Address:</strong> {{ $order->delivery_address }}{{ $order->delivery_city ? ', ' . $order->delivery_city : '' }}</p>
                        </div>
                        <div>
                            <p class="commerce-meta-p"><strong>Payment Method:</strong> {{ strtoupper($order->payment_method ?: 'COD') }}</p>
                            <p class="commerce-meta-p"><strong>Payment Status:</strong> {{ ucfirst(str_replace('_', ' ', $order->payment_status)) }}</p>
                        </div>
                    </div>

                    <ul class="commerce-line-list">
                        @foreach ($order->lines as $line)
                            <li>
                                <strong>{{ $line->item_name ?: $line->item?->name }}</strong>
                                @if($line->packaging_snapshot) ({{ strtoupper($line->packaging_snapshot) }}) @endif
                                — {{ number_format((float) $line->qty_ordered, 0) }} bottles
                                @ {{ $order->currency_code }} {{ number_format((float) $line->unit_price, 2) }}
                                = <strong>{{ $order->currency_code }} {{ number_format((float) $line->line_total ?: ((float) $line->qty_ordered * (float) $line->unit_price), 2) }}</strong>
                            </li>
                        @endforeach
                    </ul>

                    <div class="commerce-card-foot">
                        <div>
                            <span>Subtotal: {{ $order->currency_code }} {{ number_format((float) $order->subtotal, 2) }}</span>
                            @if((float) $order->delivery_charge > 0) · <span>Delivery: {{ $order->currency_code }} {{ number_format((float) $order->delivery_charge, 2) }}</span> @endif
                            · <strong class="commerce-highlight-total">Order Total: {{ $order->currency_code }} {{ number_format((float) $order->grand_total, 2) }}</strong>
                        </div>
                        <div class="commerce-actions-row" style="margin-top:0">
                            <a href="{{ route('storefront.orders.confirmation', ['token' => $order->tracking_token]) }}" class="pill pill-sm pill-ghost">View Receipt</a>
                            <a href="{{ route('storefront.products.index') }}" class="pill pill-sm pill-ghost">Continue Shopping</a>
                            @auth
                                <a href="{{ route('storefront.account.index') }}" class="pill pill-sm">My Account</a>
                            @endauth
                        </div>
                    </div>
                </div>
            @endif

            <div class="checkout-panel">
                <h2 class="checkout-panel-title"><span>01</span> {{ $order ? 'Track Another Order' : 'Lookup Order by Reference & Contact' }}</h2>
                <form method="GET" action="{{ route('storefront.orders.track') }}" class="brief-form">
                    <div class="brief-grid">
                        <div>
                            <label class="checkout-label" for="order_number">Order Number <span aria-hidden="true">*</span></label>
                            <input id="order_number" name="order_number" value="{{ request('order_number') }}" placeholder="e.g. SO000001" required class="input">
                        </div>
                        <div>
                            <label class="checkout-label" for="contact">Email or Phone Used on Order <span aria-hidden="true">*</span></label>
                            <input id="contact" name="contact" value="{{ request('contact') }}" placeholder="you@example.com or +88017…" required class="input">
                        </div>
                    </div>
                    <button type="submit" class="transmit mt-2"><span>Check Order Status</span><x-storefront.liquid-icon name="next"/></button>
                </form>
            </div>
        </div>
    </section>
@endsection
