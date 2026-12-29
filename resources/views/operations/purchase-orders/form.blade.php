@extends('layouts.base')
@section('title', 'New purchase order')
@php $breadcrumb = [['title' => 'Purchase orders', 'url' => route('purchase-orders.index')], ['title' => 'New']]; @endphp
@section('content')
    <form method="post" action="{{ route('purchase-orders.store') }}" class="card" id="po-form">
        @csrf
        <div class="card-header"><h2 class="mb-0">New purchase order</h2></div>
        <div class="card-body row g-5">
            <div class="col-md-4">
                <label class="form-label required">Organization</label>
                <select name="organization_id" class="form-select" required>
                    @foreach ($organizations as $org)
                        <option value="{{ $org->id }}">{{ $org->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label required">Site</label>
                <select name="site_id" class="form-select" required>
                    @foreach ($sites as $site)
                        <option value="{{ $site->id }}">{{ $site->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label required">Supplier</label>
                <select name="supplier_id" class="form-select" required>
                    @foreach ($suppliers as $supplier)
                        <option value="{{ $supplier->id }}">{{ $supplier->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4"><label class="form-label required">Order date</label><input type="date" name="order_date" class="form-control" value="{{ old('order_date', now()->toDateString()) }}" required></div>
            <div class="col-md-4"><label class="form-label">Expected date</label><input type="date" name="expected_date" class="form-control" value="{{ old('expected_date') }}"></div>
            <div class="col-md-12"><label class="form-label">Notes</label><textarea name="notes" class="form-control" rows="2">{{ old('notes') }}</textarea></div>

            <div class="col-12">
                <h3 class="fs-5 mb-3">Lines</h3>
                <div class="table-responsive">
                    <table class="table align-middle" id="po-lines">
                        <thead><tr><th>Item</th><th>UOM</th><th>Qty</th><th>Unit price</th></tr></thead>
                        <tbody id="po-lines-tbody">
                            <tr>
                                <td>
                                    <select name="lines[0][item_id]" class="form-select" required>
                                        @foreach ($items as $item)
                                            <option value="{{ $item->id }}">{{ $item->sku }} — {{ $item->name }}</option>
                                        @endforeach
                                    </select>
                                </td>
                                <td>
                                    <select name="lines[0][uom_id]" class="form-select" required>
                                        @foreach ($uoms as $uom)
                                            <option value="{{ $uom->id }}">{{ $uom->code }}</option>
                                        @endforeach
                                    </select>
                                </td>
                                <td><input name="lines[0][qty_ordered]" class="form-control" type="number" step="0.000001" min="0.000001" required></td>
                                <td><input name="lines[0][unit_price]" class="form-control" type="number" step="0.000001" min="0" value="0"></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <button type="button" class="btn btn-sm btn-light-primary mt-2" onclick="const tb=document.getElementById('po-lines-tbody'); const idx=tb.children.length; const row=tb.children[0].cloneNode(true); row.querySelectorAll('select,input').forEach(el => { el.name = el.name.replace(/\[\d+\]/, '['+idx+']'); }); tb.appendChild(row);">+ Add Purchase Order Line</button>
            </div>
        </div>
        <div class="card-footer d-flex justify-content-end gap-3">
            <a href="{{ route('purchase-orders.index') }}" class="btn btn-light">Cancel</a>
            <button class="btn btn-primary" type="submit">Create draft</button>
        </div>
    </form>
@endsection
