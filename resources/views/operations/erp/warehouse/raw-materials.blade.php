@extends('layouts.base')
@section('title', 'Raw Materials')
@php $breadcrumb = [['title' => '05 — Warehouse Management'], ['title' => 'Raw Materials']]; @endphp
@section('content')
    <x-alert />
    <div class="row g-4">
        <div class="col-xl-4">
            <div class="card">
                <div class="card-header"><h3 class="card-title">Add Raw Material / Packaging</h3></div>
                <div class="card-body">
                    <form method="POST" action="{{ route('erp.raw-materials.store') }}">
                        @csrf
                        <div class="mb-2"><label class="form-label required">Material Code / SKU</label><input type="text" name="sku" class="form-control form-control-sm" placeholder="ING-SUGAR-01" required></div>
                        <div class="mb-2"><label class="form-label required">Material Name</label><input type="text" name="name" class="form-control form-control-sm" required></div>
                        <div class="mb-2"><label class="form-label required">Class</label><select name="item_type" class="form-select form-select-sm"><option value="ingredient">Raw Ingredient</option><option value="packaging">Packaging Material</option><option value="consumable">Treatment Consumable</option></select></div>
                        <div class="mb-2"><label class="form-label required">Unit of Measure</label><select name="base_uom_id" class="form-select form-select-sm">@foreach ($uoms as $u)<option value="{{ $u->id }}">{{ $u->name }} ({{ $u->code }})</option>@endforeach</select></div>
                        <div class="mb-2"><label class="form-label">Preferred Supplier</label><select name="preferred_supplier_id" class="form-select form-select-sm"><option value="">Select Supplier</option>@foreach ($suppliers as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach</select></div>
                        <div class="mb-2"><label class="form-label required">Purchase Cost (BDT)</label><input type="number" step="0.01" name="cost_price" value="10" class="form-control form-control-sm" required></div>
                        <div class="mb-3"><label class="form-label">Reorder Level</label><input type="number" step="1" name="reorder_point" value="100" class="form-control form-control-sm"></div>
                        <button type="submit" class="btn btn-primary btn-sm w-100">Add Material</button>
                    </form>
                </div>
            </div>
        </div>
        <div class="col-xl-8">
            <div class="card">
                <div class="card-header"><h3 class="card-title">Raw Materials &amp; Packaging Inventory ({{ $materials->count() }})</h3></div>
                <div class="card-body py-2 table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead><tr><th>Code</th><th>Name</th><th>Class</th><th>UOM</th><th>Cost</th><th>Released</th><th>Quarantine</th></tr></thead>
                        <tbody>
                            @foreach ($materials as $m)
                                <tr>
                                    <td><code>{{ $m->sku }}</code></td>
                                    <td class="fw-bold">{{ $m->name }}</td>
                                    <td>{{ $m->item_type }}</td>
                                    <td>{{ $m->baseUom?->code }}</td>
                                    <td>BDT {{ number_format((float) $m->cost_price, 2) }}</td>
                                    <td>{{ number_format((float) $m->balances->where('stock_status', 'released')->sum('on_hand'), 2) }}</td>
                                    <td>{{ number_format((float) $m->balances->where('stock_status', 'quarantine')->sum('on_hand'), 2) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection
