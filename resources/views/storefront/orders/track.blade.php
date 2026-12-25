@extends('storefront.layouts.app')
@section('tone', 'ink')
@section('room', 'inquiry')

@section('content')
    <x-storefront.correspondence title="Track Your Order" eyebrow="Vita-Origin Logistics" lead="Check live order confirmation, quality-released lot allocation, and delivery status.">
        @if (session('status'))
            <div class="receipt-plate mb-4" role="status">
                <p class="eyebrow">Order Confirmation</p>
                <p>{{ session('status') }}</p>
            </div>
        @endif

        @if ($order)
            <div class="receipt-plate mb-6" data-order-confirmation>
                <div style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:1rem">
                    <div>
                        <p class="eyebrow">Order Reference: {{ $order->number }}</p>
                        <h2 class="chapter-title">Status: {{ ucfirst(str_replace('_', ' ', $order->status)) }}</h2>
                    </div>
                    <span class="pill pill-ghost" style="pointer-events:none">{{ strtoupper(str_replace('_', ' ', $order->order_channel)) }}</span>
                </div>
                <p><strong>Payment Method:</strong> {{ strtoupper($order->payment_method ?: 'COD') }} · <strong>Payment Status:</strong> {{ ucfirst(str_replace('_', ' ', $order->payment_status)) }}</p>
                <p><strong>Customer:</strong> {{ $order->customer_name ?: $order->customer?->name }} ({{ $order->customer_phone }}) · <strong>Delivery Address:</strong> {{ $order->delivery_address }}</p>
                <ul class="mt-3">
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
                <div style="margin-top:1rem;padding-top:.75rem;border-top:1px solid rgba(157,225,255,.16);display:flex;justify-content:space-between;flex-wrap:wrap;gap:1rem">
                    <div>
                        <span>Subtotal: {{ $order->currency_code }} {{ number_format((float) $order->subtotal, 2) }}</span>
                        @if((float) $order->delivery_charge > 0) · <span>Delivery: {{ $order->currency_code }} {{ number_format((float) $order->delivery_charge, 2) }}</span> @endif
                        · <strong style="color:#9de1ff">Order Total: {{ $order->currency_code }} {{ number_format((float) $order->grand_total, 2) }}</strong>
                    </div>
                    <div style="display:flex;gap:.5rem;flex-wrap:wrap">
                        <a href="{{ route('storefront.products.index') }}" class="pill pill-ghost">Continue Shopping</a>
                        @auth
                            <a href="{{ route('storefront.account.index') }}" class="pill pill-ghost">View in My Account</a>
                        @endauth
                    </div>
                </div>
            </div>
        @endif

        <form method="GET" action="{{ route('storefront.orders.track') }}" class="brief-form">
            <h2 class="sheet-title">Lookup Order by Reference &amp; Contact</h2>
            <div class="brief-grid">
                <div>
                    <label class="eyebrow" for="order_number">Order Number *</label>
                    <input id="order_number" name="order_number" value="{{ request('order_number') }}" placeholder="SO000001" required class="input">
                </div>
                <div>
                    <label class="eyebrow" for="contact">Email or Phone Used on Order *</label>
                    <input id="contact" name="contact" value="{{ request('contact') }}" placeholder="you@example.com" required class="input">
                </div>
            </div>
            <button type="submit" class="transmit mt-4"><span>Check Order Status</span><x-storefront.liquid-icon name="next"/></button>
        </form>
    </x-storefront.correspondence>
@endsection
