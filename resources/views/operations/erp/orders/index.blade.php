@extends('layouts.base')
@section('title', $heading ?? 'Orders')
@php $breadcrumb = [['title' => '03 — Order Management'], ['title' => $heading ?? 'All Orders']]; @endphp
@section('actions')
    <a href="{{ route('erp.orders.create') }}" class="btn btn-sm btn-primary"><i class="fa-solid fa-plus me-1"></i> Create Manual Order</a>
@endsection
@section('content')
    <x-alert />
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">{{ $heading ?? 'All Orders' }} ({{ $orders->total() }})</h3>
            <form method="GET" class="d-flex flex-wrap gap-2">
                <select name="status" class="form-select form-select-sm" style="width:auto" onchange="this.form.submit()">
                    <option value="">All Statuses</option>
                    @foreach (['pending', 'confirmed', 'partially_dispatched', 'dispatched', 'delivered', 'completed', 'cancelled', 'returned'] as $st)
                        <option value="{{ $st }}" @selected(request('status') === $st)>{{ ucfirst(str_replace('_', ' ', $st)) }}</option>
                    @endforeach
                </select>
                <select name="payment_status" class="form-select form-select-sm" style="width:auto" onchange="this.form.submit()">
                    <option value="">All Payment States</option>
                    @foreach (['unpaid', 'partially_paid', 'paid', 'refunded'] as $ps)
                        <option value="{{ $ps }}" @selected(request('payment_status') === $ps)>{{ ucfirst(str_replace('_', ' ', $ps)) }}</option>
                    @endforeach
                </select>
                <input type="search" name="q" value="{{ request('q') }}" class="form-control form-control-sm" style="width:180px" placeholder="Order # or customer…">
                <button class="btn btn-sm btn-light-primary">Filter</button>
            </form>
        </div>
        <div class="card-body py-2 table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead>
                    <tr>
                        <th>Order #</th>
                        <th>Date</th>
                        <th>Customer / Partner</th>
                        <th>Channel</th>
                        <th>Order Status</th>
                        <th>Payment</th>
                        <th>Total</th>
                        <th>Paid</th>
                        <th class="text-end">Manage</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($orders as $order)
                        <tr>
                            <td><a href="{{ route('erp.orders.show', $order) }}" class="fw-bold">{{ $order->number }}</a></td>
                            <td>{{ $order->order_date?->format('d M Y') }}</td>
                            <td>{{ $order->customer?->name ?: $order->customer_name }}</td>
                            <td><span class="badge badge-light-info">{{ $order->order_channel }}</span></td>
                            <td><span class="badge badge-light-primary">{{ $order->status }}</span></td>
                            <td><span class="badge badge-light-{{ $order->payment_status === 'paid' ? 'success' : 'warning' }}">{{ $order->payment_status }}</span></td>
                            <td>{{ $order->currency_code }} {{ number_format((float) $order->grand_total, 2) }}</td>
                            <td>{{ $order->currency_code }} {{ number_format((float) $order->paid_total, 2) }}</td>
                            <td class="text-end"><a href="{{ route('erp.orders.show', $order) }}" class="btn btn-xs btn-light-primary">Manage</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="text-muted text-center py-4">No orders match the current filters.</td></tr>
                    @endforelse
                </tbody>
            </table>
            <div class="mt-3">{{ $orders->links() }}</div>
        </div>
    </div>
@endsection
