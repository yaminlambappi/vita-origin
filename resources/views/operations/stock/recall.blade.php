@extends('layouts.base')
@section('title', 'Recall trace')
@php $breadcrumb = [['title' => 'Quality'], ['title' => 'Recall trace']]; @endphp
@section('content')
    <div class="card mb-5">
        <div class="card-header"><h2 class="mb-0">Mock recall / lot genealogy</h2></div>
        <div class="card-body">
            <form method="get" action="{{ route('recalls.show') }}" class="row g-4 align-items-end">
                <div class="col-md-6">
                    <label class="form-label required">Lot number</label>
                    <input name="lot_number" class="form-control" value="{{ old('lot_number', $lot?->lot_number) }}" required>
                </div>
                <div class="col-md-3"><button class="btn btn-primary" type="submit">Trace</button></div>
            </form>
            <p class="text-muted fs-7 mt-4 mb-0">Forward and backward genealogy from supplier lots through batches to shipments. No automatic customer notification is sent.</p>
        </div>
    </div>

    @if ($trace)
        <div class="row g-5">
            <div class="col-lg-4">
                <div class="card h-100">
                    <div class="card-header"><h3 class="card-title">Root lot</h3></div>
                    <div class="card-body">
                        <div class="fw-bold">{{ $trace['root']->lot_number }}</div>
                        <div class="text-muted">{{ $trace['root']->item?->sku }} — {{ $trace['root']->item?->name }}</div>
                        <div class="mt-2">Status: {{ $trace['root']->status }}</div>
                    </div>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="card h-100">
                    <div class="card-header"><h3 class="card-title">Upstream (inputs)</h3></div>
                    <div class="card-body">
                        @forelse ($trace['upstream'] as $up)
                            <div class="mb-3"><div class="fw-semibold">{{ $up->lot_number }}</div><div class="text-muted fs-7">{{ $up->item?->sku }}</div></div>
                        @empty
                            <div class="text-muted">No upstream lots.</div>
                        @endforelse
                    </div>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="card h-100">
                    <div class="card-header"><h3 class="card-title">Downstream (outputs)</h3></div>
                    <div class="card-body">
                        @forelse ($trace['downstream'] as $down)
                            <div class="mb-3"><div class="fw-semibold">{{ $down->lot_number }}</div><div class="text-muted fs-7">{{ $down->item?->sku }}</div></div>
                        @empty
                            <div class="text-muted">No downstream lots.</div>
                        @endforelse
                    </div>
                </div>
            </div>
            <div class="col-12">
                <div class="card">
                    <div class="card-header"><h3 class="card-title">Affected shipments</h3></div>
                    <div class="card-body table-responsive">
                        <table class="table align-middle mb-0">
                            <thead><tr class="text-muted"><th>Shipment</th><th>Lot</th><th>Qty</th><th>Customer</th></tr></thead>
                            <tbody>
                                @forelse ($trace['shipments'] as $line)
                                    <tr>
                                        <td>{{ $line->shipment?->number }}</td>
                                        <td>{{ $line->lot?->lot_number }}</td>
                                        <td>{{ $line->quantity }}</td>
                                        <td>{{ $line->shipment?->salesOrder?->customer?->name ?: '—' }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="4" class="text-muted">No shipments for this genealogy yet.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    @endif
@endsection
