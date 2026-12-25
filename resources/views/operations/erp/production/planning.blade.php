@extends('layouts.base')
@section('title', 'Production Planning')
@php $breadcrumb = [['title' => '06 — Production Management'], ['title' => 'Production Planning']]; @endphp
@section('content')
    <div class="card mb-4">
        <div class="card-header"><h3 class="card-title">MRP Material Requirement &amp; Shortage Calculator</h3></div>
        <div class="card-body">
            <form method="GET" class="row g-3 align-items-end">
                <div class="col-md-6">
                    <label class="form-label">Select Approved Recipe Version</label>
                    <select name="recipe_version_id" class="form-select">
                        @foreach ($versions as $v)
                            <option value="{{ $v->id }}" @selected($selectedVersion?->id === $v->id)>{{ $v->recipe?->name }} (v{{ $v->version_no }} · {{ $v->recipe?->outputItem?->name }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4"><label class="form-label">Target Production Quantity</label><input type="number" step="1" name="target_qty" value="{{ $targetQty }}" class="form-control"></div>
                <div class="col-md-2"><button type="submit" class="btn btn-primary w-100">Calculate MRP</button></div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><h3 class="card-title">Material Availability &amp; Shortage Check</h3></div>
        <div class="card-body py-2 table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead><tr><th>Component SKU</th><th>Material Name</th><th>Required Qty</th><th>Available Released Stock</th><th>Shortage</th><th>Status</th></tr></thead>
                <tbody>
                    @forelse ($requirements as $req)
                        <tr>
                            <td><code>{{ $req['component']->item?->sku }}</code></td>
                            <td class="fw-bold">{{ $req['component']->item?->name }}</td>
                            <td>{{ number_format($req['needed'], 2) }} {{ $req['component']->uom?->code }}</td>
                            <td>{{ number_format($req['available'], 2) }}</td>
                            <td>{{ number_format($req['shortage'], 2) }}</td>
                            <td>
                                @if ($req['shortage'] > 0)
                                    <span class="badge badge-light-danger">Shortage — Create PO</span>
                                @else
                                    <span class="badge badge-light-success">Sufficient</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-muted text-center py-4">Select an approved recipe above to calculate material requirements.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
