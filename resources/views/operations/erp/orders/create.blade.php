@extends('layouts.base')
@section('title', 'Create Manual Sales Order')
@php $breadcrumb = [['title' => 'Order Management'], ['title' => 'Create Order']]; @endphp
@section('content')
    <x-alert />
    <div class="card">
        <div class="card-header"><h3 class="card-title">New Customer / Dealer / Distributor Order</h3></div>
        <div class="card-body">
            <form method="POST" action="{{ route('erp.orders.store') }}">
                @csrf
                <div class="row g-3 mb-4">
                    <div class="col-md-4">
                        <label class="form-label required">Customer / Dealer / Distributor</label>
                        <select name="customer_id" class="form-select" required>
                            @foreach ($partners as $p)
                                <option value="{{ $p->id }}">{{ $p->name }} ({{ strtoupper($p->partner_type) }} · {{ $p->code }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label required">Fulfillment Warehouse</label>
                        <select name="warehouse_id" class="form-select" required>
                            @foreach ($warehouses as $wh)
                                <option value="{{ $wh->id }}" @selected($wh->code === 'FG')>{{ $wh->name }} ({{ $wh->code }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label required">Payment Method</label>
                        <select name="payment_method" class="form-select" required>
                            <option value="cod">Cash on Delivery</option>
                            <option value="bank_transfer">Bank Transfer</option>
                            <option value="cash">Cash</option>
                            <option value="credit_terms">Approved Credit</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Delivery Zone</label>
                        <select name="delivery_zone_id" class="form-select">
                            <option value="">None / Pickup</option>
                            @foreach ($zones as $z)
                                <option value="{{ $z->id }}">{{ $z->name }} (BDT {{ number_format((float) $z->delivery_charge, 2) }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-9">
                        <label class="form-label">Delivery Address</label>
                        <input type="text" name="delivery_address" class="form-control" placeholder="Defaults to partner address">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Approved Discount (BDT)</label>
                        <input type="number" step="0.01" min="0" name="discount_total" class="form-control" value="0">
                    </div>
                </div>

                <h4 class="fs-6 mb-2">Order Line Items</h4>
                <div id="manual-order-lines">
                    <div class="row g-2 mb-2">
                        <div class="col-md-6">
                            <select name="lines[0][item_id]" class="form-select" required>
                                @foreach ($items as $item)
                                    <option value="{{ $item->id }}">{{ $item->name }} ({{ $item->sku }}) — Retail: {{ $item->retail_price }} / Wholesale: {{ $item->wholesale_price }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3"><input type="number" step="1" min="1" name="lines[0][qty_ordered]" class="form-control" value="24" required placeholder="Qty"></div>
                        <div class="col-md-3"><input type="number" step="0.01" min="0" name="lines[0][unit_price]" class="form-control" placeholder="Auto tier price"></div>
                    </div>
                </div>
                <div class="d-flex gap-2 mt-3">
                    <button type="button" class="btn btn-light-primary" onclick="const list=document.getElementById('manual-order-lines'); const idx=list.children.length; const row=list.children[0].cloneNode(true); row.querySelectorAll('select,input').forEach(el => { el.name = el.name.replace(/\[\d+\]/, '['+idx+']'); }); list.appendChild(row);">+ Add Another Product Line</button>
                    <button type="submit" class="btn btn-primary">Create Sales Order</button>
                </div>
            </form>
        </div>
    </div>
@endsection
