@extends('layouts.base')
@section('title', 'Product List')
@php $breadcrumb = [['title' => '04 — Inventory Management'], ['title' => 'Product List']]; @endphp
@section('actions')
    <a href="{{ route('erp.products.create') }}" class="btn btn-sm btn-primary"><i class="fa-solid fa-plus me-1"></i> Add Product</a>
@endsection
@section('content')
    <x-alert />
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Finished Beverage Products ({{ $products->total() }})</h3>
            <form method="GET" class="d-flex gap-2">
                <input type="search" name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Search SKU, name, barcode…">
                <button class="btn btn-sm btn-light-primary">Search</button>
            </form>
        </div>
        <div class="card-body py-2 table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead><tr><th>SKU</th><th>Product Name</th><th>Family</th><th>Pack</th><th>Retail</th><th>Wholesale</th><th>Distributor</th><th>Cost</th><th>Released Stock</th><th class="text-end">Action</th></tr></thead>
                <tbody>
                    @forelse ($products as $prod)
                        @php($avail = $prod->balances->where('stock_status', 'released')->sum(fn ($b) => (float) $b->on_hand - (float) $b->reserved))
                        <tr>
                            <td><code>{{ $prod->sku }}</code></td>
                            <td class="fw-bold">{{ $prod->name }}</td>
                            <td><span class="badge badge-light-info">{{ $prod->product_family }}</span></td>
                            <td>{{ $prod->volume_ml ? (int) $prod->volume_ml . ' ml' : '—' }} · {{ $prod->units_per_case }}/case</td>
                            <td>{{ number_format((float) $prod->retail_price, 2) }}</td>
                            <td>{{ number_format((float) $prod->wholesale_price, 2) }}</td>
                            <td>{{ number_format((float) $prod->distributor_price, 2) }}</td>
                            <td>{{ number_format((float) $prod->cost_price, 2) }}</td>
                            <td><span class="badge badge-light-{{ $avail > 0 ? 'success' : 'secondary' }}">{{ number_format($avail, 0) }}</span></td>
                            <td class="text-end"><a href="{{ route('erp.products.edit', $prod) }}" class="btn btn-xs btn-light-primary">Edit</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="10" class="text-muted text-center py-4">No products found.</td></tr>
                    @endforelse
                </tbody>
            </table>
            <div class="mt-3">{{ $products->links() }}</div>
        </div>
    </div>
@endsection
