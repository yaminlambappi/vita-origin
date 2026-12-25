@extends('layouts.base')
@section('title', 'Stock Transfers')
@php $breadcrumb = [['title' => '04 — Inventory Management'], ['title' => 'Stock Transfers']]; @endphp
@section('content')
    <x-alert />
    <div class="row g-4">
        <div class="col-xl-4">
            <div class="card">
                <div class="card-header"><h3 class="card-title">Create Stock Transfer</h3></div>
                <div class="card-body">
                    <form method="POST" action="{{ route('erp.stock.transfers.store') }}">
                        @csrf
                        <div class="mb-2"><label class="form-label required">Item</label><select name="item_id" class="form-select form-select-sm" required>@foreach ($items as $it)<option value="{{ $it->id }}">{{ $it->name }} ({{ $it->sku }})</option>@endforeach</select></div>
                        <div class="mb-2"><label class="form-label">Batch / Lot</label><select name="lot_id" class="form-select form-select-sm"><option value="">Any</option>@foreach ($lots as $l)<option value="{{ $l->id }}">{{ $l->lot_number }}</option>@endforeach</select></div>
                        <div class="mb-2"><label class="form-label required">From Warehouse</label><select name="from_warehouse_id" class="form-select form-select-sm" required>@foreach ($warehouses as $w)<option value="{{ $w->id }}">{{ $w->name }} ({{ $w->code }})</option>@endforeach</select></div>
                        <div class="mb-2"><label class="form-label required">To Warehouse</label><select name="to_warehouse_id" class="form-select form-select-sm" required>@foreach ($warehouses->reverse() as $w)<option value="{{ $w->id }}">{{ $w->name }} ({{ $w->code }})</option>@endforeach</select></div>
                        <div class="mb-2"><label class="form-label required">Quantity</label><input type="number" step="0.01" name="quantity" class="form-control form-control-sm" value="10" required></div>
                        <div class="mb-3"><label class="form-label">Workflow Mode</label><select name="mode" class="form-select form-select-sm"><option value="direct">Direct Immediate Transfer</option><option value="workflow">Multi-Step (Request → Dispatch → Receive)</option></select></div>
                        <button type="submit" class="btn btn-primary btn-sm w-100">Submit Transfer</button>
                    </form>
                </div>
            </div>
        </div>
        <div class="col-xl-8">
            <div class="card">
                <div class="card-header"><h3 class="card-title">Stock Transfers ({{ $transfers->total() }})</h3></div>
                <div class="card-body py-2 table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead><tr><th>Transfer #</th><th>Item</th><th>Lot</th><th>From → To</th><th>Quantity</th><th>Status</th></tr></thead>
                        <tbody>
                            @foreach ($transfers as $t)
                                <tr>
                                    <td class="fw-bold">{{ $t->number }}</td>
                                    <td>{{ $t->item?->name }}</td>
                                    <td>{{ $t->lot?->lot_number ?: '—' }}</td>
                                    <td>{{ $t->fromWarehouse?->code }} → {{ $t->toWarehouse?->code }}</td>
                                    <td>{{ number_format((float) $t->quantity, 2) }}</td>
                                    <td><span class="badge badge-light-primary">{{ $t->status }}</span></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                    <div class="mt-3">{{ $transfers->links() }}</div>
                </div>
            </div>
        </div>
    </div>
@endsection
