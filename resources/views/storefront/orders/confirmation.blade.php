@extends('storefront.layouts.app')
@section('tone', 'ink')
@section('room', 'confirmation')

@section('content')
    @php
        $paymentLabel = match ($order->payment_method) {
            'cod' => 'Cash on Delivery (COD)',
            'bkash' => 'bKash Mobile Payment',
            'nagad' => 'Nagad Mobile Payment',
            'bank_transfer' => 'Bank Transfer',
            'credit_terms' => 'Approved Credit Terms',
            default => strtoupper($order->payment_method ?: 'COD'),
        };
    @endphp

    <section class="commerce-shell editorial-section" aria-labelledby="confirmation-title" data-order-confirmation>
        <span class="editorial-bg-word" aria-hidden="true">CONFIRMED</span>
        <div class="container-page commerce-container">
            <x-storefront.commerce-steps step="confirmation" :token="$order->tracking_token" />

            <div class="confirmation-hero-card">
                <div class="confirmation-badge-icon" aria-hidden="true">✓</div>
                <div class="confirmation-hero-copy">
                    <p class="eyebrow" style="margin-bottom:.25rem">Order Reference · {{ $order->number }}</p>
                    <h1 id="confirmation-title">Thank you, <em>{{ $order->customer_name ?: $order->customer?->name }}!</em></h1>
                    <p class="commerce-subtitle">
                        Your beverage order <strong>{{ $order->number }}</strong> has been received
                        @if ($order->status === 'confirmed')
                            and quality-released stock has been reserved for dispatch.
                        @else
                            and is being prepared by our fulfillment team.
                        @endif
                    </p>
                </div>
                <div class="confirmation-hero-actions">
                    <a href="{{ route('storefront.orders.track', ['token' => $order->tracking_token]) }}" class="pill">
                        Track Live Order Status <x-storefront.liquid-icon name="next"/>
                    </a>
                    <button type="button" onclick="window.print()" class="pill pill-ghost">Print Receipt</button>
                </div>
            </div>

            <div class="confirmation-info-grid">
                <div class="commerce-card">
                    <p class="eyebrow">01 · Customer Contact</p>
                    <strong>{{ $order->customer_name ?: $order->customer?->name }}</strong>
                    <p class="commerce-meta-p">{{ $order->customer_phone }}</p>
                    <p class="commerce-meta-p">{{ $order->customer_email }}</p>
                </div>
                <div class="commerce-card">
                    <p class="eyebrow">02 · Delivery Address</p>
                    <strong>{{ $order->delivery_city ?: 'Dhaka' }}{{ $order->deliveryZone ? ' · ' . $order->deliveryZone->name : '' }}</strong>
                    <p class="commerce-meta-p">{{ $order->delivery_address }}</p>
                    @if ($order->notes)
                        <p class="commerce-meta-p">{{ $order->notes }}</p>
                    @endif
                </div>
                <div class="commerce-card">
                    <p class="eyebrow">03 · Payment &amp; Status</p>
                    <strong>{{ $paymentLabel }}</strong>
                    <p class="commerce-meta-p">Order Status: <strong>{{ ucfirst(str_replace('_', ' ', $order->status)) }}</strong></p>
                    <p class="commerce-meta-p">Payment Status: <strong>{{ ucfirst(str_replace('_', ' ', $order->payment_status)) }}</strong></p>
                </div>
            </div>
            <div class="commerce-card mt-4">
                <div class="commerce-card-head">
                    <h2 class="checkout-panel-title" style="margin:0">Order Items ({{ $order->lines->count() }})</h2>
                    <span class="mono">{{ $order->order_date?->format('d M Y') }}</span>
                </div>

                <div class="commerce-list mt-3">
                    @foreach ($order->lines as $line)
                        @php
                            $fam = in_array($line->item?->product_family, ['water', 'electrolyte', 'juice'], true) ? $line->item->product_family : 'water';
                            $lineTotal = (float) ($line->line_total ?: ((float) $line->qty_ordered * (float) $line->unit_price));
                        @endphp
                        <div class="commerce-row">
                            <img src="{{ asset('liquid/'.$fam.'.webp') }}" alt="" width="40" height="58" class="commerce-thumb">
                            <div class="commerce-row-info">
                                <strong>{{ $line->item_name ?: $line->item?->name }}</strong>
                                <span class="commerce-row-meta">
                                    @if ($line->packaging_snapshot) {{ strtoupper($line->packaging_snapshot) }} · @endif
                                    {{ number_format((float) $line->qty_ordered, 0) }} bottles @ {{ $order->currency_code }} {{ number_format((float) $line->unit_price, 2) }}
                                </span>
                            </div>
                            <div class="commerce-row-total mono">{{ $order->currency_code }} {{ number_format($lineTotal, 2) }}</div>
                        </div>
                    @endforeach
                </div>

                <div class="confirmation-totals-box">
                    <div class="commerce-summary-line">
                        <span>Subtotal</span>
                        <strong class="mono">{{ $order->currency_code }} {{ number_format((float) $order->subtotal, 2) }}</strong>
                    </div>
                    @if ((float) $order->discount_total > 0)
                        <div class="commerce-summary-line commerce-summary-line--discount">
                            <span>Discount</span>
                            <strong class="mono">−{{ $order->currency_code }} {{ number_format((float) $order->discount_total, 2) }}</strong>
                        </div>
                    @endif
                    <div class="commerce-summary-line">
                        <span>Delivery Charge</span>
                        <strong class="mono">{{ (float) $order->delivery_charge > 0 ? $order->currency_code . ' ' . number_format((float) $order->delivery_charge, 2) : 'FREE' }}</strong>
                    </div>
                    <div class="commerce-summary-line commerce-summary-line--total">
                        <strong>Order Total</strong>
                        <strong class="mono">{{ $order->currency_code }} {{ number_format((float) $order->grand_total, 2) }}</strong>
                    </div>
                </div>

                <div class="commerce-card-foot">
                    <a href="{{ route('storefront.products.index') }}" class="pill pill-sm pill-ghost">← Continue Shopping</a>
                    <div style="display:flex;gap:.5rem;flex-wrap:wrap">
                        @auth
                            <a href="{{ route('storefront.account.index') }}" class="pill pill-sm pill-ghost">My Account Orders</a>
                        @else
                            <a href="{{ route('storefront.register') }}" class="pill pill-sm pill-ghost">Save Details for Next Time</a>
                        @endauth
                        <a href="{{ route('storefront.orders.track', ['token' => $order->tracking_token]) }}" class="pill pill-sm">Track Order Progress →</a>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
