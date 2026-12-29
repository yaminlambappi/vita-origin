@extends('layouts.base')
@section('title', 'Order ' . $order->number)
@php $breadcrumb = [['title' => 'Order Management', 'url' => route('erp.orders.index')], ['title' => $order->number]]; @endphp
@section('content')
    <x-alert />
    <div class="row g-4">
        <div class="col-xl-8">
            <div class="card mb-4">
                <div class="card-header">
                    <div>
                        <h3 class="card-title">Order {{ $order->number }} · <span class="badge badge-light-primary">{{ $order->status }}</span> · <span class="badge badge-light-warning">{{ $order->payment_status }}</span></h3>
                        <div class="text-muted fs-7">{{ $order->customer?->name ?: $order->customer_name }} ({{ $order->order_channel }}) · Total: {{ $order->currency_code }} {{ number_format((float) $order->grand_total, 2) }} · Paid: {{ number_format((float) $order->paid_total, 2) }}</div>
                    </div>
                    <div class="d-flex gap-2">
                        @if (in_array($order->status, ['draft', 'pending'], true))
                            <form method="POST" action="{{ route('erp.orders.confirm', $order) }}">@csrf<input type="hidden" name="warehouse_id" value="{{ $order->warehouse_id ?: $warehouses->first()?->id }}"><button type="submit" class="btn btn-sm btn-success">Confirm &amp; Reserve</button></form>
                        @endif
                        @if (! in_array($order->status, ['dispatched', 'delivered', 'completed', 'cancelled'], true))
                            <form method="POST" action="{{ route('erp.orders.cancel', $order) }}">@csrf<button type="submit" class="btn btn-sm btn-light-danger">Cancel &amp; Release</button></form>
                        @endif
                        @if (in_array($order->status, ['dispatched', 'partially_dispatched'], true))
                            <form method="POST" action="{{ route('erp.orders.invoice', $order) }}">@csrf<button type="submit" class="btn btn-sm btn-primary">Generate Invoice</button></form>
                        @endif
                    </div>
                </div>
                <div class="card-body py-2 table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead><tr><th>Product</th><th>Ordered</th><th>Reserved</th><th>Dispatched</th><th>Returned</th><th>Price</th><th>Total</th></tr></thead>
                        <tbody>
                            @foreach ($order->lines as $line)
                                <tr>
                                    <td><strong>{{ $line->item_name ?: $line->item?->name }}</strong></td>
                                    <td>{{ number_format((float) $line->qty_ordered, 2) }}</td>
                                    <td>{{ number_format((float) $line->qty_reserved, 2) }}</td>
                                    <td>{{ number_format((float) $line->qty_dispatched, 2) }}</td>
                                    <td>{{ number_format((float) $line->qty_returned, 2) }}</td>
                                    <td>{{ number_format((float) $line->unit_price, 2) }}</td>
                                    <td>{{ number_format((float) $line->line_total ?: ((float) $line->qty_ordered * (float) $line->unit_price), 2) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            @if (in_array($order->status, ['confirmed', 'partially_dispatched'], true))
                <div class="card mb-4">
                    <div class="card-header"><h3 class="card-title">Allocate Released Batch &amp; Dispatch Shipment</h3></div>
                    <div class="card-body">
                        <form method="POST" action="{{ route('erp.orders.dispatch', $order) }}">
                            @csrf
                            <div class="row g-3 mb-3">
                                <div class="col-md-6">
                                    <label class="form-label required fs-8">Dispatch Warehouse</label>
                                    <select name="warehouse_id" class="form-select form-select-sm" required>
                                        @foreach ($warehouses as $wh)
                                            <option value="{{ $wh->id }}" @selected(($order->warehouse_id ?: $warehouses->first()?->id) == $wh->id)>{{ $wh->name }} ({{ $wh->code }})</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            @foreach ($order->lines as $idx => $line)
                                @php
                                    $openQty = max(0, (float) $line->qty_ordered - (float) $line->qty_dispatched);
                                    $itemLots = $lotsByItem->get($line->item_id, collect());
                                @endphp
                                @if ($openQty > 0)
                                    <div class="row g-2 align-items-end mb-2 border rounded p-2">
                                        <input type="hidden" name="lines[{{ $idx }}][sales_order_line_id]" value="{{ $line->id }}">
                                        <div class="col-md-4"><label class="form-label fs-8">Product</label><div class="fw-bold fs-7">{{ $line->item_name ?: $line->item?->name }}</div></div>
                                        <div class="col-md-5">
                                            <label class="form-label required fs-8">Released Batch / Lot (FEFO)</label>
                                            <select name="lines[{{ $idx }}][lot_id]" class="form-select form-select-sm" required>
                                                @foreach ($itemLots as $lot)
                                                    <option value="{{ $lot->id }}">{{ $lot->lot_number }} (Exp: {{ $lot->expires_on?->format('Y-m-d') ?: 'N/A' }})</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-md-3">
                                            <label class="form-label required fs-8">Dispatch Qty</label>
                                            <input type="number" step="1" min="1" max="{{ (int) $openQty }}" name="lines[{{ $idx }}][quantity]" value="{{ (int) $openQty }}" class="form-control form-control-sm" required>
                                        </div>
                                    </div>
                                @endif
                            @endforeach
                            <button type="submit" class="btn btn-sm btn-primary mt-2">Confirm Dispatch &amp; Deduct Stock</button>
                        </form>
                    </div>
                </div>
            @endif

            @if ($order->shipments->isNotEmpty() || $order->invoices->isNotEmpty() || $order->returns->isNotEmpty())
                <div class="card mb-4">
                    <div class="card-header"><h3 class="card-title">Fulfillment, Invoices &amp; Returns History</h3></div>
                    <div class="card-body py-2">
                        @if ($order->shipments->isNotEmpty())
                            <div class="fw-bold fs-7 mb-1">Shipments</div>
                            <ul class="mb-3 fs-7">
                                @foreach ($order->shipments as $shp)
                                    <li><strong>{{ $shp->number }}</strong> — Status: <span class="badge badge-light-info">{{ $shp->delivery_status }}</span> ({{ $shp->dispatched_at?->format('Y-m-d H:i') }})</li>
                                @endforeach
                            </ul>
                        @endif
                        @if ($order->invoices->isNotEmpty())
                            <div class="fw-bold fs-7 mb-1">Invoices</div>
                            <ul class="mb-3 fs-7">
                                @foreach ($order->invoices as $inv)
                                    <li><strong>{{ $inv->number }}</strong> — Total: BDT {{ number_format((float) $inv->grand_total, 2) }} · Paid: BDT {{ number_format((float) $inv->paid_amount, 2) }} · Balance Due: BDT {{ number_format((float) $inv->balance_due, 2) }} ({{ $inv->payment_status }})</li>
                                @endforeach
                            </ul>
                        @endif
                        @if ($order->returns->isNotEmpty())
                            <div class="fw-bold fs-7 mb-1">Returns &amp; Credits</div>
                            <ul class="mb-0 fs-7">
                                @foreach ($order->returns as $ret)
                                    <li><strong>{{ $ret->number }}</strong> — Credit/Refund: BDT {{ number_format((float) $ret->total_amount, 2) }} ({{ $ret->resolution_type }} · {{ $ret->reason }})</li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                </div>
            @endif
        </div>
        <div class="col-xl-4">
            <div class="card mb-4">
                <div class="card-header"><h3 class="card-title">Record Customer Payment</h3></div>
                <div class="card-body">
                    <form method="POST" action="{{ route('erp.orders.payment', $order) }}">
                        @csrf
                        <div class="mb-2"><label class="form-label fs-8">Amount ({{ $order->currency_code }})</label><input type="number" step="0.01" name="amount" class="form-control form-control-sm" value="{{ max(0, (float) $order->grand_total - (float) $order->paid_total) }}" required></div>
                        <div class="mb-2"><label class="form-label fs-8">Method</label><select name="payment_method" class="form-select form-select-sm"><option value="cash">Cash</option><option value="bank_transfer">Bank Transfer</option><option value="cod">COD</option><option value="bkash">bKash</option></select></div>
                        <button type="submit" class="btn btn-sm btn-success w-100">Record Payment</button>
                    </form>
                </div>
            </div>

            @if (in_array($order->status, ['dispatched', 'partially_dispatched', 'delivered', 'partially_returned'], true))
                <div class="card">
                    <div class="card-header"><h3 class="card-title">Process Customer Return</h3></div>
                    <div class="card-body">
                        @php $firstLine = $order->lines->first(); @endphp
                        @if ($firstLine)
                            <form method="POST" action="{{ route('erp.orders.return', $order) }}">
                                @csrf
                                <input type="hidden" name="warehouse_id" value="{{ $order->warehouse_id ?: $warehouses->first()?->id }}">
                                <input type="hidden" name="lines[0][sales_order_line_id]" value="{{ $firstLine->id }}">
                                <div class="mb-2">
                                    <label class="form-label fs-8 required">Product</label>
                                    <select name="lines[0][item_id]" class="form-select form-select-sm" required>
                                        @foreach ($order->lines as $line)
                                            <option value="{{ $line->item_id }}">{{ $line->item_name ?: $line->item?->name }} (Disp: {{ (float) $line->qty_dispatched }})</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="row g-2 mb-2">
                                    <div class="col-6">
                                        <label class="form-label fs-8 required">Return Qty</label>
                                        <input type="number" step="1" min="1" name="lines[0][qty_returned]" value="1" class="form-control form-control-sm" required>
                                    </div>
                                    <div class="col-6">
                                        <label class="form-label fs-8 required">Condition</label>
                                        <select name="lines[0][condition]" class="form-select form-select-sm">
                                            <option value="good">Good (Restock)</option>
                                            <option value="damaged">Damaged (Write-off)</option>
                                            <option value="expired">Expired</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="mb-2">
                                    <label class="form-label fs-8 required">Resolution</label>
                                    <select name="resolution_type" class="form-select form-select-sm">
                                        <option value="credit_note">Credit Note (Reduce AR)</option>
                                        <option value="refund">Cash Refund</option>
                                    </select>
                                </div>
                                <div class="mb-2">
                                    <label class="form-label fs-8 required">Return Reason</label>
                                    <input type="text" name="reason" value="Customer return" class="form-control form-control-sm" required>
                                </div>
                                <button type="submit" class="btn btn-sm btn-warning w-100">Process Return</button>
                            </form>
                        @endif
                    </div>
                </div>
            @endif
        </div>
    </div>
@endsection
