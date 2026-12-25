@extends('storefront.layouts.app')
@section('tone', 'ink')
@section('room', 'inquiry')

@section('content')
    <x-storefront.correspondence title="My Customer Account" eyebrow="Vita-Origin Customer Portal" lead="Manage your profile, saved delivery address, active orders, invoices, and reorders.">
        @if (session('status'))
            <div class="receipt-plate mb-4" role="status"><p>{{ session('status') }}</p></div>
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

        <div class="mb-6">
            <h2 class="sheet-title">01 · Profile &amp; Saved Delivery Address</h2>
            <form method="POST" action="{{ route('storefront.account.profile.update') }}" class="brief-form">
                @csrf
                @method('PUT')
                <div class="brief-grid">
                    <div>
                        <label class="eyebrow" for="acc_name">Full Name *</label>
                        <input id="acc_name" name="name" value="{{ old('name', $user->name) }}" required class="input">
                    </div>
                    <div>
                        <label class="eyebrow" for="acc_phone">Phone Number *</label>
                        <input id="acc_phone" name="phone" value="{{ old('phone', $user->phone ?: $partner?->phone) }}" required class="input">
                    </div>
                    <div>
                        <label class="eyebrow" for="acc_city">City / District</label>
                        <input id="acc_city" name="city" value="{{ old('city', $partner?->city ?: 'Dhaka') }}" class="input">
                    </div>
                </div>
                <div class="brief-block mt-3">
                    <label class="eyebrow" for="acc_address">Saved Delivery Address *</label>
                    <textarea id="acc_address" name="address" rows="2" required class="input">{{ old('address', $user->address ?: $partner?->address) }}</textarea>
                </div>
                <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:1rem;margin-top:1rem">
                    <button type="submit" class="pill">Save Profile &amp; Address</button>
                    <a href="{{ route('storefront.products.index') }}" class="pill pill-ghost">Browse Beverage Catalogue <x-storefront.liquid-icon name="next"/></a>
                </div>
            </form>
        </div>

        <div>
            <h2 class="sheet-title">02 · Order History &amp; Active Orders ({{ $orders->total() }})</h2>
            @forelse ($orders as $order)
                <div class="receipt-plate mb-4" style="padding:1.15rem">
                    <div style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:.75rem">
                        <div>
                            <p class="eyebrow" style="margin:0">{{ $order->number }} · {{ $order->order_date?->format('d M Y') }}</p>
                            <h3 style="margin:.2rem 0;font-size:1.1rem">
                                Status: {{ ucfirst(str_replace('_', ' ', $order->status)) }}
                                · Payment: {{ ucfirst(str_replace('_', ' ', $order->payment_status)) }}
                            </h3>
                        </div>
                        <div class="mono" style="font-size:1.15rem;font-weight:700;color:#9de1ff">
                            {{ $order->currency_code }} {{ number_format((float) $order->grand_total, 2) }}
                        </div>
                    </div>

                    <ul style="margin:.65rem 0;padding-left:1.2rem;font-size:.9rem">
                        @foreach ($order->lines as $line)
                            <li>
                                {{ $line->item_name ?: $line->item?->name }}
                                — {{ number_format((float) $line->qty_ordered, 0) }} bottles
                                ({{ $order->currency_code }} {{ number_format((float) $line->line_total ?: ((float) $line->qty_ordered * (float) $line->unit_price), 2) }})
                            </li>
                        @endforeach
                    </ul>

                    <div style="display:flex;gap:.5rem;flex-wrap:wrap;margin-top:.75rem;padding-top:.75rem;border-top:1px solid rgba(157,225,255,.14)">
                        <a href="{{ route('storefront.orders.track', $order->tracking_token) }}" class="pill pill-ghost" style="padding:.35rem .8rem;font-size:.8rem">Track Order</a>
                        <form method="POST" action="{{ route('storefront.account.orders.reorder', $order) }}">
                            @csrf
                            <button type="submit" class="pill" style="padding:.35rem .8rem;font-size:.8rem">Reorder</button>
                        </form>
                        @if (in_array($order->status, ['pending', 'draft', 'confirmed'], true))
                            <form method="POST" action="{{ route('storefront.account.orders.cancel', $order) }}">
                                @csrf
                                <input type="hidden" name="reason" value="Cancelled from customer account">
                                <button type="submit" class="pill pill-ghost" style="padding:.35rem .8rem;font-size:.8rem;color:#fca5a5">Cancel Order</button>
                            </form>
                        @endif
                        @if (in_array($order->status, ['dispatched', 'delivered'], true))
                            <form method="POST" action="{{ route('storefront.account.orders.return', $order) }}">
                                @csrf
                                <input type="hidden" name="condition" value="good">
                                <input type="hidden" name="reason" value="Customer return request">
                                <button type="submit" class="pill pill-ghost" style="padding:.35rem .8rem;font-size:.8rem">Request Return</button>
                            </form>
                        @endif
                    </div>
                </div>
            @empty
                <div class="receipt-plate">
                    <p>You have not placed any beverage orders yet. <a href="{{ route('storefront.products.index') }}" class="text-link">Explore our product catalogue →</a></p>
                </div>
            @endforelse
            <div class="mt-4">{{ $orders->links() }}</div>
        </div>
    </x-storefront.correspondence>
@endsection
