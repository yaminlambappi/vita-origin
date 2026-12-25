@extends('layouts.base')
@section('title', 'Stock Adjustments')
@php $breadcrumb = [['title' => '04 — Inventory Management'], ['title' => 'Stock Adjustments']]; @endphp
@section('content')
    <x-alert />
    <div class="row g-4">
        <div class="col-xl-4">
            <div class="card">
                <div class="card-header"><h3 class="card-title">Post Authorized Stock Adjustment</h3></div>
                <div class="card-body">
                    <form method="POST" action="{{ route('erp.stock.adjustments.store') }}">
                        @csrf
                        <div class="mb-2"><label class="form-label required">Item</label><select name="item_id" class="form-select form-select-sm" required>@foreach ($items as $it)<option value="{{ $it->id }}">{{ $it->name }} ({{ $it->sku }})</option>@endforeach</select></div>
                        <div class="mb-2"><label class="form-label">Batch / Lot</label><select name="lot_id" class="form-select form-select-sm"><option value="">No lot</option>@foreach ($lots as $l)<option value="{{ $l->id }}">{{ $l->lot_number }}</option>@endforeach</select></div>
                        <div class="mb-2"><label class="form-label required">Warehouse</label><select name="warehouse_id" class="form-select form-select-sm" required>@foreach ($warehouses as $w)<option value="{{ $w->id }}">{{ $w->name }} ({{ $w->code }})</option>@endforeach</select></div>
                        <div class="mb-2"><label class="form-label required">Status Bucket</label><select name="stock_status" class="form-select form-select-sm"><option value="released">Released</option><option value="quarantine">Quarantine</option><option value="damaged">Damaged</option></select></div>
                        <div class="mb-2"><label class="form-label required">Quantity Delta (+ or -)</label><input type="number" step="0.01" name="quantity_delta" class="form-control form-control-sm" value="5" required></div>
                        <div class="mb-3"><label class="form-label required">Audit Reason</label><input type="text" name="reason" value="Cycle count reconciliation" class="form-control form-control-sm" required></div>
                        <button type="submit" class="btn btn-primary btn-sm w-100">Post Adjustment</button>
                    </form>
                </div>
            </div>
        </div>
        <div class="col-xl-8">
            <div class="card">
                <div class="card-header"><h3 class="card-title">Stock Adjustments ({{ $adjustments->total() }})</h3></div>
                <div class="card-body py-2 table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead><tr><th>Adjustment #</th><th>Status</th><th>Delta</th><th>Reason</th><th>Date</th></tr></thead>
                        <tbody>
                            @foreach ($adjustments as $adj)
                                <tr>
                                    <td class="fw-bold">{{ $adj->number }}</td>
                                    <td><span class="badge badge-light-success">{{ $adj->status }}</span></td>
                                    <td>{{ number_format((float) $adj->quantity_delta, 2) }}</td>
                                    <td>{{ $adj->reason }}</td>
                                    <td>{{ $adj->created_at?->format('d M Y H:i') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                    <div class="mt-3">{{ $adjustments->links() }}</div>
                </div>
            </div>
        </div>
    </div>
@endsection
