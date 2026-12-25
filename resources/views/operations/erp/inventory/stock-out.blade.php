@extends('layouts.base')
@section('title', 'Stock Out')
@php $breadcrumb = [['title' => '04 — Inventory Management'], ['title' => 'Stock Out']]; @endphp
@section('content')
    <x-alert />
    <div class="row g-4">
        <div class="col-xl-4">
            <div class="card">
                <div class="card-header"><h3 class="card-title">Record Stock-Out / Removal</h3></div>
                <div class="card-body">
                    <form method="POST" action="{{ route('erp.stock.out.store') }}">
                        @csrf
                        <div class="mb-2"><label class="form-label required">Item</label><select name="item_id" class="form-select form-select-sm" required>@foreach ($items as $it)<option value="{{ $it->id }}">{{ $it->name }} ({{ $it->sku }})</option>@endforeach</select></div>
                        <div class="mb-2"><label class="form-label">Batch / Lot</label><select name="lot_id" class="form-select form-select-sm"><option value="">No specific lot</option>@foreach ($lots as $l)<option value="{{ $l->id }}">{{ $l->lot_number }} ({{ $l->item?->sku }})</option>@endforeach</select></div>
                        <div class="mb-2"><label class="form-label required">Warehouse</label><select name="warehouse_id" class="form-select form-select-sm" required>@foreach ($warehouses as $w)<option value="{{ $w->id }}">{{ $w->name }} ({{ $w->code }})</option>@endforeach</select></div>
                        <div class="mb-2"><label class="form-label required">Source Status Bucket</label><select name="stock_status" class="form-select form-select-sm"><option value="released">Released</option><option value="quarantine">Quarantine</option><option value="damaged">Damaged</option><option value="expired">Expired</option></select></div>
                        <div class="mb-2"><label class="form-label required">Quantity</label><input type="number" step="0.01" name="quantity" class="form-control form-control-sm" value="1" required></div>
                        <div class="mb-3"><label class="form-label required">Reason &amp; Reference</label><input type="text" name="reason" value="Sample / authorized write-off" class="form-control form-control-sm" required></div>
                        <button type="submit" class="btn btn-warning btn-sm w-100">Post Stock-Out</button>
                    </form>
                </div>
            </div>
        </div>
        <div class="col-xl-8">
            <div class="card">
                <div class="card-header"><h3 class="card-title">Recent Outbound Stock Movements</h3></div>
                <div class="card-body py-2 table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead><tr><th>Timestamp</th><th>Item</th><th>Lot</th><th>Warehouse</th><th>Status</th><th>Quantity</th><th>Reason</th></tr></thead>
                        <tbody>
                            @foreach ($recentIssues as $m)
                                <tr>
                                    <td>{{ $m->occurred_at?->format('d M Y H:i') }}</td>
                                    <td>{{ $m->item?->name }}</td>
                                    <td><code>{{ $m->lot?->lot_number ?: '—' }}</code></td>
                                    <td>{{ $m->warehouse?->code }}</td>
                                    <td><span class="badge badge-light-warning">{{ $m->stock_status }}</span></td>
                                    <td>{{ number_format((float) $m->quantity, 2) }}</td>
                                    <td>{{ $m->reason }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection
