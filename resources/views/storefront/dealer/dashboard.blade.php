@extends('storefront.layouts.app')
@section('tone', 'ink')
@section('room', 'dealer')

@section('content')
    <section class="commerce-shell editorial-section" aria-labelledby="dealer-portal-title">
        <span class="editorial-bg-word" aria-hidden="true">WHOLESALE</span>
        <div class="container-page commerce-container">
            <header class="commerce-page-header">
                <div>
                    <p class="eyebrow"><x-storefront.liquid-icon name="truck"/> Authorized Partner: {{ $partner->code }} · {{ $partner->name }}</p>
                    <h1 id="dealer-portal-title">Wholesale Dealer &amp; Distributor Portal</h1>
                    <p class="commerce-subtitle">Browse wholesale price lists, place multi-product carton and case orders, review credit terms, and track shipments.</p>
                </div>
                <div class="commerce-header-actions">
                    <a href="{{ route('storefront.products.index') }}" class="pill pill-sm pill-ghost">Retail Catalogue</a>
                </div>
            </header>

            @if (session('status'))
                <div class="receipt-plate mb-4" role="status"><p style="margin:0">{{ session('status') }}</p></div>
            @endif
            @if ($errors->any())
                <div class="notice-error mb-4" role="alert">{{ $errors->first() }}</div>
            @endif

        <div class="commerce-kpi-grid mb-6" data-dealer-summary>
            <div class="commerce-kpi-card">
                <p class="eyebrow">Account Classification</p>
                <strong>{{ strtoupper($partner->partner_type) }} ({{ strtoupper($partner->price_tier ?: 'wholesale') }})</strong>
                <span>Territory: {{ $partner->territory ?: 'Bangladesh' }}</span>
            </div>
            <div class="commerce-kpi-card">
                <p class="eyebrow">Total Purchases</p>
                <strong class="mono">BDT {{ number_format($metrics['total_purchases'], 2) }}</strong>
                <span>Pending: {{ $metrics['pending_orders'] }} · Active Deliveries: {{ $metrics['active_deliveries'] }}</span>
            </div>
            <div class="commerce-kpi-card">
                <p class="eyebrow">Outstanding Balance</p>
                <strong class="mono">BDT {{ number_format($metrics['outstanding_balance'], 2) }}</strong>
                <span>Terms: {{ $partner->payment_terms ?: 'Net 15' }} · MOQ: {{ $metrics['min_order_qty'] }} bottles</span>
            </div>
            <div class="commerce-kpi-card commerce-kpi-card--accent">
                <p class="eyebrow">Available Credit</p>
                <strong class="mono">BDT {{ number_format($metrics['available_credit'], 2) }}</strong>
                <span>Approved Limit: BDT {{ number_format($metrics['credit_limit'], 2) }}</span>
            </div>
        </div>

        <div class="mb-6" id="wholesale-catalog">
            <div class="commerce-section-head">
                <h2 class="sheet-title">01 · Wholesale Product Catalog &amp; Bulk Order Builder</h2>
                <form method="GET" action="{{ route('storefront.dealer.dashboard') }}" class="catalog-search-bar" style="margin-top:0">
                    <input type="search" name="q" value="{{ request('q') }}" placeholder="Search SKU or product…" class="input catalog-search-input">
                    <select name="family" class="input catalog-sort-select">
                        <option value="">All Families</option>
                        <option value="water" @selected(request('family') === 'water')>Drinking Water</option>
                        <option value="electrolyte" @selected(request('family') === 'electrolyte')>Electrolyte Drinks</option>
                        <option value="juice" @selected(request('family') === 'juice')>Fruit Juices</option>
                    </select>
                    <button type="submit" class="pill pill-sm pill-ghost">Filter</button>
                </form>
            </div>

            <form method="POST" action="{{ route('storefront.dealer.orders.store') }}" class="brief-form" data-dealer-bulk-form>
                @csrf
                <input type="hidden" name="idempotency_key" value="{{ (string) \Illuminate\Support\Str::uuid() }}">

                <div class="commerce-list">
                    @foreach ($catalogItems as $idx => $item)
                        @php
                            $st = $item->stock_info;
                            $fam = in_array($item->product_family, ['water', 'electrolyte', 'juice'], true) ? $item->product_family : 'water';
                        @endphp
                        <div class="dealer-catalog-row" data-dealer-row data-unit-price="{{ (float) $item->b2b_unit_price }}" data-carton-units="{{ (int) ($item->units_per_carton ?: 12) }}" data-case-units="{{ (int) ($item->units_per_case ?: 24) }}">
                            <img src="{{ asset('liquid/'.$fam.'.webp') }}" alt="" class="commerce-thumb" width="40" height="58">
                            <div class="commerce-row-info">
                                <input type="hidden" name="lines[{{ $idx }}][item_id]" value="{{ $item->id }}">
                                <strong>{{ $item->name }}</strong>
                                <span class="commerce-row-meta">SKU: <code>{{ $item->sku }}</code> · {{ (int) ($item->volume_ml ?: 500) }} ml · {{ $st['badge_label'] }}</span>
                            </div>
                            <div class="dealer-price-col">
                                <div>Unit: <strong class="mono">BDT {{ number_format((float) $item->b2b_unit_price, 2) }}</strong> <small>(Retail: {{ number_format((float) $item->retail_price, 2) }})</small></div>
                                <div class="commerce-row-meta">Carton ({{ (int) ($item->units_per_carton ?: 12) }}×): BDT {{ number_format((float) $item->b2b_carton_price, 2) }} · Case ({{ (int) ($item->units_per_case ?: 24) }}×): BDT {{ number_format((float) $item->b2b_case_price, 2) }}</div>
                            </div>
                            <div>
                                <label class="sr-only" for="b2b_pack_{{ $item->id }}">Pack Format</label>
                                <select id="b2b_pack_{{ $item->id }}" name="lines[{{ $idx }}][pack_unit]" class="input product-select">
                                    <option value="case">Case ({{ (int) ($item->units_per_case ?: 24) }}×)</option>
                                    <option value="carton">Carton ({{ (int) ($item->units_per_carton ?: 12) }}×)</option>
                                    <option value="bottle">Single Bottle (1×)</option>
                                </select>
                            </div>
                            <div>
                                <label class="sr-only" for="b2b_qty_{{ $item->id }}">Quantity</label>
                                <input id="b2b_qty_{{ $item->id }}" type="number" name="lines[{{ $idx }}][quantity]" value="0" min="0" max="5000" class="input commerce-qty-field" @disabled(! $st['is_purchasable'])>
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="brief-grid">
                    <div>
                        <label class="eyebrow" for="b2b_payment_method">Payment / Credit Arrangement *</label>
                        <select id="b2b_payment_method" name="payment_method" class="input" required>
                            @if((float) $partner->credit_limit > 0)
                                <option value="credit_terms">Approved Credit Terms ({{ $partner->payment_terms ?: 'Net 15' }} · Avail: BDT {{ number_format($metrics['available_credit'], 2) }})</option>
                            @endif
                            <option value="bank_transfer">Bank Transfer</option>
                            <option value="advance">Advance Payment</option>
                            <option value="cod">Cash on Delivery (COD)</option>
                        </select>
                    </div>
                    <div>
                        <label class="eyebrow" for="po_reference">Dealer PO Reference (Optional)</label>
                        <input id="po_reference" name="po_reference" value="{{ old('po_reference') }}" placeholder="PO-2026-001" class="input">
                    </div>
                    <div>
                        <label class="eyebrow" for="requested_delivery_date">Requested Delivery Date</label>
                        <input id="requested_delivery_date" type="date" name="requested_delivery_date" value="{{ old('requested_delivery_date', now()->addDays(2)->toDateString()) }}" class="input">
                    </div>
                </div>

                <div class="brief-grid mt-3">
                    <div>
                        <label class="eyebrow" for="b2b_zone">Delivery Zone</label>
                        <select id="b2b_zone" name="delivery_zone_id" class="input">
                            @foreach ($zones as $z)
                                <option value="{{ $z->id }}">{{ $z->name }} (BDT {{ number_format((float) $z->delivery_charge, 2) }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="eyebrow" for="b2b_address">Warehouse / Outlet Delivery Address *</label>
                        <input id="b2b_address" name="delivery_address" value="{{ old('delivery_address', $partner->address ?: $partner->territory) }}" required class="input">
                    </div>
                    <div>
                        <label class="eyebrow" for="b2b_notes">Dispatch Instructions</label>
                        <input id="b2b_notes" name="notes" value="{{ old('notes') }}" class="input">
                    </div>
                </div>

                <button type="submit" class="transmit mt-4"><span>Submit Wholesale Order (MOQ: {{ $metrics['min_order_qty'] }} bottles)</span><x-storefront.liquid-icon name="out"/></button>
            </form>
        </div>

        <div class="mb-6">
            <h2 class="sheet-title">02 · Wholesale Orders, Deliveries &amp; Reordering ({{ $orders->total() }})</h2>
            @forelse ($orders as $order)
                <div class="commerce-card mb-3">
                    <div class="commerce-card-head">
                        <div>
                            <strong>{{ $order->number }}</strong> · {{ $order->order_date?->format('d M Y') }}
                            · Status: <strong>{{ ucfirst(str_replace('_', ' ', $order->status)) }}</strong>
                            · Payment: <strong>{{ ucfirst(str_replace('_', ' ', $order->payment_status)) }}</strong> ({{ strtoupper($order->payment_method) }})
                        </div>
                        <div class="commerce-highlight-total mono">BDT {{ number_format((float) $order->grand_total, 2) }}</div>
                    </div>
                    <div class="commerce-meta-p">
                        @foreach ($order->lines as $l)
                            <span>{{ $l->item_name ?: $l->item?->name }}: {{ number_format((float) $l->qty_ordered, 0) }} bottles @ BDT {{ number_format((float) $l->unit_price, 2) }}</span>@if(! $loop->last) · @endif
                        @endforeach
                    </div>
                    <div class="commerce-card-foot">
                        <a href="{{ route('storefront.orders.track', $order->tracking_token) }}" class="pill pill-sm pill-ghost">Track Delivery</a>
                        <form method="POST" action="{{ route('storefront.dealer.orders.reorder', $order) }}">
                            @csrf
                            <button type="submit" class="pill pill-sm">Reorder</button>
                        </form>
                        @if (in_array($order->status, ['pending', 'draft', 'confirmed'], true))
                            <form method="POST" action="{{ route('storefront.dealer.orders.cancel', $order) }}">
                                @csrf
                                <button type="submit" class="pill pill-sm pill-ghost" style="color:#b91c1c">Cancel</button>
                            </form>
                        @endif
                    </div>
                </div>
            @empty
                <div class="receipt-plate"><p style="margin:0">No wholesale orders placed yet.</p></div>
            @endforelse
            <div class="mt-3">{{ $orders->links() }}</div>
        </div>
        </div>
    </section>
@endsection
