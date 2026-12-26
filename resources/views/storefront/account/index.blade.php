@extends('storefront.layouts.app')
@section('tone', 'ink')
@section('room', 'account')

@section('content')
    <section class="commerce-shell editorial-section" aria-labelledby="account-page-title">
        <span class="editorial-bg-word" aria-hidden="true">ACCOUNT</span>
        <div class="container-page commerce-container">
            <header class="commerce-page-header">
                <div>
                    <p class="eyebrow"><x-storefront.liquid-icon name="waves"/> Vita-Origin Customer Portal</p>
                    <h1 id="account-page-title">My customer <em>account.</em></h1>
                    <p class="commerce-subtitle">Manage your profile, saved delivery address, active orders, and one-click reorders.</p>
                </div>
                <div class="commerce-header-actions">
                    <a href="{{ route('storefront.products.index') }}" class="pill pill-sm pill-ghost">Browse Products</a>
                    <a href="{{ route('storefront.cart') }}" class="pill pill-sm">View Cart ({{ $cartItemCount ?? 0 }})</a>
                </div>
            </header>

            @if (session('status'))
                <div class="receipt-plate mb-4" role="status"><p style="margin:0">{{ session('status') }}</p></div>
            @endif
            @if ($errors->any())
                <div class="notice-error mb-4" role="alert">{{ $errors->first() }}</div>
            @endif

            @if ($partner && in_array($partner->partner_type, ['dealer', 'distributor'], true) && $partner->is_approved)
                <div class="receipt-plate mb-6" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:1rem">
                    <div>
                        <p class="eyebrow">Authorized {{ ucfirst($partner->partner_type) }} Account ({{ $partner->code }})</p>
                        <p style="margin:0">Access wholesale pricing, carton/case bulk ordering, and credit terms in the Dealer Portal.</p>
                    </div>
                    <a href="{{ route('storefront.dealer.dashboard') }}" class="pill">Open Wholesale Dealer Portal <x-storefront.liquid-icon name="out"/></a>
                </div>
            @endif

            <div class="checkout-panel mb-6">
                <h2 class="checkout-panel-title"><span>01</span> Profile &amp; Saved Delivery Address</h2>
                <form method="POST" action="{{ route('storefront.account.profile.update') }}" class="brief-form">
                    @csrf
                    @method('PUT')
                    <div class="checkout-grid-3">
                        <div>
                            <label class="checkout-label" for="acc_name">Full Name *</label>
                            <input id="acc_name" name="name" value="{{ old('name', $user->name) }}" required class="input">
                        </div>
                        <div>
                            <label class="checkout-label" for="acc_phone">Phone Number *</label>
                            <input id="acc_phone" name="phone" value="{{ old('phone', $user->phone ?: $partner?->phone) }}" required class="input">
                        </div>
                        <div>
                            <label class="checkout-label" for="acc_city">City / District</label>
                            <input id="acc_city" name="city" value="{{ old('city', $partner?->city ?: 'Dhaka') }}" class="input">
                        </div>
                    </div>
                    <div class="mt-3">
                        <label class="checkout-label" for="acc_address">Saved Delivery Address *</label>
                        <textarea id="acc_address" name="address" rows="2" required class="input">{{ old('address', $user->address ?: $partner?->address) }}</textarea>
                    </div>
                    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:1rem;margin-top:1rem">
                        <button type="submit" class="pill">Save Profile &amp; Address</button>
                    </div>
                </form>
            </div>

            <div class="checkout-panel">
                <h2 class="checkout-panel-title"><span>02</span> Order History &amp; Active Orders ({{ $orders->total() }})</h2>
                @forelse ($orders as $order)
                    <div class="commerce-card mb-4">
                        <div class="commerce-card-head">
                            <div>
                                <p class="eyebrow" style="margin:0">{{ $order->number }} · {{ $order->order_date?->format('d M Y') }}</p>
                                <h3 style="margin:.2rem 0;font-size:1.1rem">
                                    Status: {{ ucfirst(str_replace('_', ' ', $order->status)) }}
                                    · Payment: {{ ucfirst(str_replace('_', ' ', $order->payment_status)) }}
                                </h3>
                            </div>
                            <div class="commerce-highlight-total mono">
                                {{ $order->currency_code }} {{ number_format((float) $order->grand_total, 2) }}
                            </div>
                        </div>

                        <ul class="commerce-line-list">
                            @foreach ($order->lines as $line)
                                <li>
                                    {{ $line->item_name ?: $line->item?->name }}
                                    — {{ number_format((float) $line->qty_ordered, 0) }} bottles
                                    ({{ $order->currency_code }} {{ number_format((float) $line->line_total ?: ((float) $line->qty_ordered * (float) $line->unit_price), 2) }})
                                </li>
                            @endforeach
                        </ul>

                        <div class="commerce-card-foot">
                            <a href="{{ route('storefront.orders.track', $order->tracking_token) }}" class="pill pill-sm pill-ghost">Track Order</a>
                            <form method="POST" action="{{ route('storefront.account.orders.reorder', $order) }}">
                                @csrf
                                <button type="submit" class="pill pill-sm">Reorder</button>
                            </form>
                            @if (in_array($order->status, ['pending', 'draft', 'confirmed'], true))
                                <form method="POST" action="{{ route('storefront.account.orders.cancel', $order) }}">
                                    @csrf
                                    <input type="hidden" name="reason" value="Cancelled from customer account">
                                    <button type="submit" class="pill pill-sm pill-ghost" style="color:#b91c1c">Cancel Order</button>
                                </form>
                            @endif
                            @if (in_array($order->status, ['dispatched', 'delivered'], true))
                                <form method="POST" action="{{ route('storefront.account.orders.return', $order) }}">
                                    @csrf
                                    <input type="hidden" name="condition" value="good">
                                    <input type="hidden" name="reason" value="Customer return request">
                                    <button type="submit" class="pill pill-sm pill-ghost">Request Return</button>
                                </form>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="receipt-plate">
                        <p style="margin:0">You have not placed any beverage orders yet. <a href="{{ route('storefront.products.index') }}" class="text-link">Explore our product catalogue →</a></p>
                    </div>
                @endforelse
                <div class="mt-4">{{ $orders->links() }}</div>
            </div>
        </div>
    </section>
@endsection
