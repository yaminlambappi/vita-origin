@extends('layouts.base')
@section('title', 'Order ' . $order->number)
@php $breadcrumb = [['title' => '03 — Order Management', 'url' => route('erp.orders.index')], ['title' => $order->number]]; @endphp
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
        </div>
        <div class="col-xl-4">
            <div class="card">
                <div class="card-header"><h3 class="card-title">Record Customer Payment</h3></div>
                <div class="card-body">
                    <form method="POST" action="{{ route('erp.orders.payment', $order) }}">
                        @csrf
                        <div class="mb-2"><label class="form-label fs-8">Amount ({{ $order->currency_code }})</label><input type="number" step="0.01" name="amount" class="form-control form-control-sm" value="{{ max(0, (float) $order->grand_total - (float) $order->paid_total) }}" required></div>
                        <div class="mb-2"><label class="form-label fs-8">Method</label><select name="payment_method" class="form-select form-select-sm"><option value="cash">Cash</option><option value="bank_transfer">Bank Transfer</option><option value="cod">COD</option></select></div>
                        <button type="submit" class="btn btn-sm btn-success w-100">Record Payment</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
