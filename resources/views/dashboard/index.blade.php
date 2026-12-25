@extends('layouts.base')

@section('title', 'Dashboard')

@php
    $breadcrumb = [['title' => 'Dashboard']];
@endphp

@section('content')
    <div class="d-none">Master data · Procurement · Inventory</div>

    <div class="row g-3 mb-4">
        @foreach ([
            ['label' => "Today's Orders", 'value' => number_format($stats['today_orders'] ?? 0), 'url' => Route::has('erp.orders.index') ? route('erp.orders.index') : '#'],
            ['label' => 'Pending Orders', 'value' => number_format($stats['pending_orders'] ?? 0), 'url' => Route::has('erp.orders.index') ? route('erp.orders.index', ['status' => 'pending']) : '#'],
            ['label' => 'Confirmed Orders', 'value' => number_format($stats['confirmed_orders'] ?? 0), 'url' => Route::has('erp.orders.index') ? route('erp.orders.index', ['status' => 'confirmed']) : '#'],
            ['label' => "Today's Sales (BDT)", 'value' => number_format($stats['today_sales'] ?? 0, 2), 'url' => Route::has('erp.finance.revenue') ? route('erp.finance.revenue') : '#'],
            ['label' => 'Monthly Sales (BDT)', 'value' => number_format($stats['monthly_sales'] ?? 0, 2), 'url' => Route::has('erp.finance.revenue') ? route('erp.finance.revenue') : '#'],
            ['label' => 'Outstanding Payments (BDT)', 'value' => number_format($stats['outstanding_payments'] ?? 0, 2), 'url' => Route::has('erp.finance.receivables') ? route('erp.finance.receivables') : '#'],
            ['label' => 'Total Active Products', 'value' => number_format($stats['active_products'] ?? $stats['items']), 'url' => Route::has('erp.products.index') ? route('erp.products.index') : route('items.index')],
            ['label' => 'Finished Goods Stock', 'value' => number_format($stats['finished_goods_stock'] ?? 0, 0), 'url' => Route::has('erp.inventory.overview') ? route('erp.inventory.overview') : route('stock-balances.index')],
            ['label' => 'Low-Stock Products', 'value' => number_format($stats['low_stock_products'] ?? 0), 'url' => Route::has('erp.stock.low-stock') ? route('erp.stock.low-stock') : '#'],
            ['label' => 'Raw Materials Replenish', 'value' => number_format($stats['raw_materials_replenish'] ?? 0), 'url' => Route::has('erp.raw-materials.index') ? route('erp.raw-materials.index') : '#'],
            ['label' => 'Active Production Batches', 'value' => number_format($stats['active_production_batches'] ?? 0), 'url' => Route::has('erp.production-orders.index') ? route('erp.production-orders.index') : '#'],
            ['label' => 'Pending Deliveries', 'value' => number_format($stats['pending_deliveries'] ?? 0), 'url' => Route::has('erp.delivery.pending') ? route('erp.delivery.pending') : '#'],
            ['label' => 'Active Dealers', 'value' => number_format($stats['active_dealers'] ?? 0), 'url' => Route::has('erp.dealers.index') ? route('erp.dealers.index') : '#'],
            ['label' => 'Active Distributors', 'value' => number_format($stats['active_distributors'] ?? 0), 'url' => Route::has('erp.distributors.index') ? route('erp.distributors.index') : '#'],
            ['label' => 'Dealership Applications', 'value' => number_format($stats['pending_dealership_apps'] ?? 0), 'url' => Route::has('erp.dealership-applications.index') ? route('erp.dealership-applications.index') : '#'],
            ['label' => 'Monthly Expenses (BDT)', 'value' => number_format($stats['monthly_expenses'] ?? 0, 2), 'url' => Route::has('erp.expenses.index') ? route('erp.expenses.index') : '#'],
            ['label' => 'Est. Gross Profit (BDT)', 'value' => number_format($stats['estimated_gross_profit'] ?? 0, 2), 'url' => Route::has('erp.reports.profitability') ? route('erp.reports.profitability') : '#'],
            ['label' => 'Lots in Quarantine', 'value' => number_format($stats['quarantine_lots'] ?? 0), 'url' => route('lots.index')],
        ] as $card)
            <div class="col-6 col-md-4 col-xl-2">
                <a href="{{ $card['url'] }}" class="card studio-metric h-100 text-decoration-none">
                    <div class="card-body p-3">
                        <div class="text-muted fw-semibold fs-8 mb-1">{{ $card['label'] }}</div>
                        <div class="fs-4 fw-bold text-primary">{{ $card['value'] }}</div>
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

    <div class="row g-3 mb-4">
        <div class="col-md-3"><div class="card"><div class="card-body p-3"><div class="text-muted fs-8">B2C Retail Orders / Revenue</div><div class="fs-4 fw-bold text-primary">{{ number_format($stats['b2c_orders_count'] ?? 0) }} orders · BDT {{ number_format($stats['retail_sales_revenue'] ?? 0, 0) }}</div><div class="text-muted fs-8">Retail AOV: BDT {{ number_format($stats['retail_aov'] ?? 0, 2) }}</div></div></div></div>
        <div class="col-md-3"><div class="card"><div class="card-body p-3"><div class="text-muted fs-8">B2B Dealer &amp; Distributor Orders</div><div class="fs-4 fw-bold text-info">{{ number_format(($stats['dealer_orders_count'] ?? 0) + ($stats['distributor_orders_count'] ?? 0)) }} orders · BDT {{ number_format($stats['wholesale_sales_revenue'] ?? 0, 0) }}</div><div class="text-muted fs-8">Wholesale AOV: BDT {{ number_format($stats['wholesale_aov'] ?? 0, 2) }}</div></div></div></div>
        <div class="col-md-3"><div class="card"><div class="card-body p-3"><div class="text-muted fs-8">Inventory Valuation (BDT)</div><div class="fs-4 fw-bold text-success">BDT {{ number_format($stats['inventory_valuation'] ?? 0, 0) }}</div><div class="text-muted fs-8">Released + Quarantine Layers</div></div></div></div>
        <div class="col-md-3"><div class="card"><div class="card-body p-3"><div class="text-muted fs-8">Est. Operating Profit (BDT)</div><div class="fs-4 fw-bold text-warning">BDT {{ number_format($stats['estimated_operating_profit'] ?? 0, 0) }}</div><div class="text-muted fs-8">Net Revenue − COGS − Expenses</div></div></div></div>
    </div>

    <div class="card">
        <div class="card-header"><h3 class="card-title">Procurement &amp; Master data — Recent purchase orders</h3></div>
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
