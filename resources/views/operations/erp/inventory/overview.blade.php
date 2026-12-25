@extends('layouts.base')
@section('title', 'Inventory Overview')
@php $breadcrumb = [['title' => '04 — Inventory Management'], ['title' => 'Inventory Overview']]; @endphp
@section('actions')
    <div class="d-flex gap-2">
        <a href="{{ route('erp.products.create') }}" class="btn btn-sm btn-primary"><i class="fa-solid fa-plus me-1"></i> Add Product</a>
        <a href="{{ route('erp.stock.in') }}" class="btn btn-sm btn-light-success">Stock In</a>
        <a href="{{ route('erp.stock.out') }}" class="btn btn-sm btn-light-warning">Stock Out</a>
    </div>
@endsection
@section('content')
    <div class="row g-3 mb-4">
        <div class="col-md-3"><div class="card"><div class="card-body p-3"><div class="text-muted fs-8">Active Finished Products</div><div class="fs-3 fw-bold text-primary">{{ number_format($productsCount) }}</div></div></div></div>
        <div class="col-md-3"><div class="card"><div class="card-body p-3"><div class="text-muted fs-8">Released Saleable Stock</div><div class="fs-3 fw-bold text-success">{{ number_format($releasedStock, 2) }}</div></div></div></div>
        <div class="col-md-3"><div class="card"><div class="card-body p-3"><div class="text-muted fs-8">Reserved Stock</div><div class="fs-3 fw-bold text-info">{{ number_format($reservedStock, 2) }}</div></div></div></div>
        <div class="col-md-3"><div class="card"><div class="card-body p-3"><div class="text-muted fs-8">Quarantine / Damaged / Expired</div><div class="fs-3 fw-bold text-warning">{{ number_format($quarantineStock + $damagedExpired, 2) }}</div></div></div></div>
    </div>

    <div class="card">
        <div class="card-header"><h3 class="card-title">Live Inventory Balances by Item, Batch &amp; Warehouse</h3></div>
        <div class="card-body py-2 table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead><tr><th>SKU</th><th>Product / Material</th><th>Batch / Lot</th><th>Warehouse</th><th>Status</th><th>On Hand</th><th>Reserved</th><th>Available</th></tr></thead>
                <tbody>
                    @forelse ($balances as $b)
                        <tr>
                            <td><code>{{ $b->item?->sku }}</code></td>
                            <td class="fw-bold">{{ $b->item?->name }}</td>
                            <td>{{ $b->lot?->lot_number ?: '—' }}</td>
                            <td>{{ $b->warehouse?->code }}</td>
                            <td><span class="badge badge-light-{{ $b->stock_status === 'released' ? 'success' : 'warning' }}">{{ $b->stock_status }}</span></td>
                            <td>{{ number_format((float) $b->on_hand, 2) }}</td>
                            <td>{{ number_format((float) $b->reserved, 2) }}</td>
                            <td class="fw-bold">{{ number_format((float) $b->on_hand - (float) $b->reserved, 2) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-muted text-center py-4">No stock balances recorded yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
