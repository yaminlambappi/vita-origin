@extends('layouts.base')
@section('title', 'Material Consumption')
@php $breadcrumb = [['title' => 'Production Management'], ['title' => 'Material Consumption']]; @endphp
@section('content')
    <x-alert />
    <div class="row g-4">
        <div class="col-xl-4">
            <div class="card">
                <div class="card-header"><h3 class="card-title">Issue Raw Material to Batch</h3></div>
                <div class="card-body">
                    @if ($openOrders->isNotEmpty() && $rawLots->isNotEmpty())
                        <form method="POST" action="{{ route('erp.production-orders.consume', $openOrders->first()) }}" id="consume-material-form">
                            @csrf
                            <div class="mb-2">
                                <label class="form-label required">Work Order</label>
                                <select name="work_order_id" class="form-select form-select-sm" onchange="document.getElementById('consume-material-form').action = this.selectedOptions[0].dataset.action">
                                    @foreach ($openOrders as $openWo)
                                        <option value="{{ $openWo->id }}" data-action="{{ route('erp.production-orders.consume', $openWo) }}">{{ $openWo->number }} (Plan: {{ (int) $openWo->planned_qty }})</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="mb-2"><label class="form-label required">Released Raw Material Lot</label>
                                <select name="lot_id" class="form-select form-select-sm" required onchange="document.getElementById('cons_item_id').value = this.selectedOptions[0].dataset.item">
                                    @foreach ($rawLots as $l)
                                        <option value="{{ $l->id }}" data-item="{{ $l->item_id }}">{{ $l->lot_number }} — {{ $l->item?->name }}</option>
                                    @endforeach
                                </select>
                                <input type="hidden" id="cons_item_id" name="item_id" value="{{ $rawLots->first()->item_id }}">
                            </div>
                            <div class="mb-2"><label class="form-label required">Source Warehouse</label><select name="warehouse_id" class="form-select form-select-sm">@foreach ($warehouses as $w)<option value="{{ $w->id }}" @selected($w->code === 'RAW')>{{ $w->name }} ({{ $w->code }})</option>@endforeach</select></div>
                            <div class="mb-3"><label class="form-label required">Quantity Consumed</label><input type="number" step="0.01" name="quantity" value="50" class="form-control form-control-sm" required></div>
                            <button type="submit" class="btn btn-primary btn-sm w-100">Issue &amp; Deduct Material</button>
                        </form>
                    @else
                        <div class="text-muted fs-7">Ensure an approved production order and released raw material lots exist.</div>
                    @endif
                </div>
            </div>
        </div>
        <div class="col-xl-8">
            <div class="card">
                <div class="card-header"><h3 class="card-title">Material Consumption Ledger ({{ $issues->total() }})</h3></div>
                <div class="card-body py-2 table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead><tr><th>Issued At</th><th>Work Order</th><th>Material</th><th>Input Lot</th><th>Warehouse</th><th>Quantity</th></tr></thead>
                        <tbody>
                            @foreach ($issues as $iss)
                                <tr>
                                    <td>{{ $iss->issued_at?->format('d M Y H:i') }}</td>
                                    <td class="fw-bold">{{ $iss->workOrder?->number }}</td>
                                    <td>{{ $iss->item?->name }}</td>
                                    <td><code>{{ $iss->lot?->lot_number }}</code></td>
                                    <td>{{ $iss->warehouse?->code }}</td>
                                    <td>{{ number_format((float) $iss->quantity, 2) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                    <div class="mt-3">{{ $issues->links() }}</div>
                </div>
            </div>
        </div>
    </div>
@endsection
