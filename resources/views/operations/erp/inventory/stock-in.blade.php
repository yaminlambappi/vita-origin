@extends('layouts.base')
@section('title', 'Stock In')
@php $breadcrumb = [['title' => '04 — Inventory Management'], ['title' => 'Stock In']]; @endphp
@section('content')
    <x-alert />
    <div class="row g-4">
        <div class="col-xl-4">
            <div class="card">
                <div class="card-header"><h3 class="card-title">Record Stock-In Receipt</h3></div>
                <div class="card-body">
                    <form method="POST" action="{{ route('erp.stock.in.store') }}">
                        @csrf
                        <div class="mb-2"><label class="form-label required">Product / Material</label><select name="item_id" class="form-select form-select-sm" required>@foreach ($items as $it)<option value="{{ $it->id }}">{{ $it->name }} ({{ $it->sku }})</option>@endforeach</select></div>
                        <div class="mb-2"><label class="form-label required">Warehouse</label><select name="warehouse_id" class="form-select form-select-sm" required>@foreach ($warehouses as $w)<option value="{{ $w->id }}">{{ $w->name }} ({{ $w->code }})</option>@endforeach</select></div>
                        <div class="mb-2"><label class="form-label required">Batch / Lot Number</label><input type="text" name="lot_number" class="form-control form-control-sm" value="BATCH-{{ now()->format('Ymd-His') }}" required></div>
                        <div class="mb-2"><label class="form-label required">Quantity</label><input type="number" step="0.01" name="quantity" class="form-control form-control-sm" value="100" required></div>
                        <div class="mb-2"><label class="form-label required">Quality Status</label><select name="stock_status" class="form-select form-select-sm"><option value="released">Released (Saleable)</option><option value="quarantine">Quarantine (Pending QA)</option></select></div>
                        <div class="row g-2 mb-2">
                            <div class="col-6"><label class="form-label fs-8">Mfg Date</label><input type="date" name="manufactured_on" value="{{ now()->toDateString() }}" class="form-control form-control-sm"></div>
                            <div class="col-6"><label class="form-label fs-8">Expiry Date</label><input type="date" name="expires_on" value="{{ now()->addYear()->toDateString() }}" class="form-control form-control-sm"></div>
                        </div>
                        <div class="mb-3"><label class="form-label required">Source / Reference Reason</label><input type="text" name="reason" value="Opening balance / authorized receipt" class="form-control form-control-sm" required></div>
                        <button type="submit" class="btn btn-primary btn-sm w-100">Post Stock-In</button>
                    </form>
                </div>
            </div>
        </div>
        <div class="col-xl-8">
            <div class="card">
                <div class="card-header"><h3 class="card-title">Recent Stock-In Receipts</h3></div>
                <div class="card-body py-2 table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead><tr><th>Timestamp</th><th>Item</th><th>Batch / Lot</th><th>Warehouse</th><th>Status</th><th>Quantity</th><th>Reason</th></tr></thead>
                        <tbody>
                            @foreach ($recentReceipts as $m)
                                <tr>
                                    <td>{{ $m->occurred_at?->format('d M Y H:i') }}</td>
                                    <td>{{ $m->item?->name }}</td>
                                    <td><code>{{ $m->lot?->lot_number ?: '—' }}</code></td>
                                    <td>{{ $m->warehouse?->code }}</td>
                                    <td><span class="badge badge-light-success">{{ $m->stock_status }}</span></td>
                                    <td>+{{ number_format((float) $m->quantity, 2) }}</td>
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
