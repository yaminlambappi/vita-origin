@extends('layouts.base')
@section('title', $product->exists ? 'Edit Product' : 'Add Product')
@php $breadcrumb = [['title' => 'Inventory Management'], ['title' => $product->exists ? 'Edit Product' : 'Add Product']]; @endphp
@section('content')
    <x-alert />
    <div class="card">
        <div class="card-header"><h3 class="card-title">{{ $product->exists ? 'Edit Product: ' . $product->sku : 'Add New Beverage Product' }}</h3></div>
        <div class="card-body">
            <form method="POST" action="{{ $product->exists ? route('erp.products.update', $product) : route('erp.products.store') }}" enctype="multipart/form-data">
                @csrf @if ($product->exists) @method('PUT') @endif
                <div class="row g-3 mb-3">
                    <div class="col-md-3"><label class="form-label required">SKU</label><input type="text" name="sku" value="{{ old('sku', $product->sku) }}" class="form-control" required></div>
                    <div class="col-md-3"><label class="form-label">Barcode</label><input type="text" name="barcode" value="{{ old('barcode', $product->barcode) }}" class="form-control"></div>
                    <div class="col-md-6"><label class="form-label required">Product Name</label><input type="text" name="name" value="{{ old('name', $product->name) }}" class="form-control" required></div>
                    <div class="col-md-4"><label class="form-label required">Family</label><select name="product_family" class="form-select" required>@foreach (config('vita.product_families') as $k => $v)<option value="{{ $k }}" @selected(old('product_family', $product->product_family) === $k)>{{ $v }}</option>@endforeach</select></div>
                    <div class="col-md-4"><label class="form-label">Category</label><select name="category_id" class="form-select"><option value="">None</option>@foreach ($categories as $cat)<option value="{{ $cat->id }}" @selected(old('category_id', $product->category_id) == $cat->id)>{{ $cat->name }}</option>@endforeach</select></div>
                    <div class="col-md-4"><label class="form-label required">Base UOM</label><select name="base_uom_id" class="form-select" required>@foreach ($uoms as $u)<option value="{{ $u->id }}" @selected(old('base_uom_id', $product->base_uom_id) == $u->id)>{{ $u->name }} ({{ $u->code }})</option>@endforeach</select></div>
                    <div class="col-md-3"><label class="form-label">Volume (ml)</label><input type="number" step="0.01" name="volume_ml" value="{{ old('volume_ml', $product->volume_ml ?: 500) }}" class="form-control"></div>
                    <div class="col-md-3"><label class="form-label">Packaging</label><input type="text" name="packaging_type" value="{{ old('packaging_type', $product->packaging_type ?: 'PET Bottle') }}" class="form-control"></div>
                    <div class="col-md-3"><label class="form-label required">Units/Carton</label><input type="number" name="units_per_carton" value="{{ old('units_per_carton', $product->units_per_carton ?: 12) }}" class="form-control" required></div>
                    <div class="col-md-3"><label class="form-label required">Units/Case</label><input type="number" name="units_per_case" value="{{ old('units_per_case', $product->units_per_case ?: 24) }}" class="form-control" required></div>
                    <div class="col-md-3"><label class="form-label required">Retail Price</label><input type="number" step="0.01" name="retail_price" value="{{ old('retail_price', $product->retail_price ?: 20) }}" class="form-control" required></div>
                    <div class="col-md-3"><label class="form-label required">Wholesale Price</label><input type="number" step="0.01" name="wholesale_price" value="{{ old('wholesale_price', $product->wholesale_price ?: 16) }}" class="form-control" required></div>
                    <div class="col-md-3"><label class="form-label required">Distributor Price</label><input type="number" step="0.01" name="distributor_price" value="{{ old('distributor_price', $product->distributor_price ?: 14) }}" class="form-control" required></div>
                    <div class="col-md-3"><label class="form-label required">Cost Price</label><input type="number" step="0.01" name="cost_price" value="{{ old('cost_price', $product->cost_price ?: 10) }}" class="form-control" required></div>
                </div>
                <x-admin.media-upload name="image" label="Product Bottle Image" :current-url="$product->image_path ? Storage::disk('public')->url($product->image_path) : \App\Services\Content\HomeHeroImages::url($product->product_family ?: 'water')" dimensions="800 × 1000 px" />
                <button type="submit" class="btn btn-primary">{{ $product->exists ? 'Update Product' : 'Create Product' }}</button>
            </form>
        </div>
    </div>
@endsection
