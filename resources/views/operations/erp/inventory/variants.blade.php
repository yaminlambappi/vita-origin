@extends('layouts.base')
@section('title', 'Product Variants & Packaging')
@php $breadcrumb = [['title' => '04 — Inventory Management'], ['title' => 'Product Variants & Packaging']]; @endphp
@section('content')
    <x-alert />
    <div class="row g-4">
        <div class="col-xl-4">
            <div class="card">
                <div class="card-header"><h3 class="card-title">Add Packaging / UOM Conversion Rule</h3></div>
                <div class="card-body">
                    <form method="POST" action="{{ route('erp.product-variants.conversions.store') }}">
                        @csrf
                        <div class="mb-3">
                            <label class="form-label required">Product SKU</label>
                            <select name="item_id" class="form-select" required>
                                @foreach ($products as $p)
                                    <option value="{{ $p->id }}">{{ $p->name }} ({{ $p->sku }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label required">From Pack Unit (e.g. Case)</label>
                            <select name="from_uom_id" class="form-select" required>
                                @foreach ($uoms as $u)
                                    <option value="{{ $u->id }}">{{ $u->name }} ({{ $u->code }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label required">To Base Unit (e.g. Bottle/EA)</label>
                            <select name="to_uom_id" class="form-select" required>
                                @foreach ($uoms as $u)
                                    <option value="{{ $u->id }}">{{ $u->name }} ({{ $u->code }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-3"><label class="form-label required">Conversion Factor (e.g. 24)</label><input type="number" step="0.0001" name="factor" value="24" class="form-control" required></div>
                        <button type="submit" class="btn btn-primary w-100">Save Conversion Rule</button>
                    </form>
                </div>
            </div>
        </div>
        <div class="col-xl-8">
            <div class="card">
                <div class="card-header"><h3 class="card-title">SKU Packaging &amp; Conversion Matrix</h3></div>
                <div class="card-body py-2 table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead><tr><th>SKU</th><th>Product</th><th>Volume</th><th>Packaging</th><th>Carton</th><th>Case</th><th>Explicit Conversions</th></tr></thead>
                        <tbody>
                            @foreach ($products as $p)
                                <tr>
                                    <td><code>{{ $p->sku }}</code></td>
                                    <td class="fw-bold">{{ $p->name }}</td>
                                    <td>{{ $p->volume_ml ? (int) $p->volume_ml . ' ml' : '—' }}</td>
                                    <td>{{ $p->packaging_type ?: 'Bottle' }}</td>
                                    <td>{{ $p->units_per_carton }} units</td>
                                    <td>{{ $p->units_per_case }} units</td>
                                    <td>
                                        @foreach ($p->conversions as $c)
                                            <span class="badge badge-light-info">1 {{ $c->fromUom?->code }} = {{ (float) $c->factor }} {{ $c->toUom?->code }}</span>
                                        @endforeach
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection
