@extends('layouts.base')
@section('title', 'Product Categories')
@php $breadcrumb = [['title' => '04 — Inventory Management'], ['title' => 'Product Categories']]; @endphp
@section('content')
    <x-alert />
    <div class="row g-4">
        <div class="col-xl-4">
            <div class="card">
                <div class="card-header"><h3 class="card-title">Create Product Category</h3></div>
                <div class="card-body">
                    <form method="POST" action="{{ route('erp.product-categories.store') }}" enctype="multipart/form-data">
                        @csrf
                        <div class="mb-3"><label class="form-label required">Category Name</label><input type="text" name="name" class="form-control" required></div>
                        <div class="mb-3"><label class="form-label">Description</label><textarea name="description" rows="2" class="form-control"></textarea></div>
                        <div class="mb-3"><label class="form-label">Display Order</label><input type="number" name="sort_order" value="0" class="form-control"></div>
                        <x-admin.media-upload name="image" label="Category Image" dimensions="600 × 600 px" />
                        <button type="submit" class="btn btn-primary w-100">Save Category</button>
                    </form>
                </div>
            </div>
        </div>
        <div class="col-xl-8">
            <div class="card">
                <div class="card-header"><h3 class="card-title">Beverage Product Categories ({{ $categories->count() }})</h3></div>
                <div class="card-body py-2 table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead><tr><th>Name</th><th>Slug</th><th>Description</th><th>SKUs</th><th>Order</th><th>Status</th></tr></thead>
                        <tbody>
                            @foreach ($categories as $cat)
                                <tr>
                                    <td class="fw-bold">{{ $cat->name }}</td>
                                    <td><code>{{ $cat->slug }}</code></td>
                                    <td>{{ $cat->description ?: '—' }}</td>
                                    <td>{{ $cat->items_count }}</td>
                                    <td>{{ $cat->sort_order }}</td>
                                    <td><span class="badge badge-light-success">Active</span></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection
