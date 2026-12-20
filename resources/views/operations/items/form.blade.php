@extends('layouts.base')
@section('title', $item->exists ? 'Edit item' : 'New item')
@php $breadcrumb = [['title' => 'Items', 'url' => route('items.index')], ['title' => $item->exists ? $item->sku : 'New']]; @endphp
@section('content')
    <form method="post" action="{{ $item->exists ? route('items.update', $item) : route('items.store') }}" class="card">
        @csrf
        @if ($item->exists) @method('PUT') @endif
        <div class="card-header"><h2 class="mb-0">{{ $item->exists ? 'Edit item' : 'New item' }}</h2></div>
        <div class="card-body row g-5">
            <div class="col-md-4">
                <label class="form-label required">SKU</label>
                <input name="sku" value="{{ old('sku', $item->sku) }}" class="form-control" required>
                @include('admin.partials.field-error', ['field' => 'sku'])
            </div>
            <div class="col-md-8">
                <label class="form-label required">Name</label>
                <input name="name" value="{{ old('name', $item->name) }}" class="form-control" required>
                @include('admin.partials.field-error', ['field' => 'name'])
            </div>
            <div class="col-md-4">
                <label class="form-label required">Type</label>
                <select name="item_type" class="form-select" required>
                    @foreach (['ingredient','packaging','consumable','wip','finished','spare','byproduct','other'] as $type)
                        <option value="{{ $type }}" @selected(old('item_type', $item->item_type) === $type)>{{ $type }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label">Product family</label>
                <select name="product_family" class="form-select">
                    <option value="">—</option>
                    @foreach ($families as $key => $label)
                        <option value="{{ $key }}" @selected(old('product_family', $item->product_family) === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label required">Base UOM</label>
                <select name="base_uom_id" class="form-select" required>
                    @foreach ($uoms as $uom)
                        <option value="{{ $uom->id }}" @selected((int) old('base_uom_id', $item->base_uom_id) === $uom->id)>{{ $uom->code }} — {{ $uom->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3"><label class="form-label">Shelf life (days)</label><input type="number" name="shelf_life_days" value="{{ old('shelf_life_days', $item->shelf_life_days) }}" class="form-control"></div>
            <div class="col-md-3"><label class="form-label">Reorder point</label><input name="reorder_point" value="{{ old('reorder_point', $item->reorder_point) }}" class="form-control"></div>
            <div class="col-md-3"><label class="form-label">Safety stock</label><input name="safety_stock" value="{{ old('safety_stock', $item->safety_stock) }}" class="form-control"></div>
            <div class="col-md-3"><label class="form-label">Lead time (days)</label><input type="number" name="lead_time_days" value="{{ old('lead_time_days', $item->lead_time_days) }}" class="form-control"></div>
            <div class="col-12"><label class="form-label">Storage conditions</label><input name="storage_conditions" value="{{ old('storage_conditions', $item->storage_conditions) }}" class="form-control"></div>
            <div class="col-12"><label class="form-label">Notes</label><textarea name="notes" class="form-control" rows="3">{{ old('notes', $item->notes) }}</textarea></div>
            <div class="col-12 d-flex flex-wrap gap-5">
                @foreach (['track_lots' => 'Track lots', 'requires_inspection' => 'Requires inspection', 'is_purchasable' => 'Purchasable', 'is_sellable' => 'Sellable', 'is_active' => 'Active'] as $flag => $label)
                    <label class="form-check form-check-custom form-check-solid">
                        <input class="form-check-input" type="checkbox" name="{{ $flag }}" value="1" @checked(old($flag, $item->{$flag}))>
                        <span class="form-check-label">{{ $label }}</span>
                    </label>
                @endforeach
            </div>
        </div>
        <div class="card-footer d-flex justify-content-end gap-3">
            <a href="{{ route('items.index') }}" class="btn btn-light">Cancel</a>
            <button class="btn btn-primary" type="submit">Save</button>
        </div>
    </form>
@endsection
