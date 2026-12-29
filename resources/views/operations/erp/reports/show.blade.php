@extends('layouts.base')
@section('title', $title)
@php $breadcrumb = [['title' => 'Reports & Analytics'], ['title' => $title]]; @endphp
@section('actions')
    <div class="d-flex gap-2">
        <a href="{{ request()->fullUrlWithQuery(['export' => 'csv']) }}" class="btn btn-sm btn-light-primary"><i class="fa-solid fa-file-csv me-1"></i> CSV Export</a>
        <a href="{{ request()->fullUrlWithQuery(['export' => 'xlsx']) }}" class="btn btn-sm btn-light-success"><i class="fa-solid fa-file-excel me-1"></i> Excel (.xlsx) Export</a>
        <a href="{{ request()->fullUrlWithQuery(['export' => 'pdf']) }}" class="btn btn-sm btn-light-danger"><i class="fa-solid fa-file-pdf me-1"></i> Printable PDF</a>
    </div>
@endsection
@section('content')
    <div class="card mb-4">
        <div class="card-body py-3">
            <form method="GET" class="row g-2 align-items-end">
                <div class="col-md-3">
                    <label class="form-label fs-8">Select Report (All 22 ERP Reports)</label>
                    <select name="sub_report" class="form-select form-select-sm">
                        @foreach (($reportCatalog ?? []) as $rKey => $rLabel)
                            <option value="{{ $rKey }}" @selected(($subType ?? $reportKey) === $rKey)>{{ $rLabel }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2"><label class="form-label fs-8">From Date</label><input type="date" name="from_date" value="{{ request('from_date') }}" class="form-control form-control-sm"></div>
                <div class="col-md-2"><label class="form-label fs-8">To Date</label><input type="date" name="to_date" value="{{ request('to_date') }}" class="form-control form-control-sm"></div>
                <div class="col-md-2">
                    <label class="form-label fs-8">Warehouse Filter</label>
                    <select name="warehouse_id" class="form-select form-select-sm">
                        <option value="">All Warehouses</option>
                        @foreach ($warehouses as $w)
                            <option value="{{ $w->id }}" @selected(request('warehouse_id') == $w->id)>{{ $w->name }} ({{ $w->code }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label fs-8">Partner Filter</label>
                    <select name="partner_id" class="form-select form-select-sm">
                        <option value="">All Partners</option>
                        @foreach ($partners as $p)
                            <option value="{{ $p->id }}" @selected(request('partner_id') == $p->id)>{{ $p->name }} ({{ $p->partner_type }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-1 d-flex gap-1">
                    <button type="submit" class="btn btn-sm btn-primary w-100">Apply</button>
                </div>
                <div class="col-md-3">
                    <label class="form-label fs-8">Product / Material Filter</label>
                    <select name="item_id" class="form-select form-select-sm">
                        <option value="">All Items</option>
                        @foreach (($items ?? []) as $it)
                            <option value="{{ $it->id }}" @selected(request('item_id') == $it->id)>{{ $it->name }} ({{ $it->sku }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label fs-8">Status Filter</label>
                    <input type="text" name="status" value="{{ request('status') }}" class="form-control form-control-sm" placeholder="e.g. released, paid">
                </div>
                <div class="col-md-2">
                    <a href="{{ url()->current() }}?sub_report={{ urlencode($subType ?? $reportKey) }}" class="btn btn-sm btn-light w-100">Reset Filters</a>
                </div>
            </form>
        </div>
    </div>

    @if (! empty($report['summary']))
        <div class="row g-3 mb-4">
            @foreach ($report['summary'] as $label => $val)
                <div class="col-md-4">
                    <div class="card"><div class="card-body p-3"><div class="text-muted fs-8">{{ $label }}</div><div class="fs-3 fw-bold text-primary">{{ $val }}</div></div></div>
                </div>
            @endforeach
        </div>
    @endif

    <div class="card">
        <div class="card-header"><h3 class="card-title">{{ $title }} — Reconciled Transaction Table ({{ count($report['rows']) }} rows)</h3></div>
        <div class="card-body py-2 table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead>
                    <tr>
                        @foreach ($report['headers'] as $h)
                            <th>{{ $h }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @forelse ($report['rows'] as $row)
                        <tr>
                            @foreach ($row as $cell)
                                <td>{{ $cell }}</td>
                            @endforeach
                        </tr>
                    @empty
                        <tr><td colspan="{{ count($report['headers']) }}" class="text-muted text-center py-4">No records match the selected filters.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
