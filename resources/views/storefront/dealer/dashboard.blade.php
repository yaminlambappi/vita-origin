@extends('storefront.layouts.app')
@section('tone', 'ink')
@section('room', 'inquiry')

@section('content')
    <x-storefront.correspondence title="Wholesale Dealer &amp; Distributor Portal" eyebrow="Authorized Partner: {{ $partner->code }} · {{ $partner->name }}" lead="Browse wholesale price lists, place multi-product carton and case orders, review credit terms, and track shipments.">
        @if (session('status'))
            <div class="receipt-plate mb-4" role="status"><p>{{ session('status') }}</p></div>
        @endif
        @if ($errors->any())
            <div class="notice-error mb-4" role="alert">{{ $errors->first() }}</div>
        @endif

        <div class="receipt-plate mb-6" data-dealer-summary>
            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:1rem">
                <div>
                    <p class="eyebrow" style="margin:0">Account Classification</p>
                    <strong style="font-size:1.05rem">{{ strtoupper($partner->partner_type) }} ({{ strtoupper($partner->price_tier ?: 'wholesale') }})</strong>
                    <div style="font-size:.8rem;opacity:.75">Territory: {{ $partner->territory ?: 'Bangladesh' }}</div>
                </div>
                <div>
                    <p class="eyebrow" style="margin:0">Total Purchases</p>
                    <strong class="mono" style="font-size:1.15rem;color:#9de1ff">BDT {{ number_format($metrics['total_purchases'], 2) }}</strong>
                    <div style="font-size:.8rem;opacity:.75">Pending Orders: {{ $metrics['pending_orders'] }} · Active Deliveries: {{ $metrics['active_deliveries'] }}</div>
                </div>
                <div>
                    <p class="eyebrow" style="margin:0">Outstanding Balance</p>
                    <strong class="mono" style="font-size:1.15rem;color:#fcd34d">BDT {{ number_format($metrics['outstanding_balance'], 2) }}</strong>
                    <div style="font-size:.8rem;opacity:.75">Terms: {{ $partner->payment_terms ?: 'Net 15' }} · MOQ: {{ $metrics['min_order_qty'] }} bottles</div>
                </div>
                <div>
                    <p class="eyebrow" style="margin:0">Available Credit</p>
                    <strong class="mono" style="font-size:1.15rem;color:#6ee7b7">BDT {{ number_format($metrics['available_credit'], 2) }}</strong>
                    <div style="font-size:.8rem;opacity:.75">Approved Limit: BDT {{ number_format($metrics['credit_limit'], 2) }}</div>
                </div>
            </div>
        </div>

        <div class="mb-6" id="wholesale-catalog">
            <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:.75rem;margin-bottom:1rem">
                <h2 class="sheet-title" style="margin:0">01 · Wholesale Product Catalog &amp; Bulk Order Builder</h2>
                <form method="GET" action="{{ route('storefront.dealer.dashboard') }}" style="display:flex;gap:.5rem;flex-wrap:wrap">
                    <input type="search" name="q" value="{{ request('q') }}" placeholder="Search SKU or product…" class="input" style="max-width:210px;padding:.4rem .75rem;font-size:.84rem">
                    <select name="family" class="input" style="max-width:170px;padding:.4rem .75rem;font-size:.84rem">
                        <option value="">All Families</option>
                        <option value="water" @selected(request('family') === 'water')>Drinking Water</option>
                        <option value="electrolyte" @selected(request('family') === 'electrolyte')>Electrolyte Drinks</option>
                        <option value="juice" @selected(request('family') === 'juice')>Fruit Juices</option>
                    </select>
                    <button type="submit" class="pill pill-ghost" style="padding:.4rem .8rem;font-size:.82rem">Filter</button>
                </form>
            </div>

            <form method="POST" action="{{ route('storefront.dealer.orders.store') }}" class="brief-form" data-dealer-bulk-form>
                @csrf
                <input type="hidden" name="idempotency_key" value="{{ (string) \Illuminate\Support\Str::uuid() }}">

                <div style="display:grid;gap:.75rem;margin-bottom:1.25rem">
                    @foreach ($catalogItems as $idx => $item)
                        @php($st = $item->stock_info)
                        <div style="padding:.9rem 1rem;border-radius:14px;background:rgba(255,255,255,.04);border:1px solid rgba(157,225,255,.15);display:grid;grid-template-columns:1.5fr 1fr 140px 110px;gap:.85rem;align-items:center">
                            <div>
                                <input type="hidden" name="lines[{{ $idx }}][item_id]" value="{{ $item->id }}">
                                <strong>{{ $item->name }}</strong>
                                <div style="font-size:.78rem;opacity:.76">SKU: <code>{{ $item->sku }}</code> · {{ (int) ($item->volume_ml ?: 500) }} ml · {{ $st['badge_label'] }}</div>
                            </div>
                            <div style="font-size:.82rem">
                                <div>Unit: <strong class="mono" style="color:#9de1ff">BDT {{ number_format((float) $item->b2b_unit_price, 2) }}</strong> <small style="opacity:.65">(Retail: {{ number_format((float) $item->retail_price, 2) }})</small></div>
                                <div style="opacity:.8">Carton ({{ (int) ($item->units_per_carton ?: 12) }}×): BDT {{ number_format((float) $item->b2b_carton_price, 2) }} · Case ({{ (int) ($item->units_per_case ?: 24) }}×): BDT {{ number_format((float) $item->b2b_case_price, 2) }}</div>
                            </div>
                            <div>
                                <label class="sr-only" for="b2b_pack_{{ $item->id }}">Pack Format</label>
                                <select id="b2b_pack_{{ $item->id }}" name="lines[{{ $idx }}][pack_unit]" class="input" style="padding:.4rem .6rem;font-size:.82rem">
                                    <option value="case">Case ({{ (int) ($item->units_per_case ?: 24) }}×)</option>
                                    <option value="carton">Carton ({{ (int) ($item->units_per_carton ?: 12) }}×)</option>
                                    <option value="bottle">Single Bottle (1×)</option>
                                </select>
                            </div>
                            <div>
                                <label class="sr-only" for="b2b_qty_{{ $item->id }}">Quantity</label>
                                <input id="b2b_qty_{{ $item->id }}" type="number" name="lines[{{ $idx }}][quantity]" value="0" min="0" max="5000" class="input" style="padding:.4rem .6rem;font-size:.85rem;text-align:center" @disabled(! $st['is_purchasable'])>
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
                <div class="receipt-plate mb-3" style="padding:1rem">
                    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:.75rem">
                        <div>
                            <strong>{{ $order->number }}</strong> · {{ $order->order_date?->format('d M Y') }}
                            · Status: <strong>{{ ucfirst(str_replace('_', ' ', $order->status)) }}</strong>
                            · Payment: <strong>{{ ucfirst(str_replace('_', ' ', $order->payment_status)) }}</strong> ({{ strtoupper($order->payment_method) }})
                        </div>
                        <div class="mono" style="font-weight:700;color:#9de1ff">BDT {{ number_format((float) $order->grand_total, 2) }}</div>
                    </div>
                    <div style="font-size:.84rem;margin-top:.4rem;opacity:.85">
                        @foreach ($order->lines as $l)
                            <span>{{ $l->item_name ?: $l->item?->name }}: {{ number_format((float) $l->qty_ordered, 0) }} bottles @ BDT {{ number_format((float) $l->unit_price, 2) }}</span>@if(! $loop->last) · @endif
                        @endforeach
                    </div>
                    <div style="display:flex;gap:.5rem;flex-wrap:wrap;margin-top:.65rem">
                        <a href="{{ route('storefront.orders.track', $order->tracking_token) }}" class="pill pill-ghost" style="padding:.3rem .75rem;font-size:.78rem">Track Delivery</a>
                        <form method="POST" action="{{ route('storefront.dealer.orders.reorder', $order) }}">
                            @csrf
                            <button type="submit" class="pill" style="padding:.3rem .75rem;font-size:.78rem">Reorder</button>
                        </form>
                        @if (in_array($order->status, ['pending', 'draft', 'confirmed'], true))
                            <form method="POST" action="{{ route('storefront.dealer.orders.cancel', $order) }}">
                                @csrf
                                <button type="submit" class="pill pill-ghost" style="padding:.3rem .75rem;font-size:.78rem;color:#fca5a5">Cancel</button>
                            </form>
                        @endif
                    </div>
                </div>
            @empty
                <div class="receipt-plate"><p>No wholesale orders placed yet.</p></div>
            @endforelse
            <div class="mt-3">{{ $orders->links() }}</div>
        </div>
    </x-storefront.correspondence>
@endsection
