@extends('layouts.base')
@section('title', $lot->lot_number)
@php $breadcrumb = [['title' => 'Lots', 'url' => route('lots.index')], ['title' => $lot->lot_number]]; @endphp
@section('content')
    <div class="row g-5">
        <div class="col-lg-6">
            <div class="card">
                <div class="card-header"><h3 class="card-title">Lot {{ $lot->lot_number }}</h3></div>
                <div class="card-body">
                    <div class="mb-3"><div class="text-muted fs-7">Item</div><div class="fw-bold">{{ $lot->item?->sku }} — {{ $lot->item?->name }}</div></div>
                    <div class="mb-3"><div class="text-muted fs-7">Status</div><div class="fw-bold">{{ $lot->status }}</div></div>
                    <div class="mb-3"><div class="text-muted fs-7">Expires</div><div class="fw-bold">{{ $lot->expires_on?->format('d M Y') ?: '—' }}</div></div>
                    <p class="text-muted fs-7 mb-0">Only authorized QA roles should release lots. Production completion does not imply release.</p>
                </div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="card mb-5">
                <div class="card-header"><h3 class="card-title">QA release</h3></div>
                <div class="card-body">
                    <form method="post" action="{{ route('lots.release', $lot) }}" class="row g-4">
                        @csrf
                        <div class="col-12">
                            <label class="form-label required">Warehouse</label>
                            <select name="warehouse_id" class="form-select" required>
                                @foreach ($warehouses as $warehouse)
                                    <option value="{{ $warehouse->id }}">{{ $warehouse->code }} — {{ $warehouse->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12"><label class="form-label">Reason</label><input name="reason" class="form-control"></div>
                        <div class="col-12"><button class="btn btn-success" type="submit">Release from quarantine</button></div>
                    </form>
                </div>
            </div>
            <div class="card">
                <div class="card-header"><h3 class="card-title">Block lot</h3></div>
                <div class="card-body">
                    <form method="post" action="{{ route('lots.block', $lot) }}" class="row g-4">
                        @csrf
                        <div class="col-12">
                            <label class="form-label required">Warehouse</label>
                            <select name="warehouse_id" class="form-select" required>
                                @foreach ($warehouses as $warehouse)
                                    <option value="{{ $warehouse->id }}">{{ $warehouse->code }} — {{ $warehouse->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12"><label class="form-label required">Reason</label><input name="reason" class="form-control" required></div>
                        <div class="col-12"><button class="btn btn-danger" type="submit">Block</button></div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
