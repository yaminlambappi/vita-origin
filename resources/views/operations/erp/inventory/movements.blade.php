@extends('layouts.base')
@section('title', 'Stock Movement History')
@php $breadcrumb = [['title' => '04 — Inventory Management'], ['title' => 'Stock Movement History']]; @endphp
@section('content')
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Immutable Stock Movement Ledger ({{ $movements->total() }})</h3>
            <form method="GET" class="d-flex gap-2">
                <select name="warehouse_id" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="">All Warehouses</option>
                    @foreach ($warehouses as $w)
                        <option value="{{ $w->id }}" @selected(request('warehouse_id') == $w->id)>{{ $w->code }}</option>
                    @endforeach
                </select>
                <button class="btn btn-sm btn-light-primary">Filter</button>
            </form>
        </div>
        <div class="card-body py-2 table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead><tr><th>Timestamp</th><th>Type</th><th>SKU / Item</th><th>Batch / Lot</th><th>Warehouse</th><th>Status</th><th>Quantity</th><th>Reason</th></tr></thead>
                <tbody>
                    @foreach ($movements as $m)
                        <tr>
                            <td>{{ $m->occurred_at?->format('d M Y H:i') }}</td>
                            <td><span class="badge badge-light-info">{{ $m->movement_type }}</span></td>
                            <td><strong>{{ $m->item?->name }}</strong><div class="text-muted fs-8">{{ $m->item?->sku }}</div></td>
                            <td><code>{{ $m->lot?->lot_number ?: '—' }}</code></td>
                            <td>{{ $m->warehouse?->code }}</td>
                            <td>{{ $m->stock_status }}</td>
                            <td class="fw-bold {{ (float) $m->quantity >= 0 ? 'text-success' : 'text-danger' }}">{{ number_format((float) $m->quantity, 2) }}</td>
                            <td>{{ $m->reason }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            <div class="mt-3">{{ $movements->links() }}</div>
        </div>
    </div>
@endsection
