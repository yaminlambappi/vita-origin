@extends('layouts.base')
@section('title', 'Production Batches')
@php $breadcrumb = [['title' => '06 — Production Management'], ['title' => 'Production Batches']]; @endphp
@section('content')
    <x-alert />
    <div class="row g-4">
        <div class="col-xl-4">
            <div class="card">
                <div class="card-header"><h3 class="card-title">Record Finished Batch Output</h3></div>
                <div class="card-body">
                    @if ($openOrders->isNotEmpty())
                        <form method="POST" action="{{ route('erp.production-orders.output', $openOrders->first()) }}">
                            @csrf
                            <div class="mb-2"><label class="form-label">Active Production Order: <strong>{{ $openOrders->first()->number }}</strong> ({{ $openOrders->first()->outputItem?->name }})</label></div>
                            <div class="mb-2"><label class="form-label required">Finished Batch / Lot Number</label><input type="text" name="lot_number" value="FG-BATCH-{{ now()->format('Ymd-His') }}" class="form-control form-control-sm" required></div>
                            <div class="row g-2 mb-2">
                                <div class="col-6"><label class="form-label required">Good Qty</label><input type="number" step="1" name="good_qty" value="{{ (int) $openOrders->first()->planned_qty }}" class="form-control form-control-sm" required></div>
                                <div class="col-6"><label class="form-label">Reject / Wastage</label><input type="number" step="1" name="reject_qty" value="0" class="form-control form-control-sm"></div>
                            </div>
                            <div class="row g-2 mb-3">
                                <div class="col-6"><label class="form-label fs-8">Mfg Date</label><input type="date" name="manufactured_on" value="{{ now()->toDateString() }}" class="form-control form-control-sm"></div>
                                <div class="col-6"><label class="form-label fs-8">Expiry Date</label><input type="date" name="expires_on" value="{{ now()->addMonths(9)->toDateString() }}" class="form-control form-control-sm"></div>
                            </div>
                            <button type="submit" class="btn btn-primary btn-sm w-100">Record Batch into Quarantine</button>
                        </form>
                    @else
                        <div class="text-muted fs-7">No open production orders awaiting output.</div>
                    @endif
                </div>
            </div>
        </div>
        <div class="col-xl-8">
            <div class="card">
                <div class="card-header"><h3 class="card-title">Produced Beverage Batches ({{ $outputs->total() }})</h3></div>
                <div class="card-body py-2 table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead><tr><th>Batch / Lot</th><th>Work Order</th><th>Product</th><th>Good Output</th><th>Rejected</th><th>Lot Status</th></tr></thead>
                        <tbody>
                            @foreach ($outputs as $out)
                                <tr>
                                    <td><a href="{{ route('lots.show', $out->lot_id) }}" class="fw-bold">{{ $out->lot?->lot_number }}</a></td>
                                    <td>{{ $out->workOrder?->number }}</td>
                                    <td>{{ $out->workOrder?->outputItem?->name }}</td>
                                    <td>{{ number_format((float) $out->good_qty, 2) }}</td>
                                    <td>{{ number_format((float) $out->reject_qty, 2) }}</td>
                                    <td><span class="badge badge-light-{{ $out->lot?->status === 'released' ? 'success' : 'warning' }}">{{ $out->lot?->status }}</span></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                    <div class="mt-3">{{ $outputs->links() }}</div>
                </div>
            </div>
        </div>
    </div>
@endsection
