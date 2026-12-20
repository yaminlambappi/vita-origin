@extends('layouts.base')

@section('title', 'Dashboard')

@php
    $breadcrumb = [['title' => 'Dashboard']];
@endphp

@section('content')
    <div class="row g-5 mb-5">
        @foreach ([
            ['label' => 'Active items', 'value' => $stats['items'], 'url' => route('items.index')],
            ['label' => 'Open purchase orders', 'value' => $stats['open_purchase_orders'], 'url' => route('purchase-orders.index')],
            ['label' => 'Lots in quarantine', 'value' => $stats['quarantine_lots'], 'url' => route('lots.index')],
            ['label' => 'New enquiries', 'value' => $stats['new_enquiries'], 'url' => route('enquiries.index', ['status' => 'new'])],
        ] as $card)
            <div class="col-sm-6 col-xl-3">
                <a href="{{ $card['url'] }}" class="card studio-metric h-100 text-decoration-none">
                    <div class="card-body py-5">
                        <div class="text-muted fw-semibold fs-7 mb-2">{{ $card['label'] }}</div>
                        <div class="metric-value">{{ number_format($card['value']) }}</div>
                    </div>
                </a>
            </div>
        @endforeach
    </div>

    <div class="row g-5 mb-5">
        <div class="col-md-4">
            <div class="card h-100">
                <div class="card-body">
                    <div class="text-muted fw-semibold fs-7 mb-2">Approved suppliers</div>
                    <div class="fs-2hx fw-bold">{{ number_format($stats['suppliers']) }}</div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card h-100">
                <div class="card-body">
                    <div class="text-muted fw-semibold fs-7 mb-2">Stock on hand (sum of balances)</div>
                    <div class="fs-2hx fw-bold">{{ number_format($stats['stock_on_hand'], 3) }}</div>
                    <div class="text-muted fs-8 mt-2">Mixed UOMs — use item filters for decisions.</div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card h-100">
                <div class="card-body">
                    <div class="text-muted fw-semibold fs-7 mb-2">Staff users</div>
                    <div class="fs-2hx fw-bold">{{ number_format($stats['active_users']) }}</div>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><h3 class="card-title">Recent purchase orders</h3></div>
        <div class="card-body pt-2 table-responsive">
            <table class="table align-middle mb-0">
                <thead><tr class="text-muted fw-semibold"><th>Number</th><th>Supplier</th><th>Status</th><th>Order date</th></tr></thead>
                <tbody>
                    @forelse ($recentOrders as $order)
                        <tr>
                            <td><a href="{{ route('purchase-orders.show', $order) }}" class="fw-bold text-gray-900">{{ $order->number }}</a></td>
                            <td>{{ $order->supplier?->name ?: '—' }}</td>
                            <td>{!! $order->statusBadge() !!}</td>
                            <td>{{ $order->order_date?->format('d M Y') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-muted">No purchase orders yet. Create one from Procurement.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
