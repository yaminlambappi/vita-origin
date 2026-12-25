@extends('layouts.base')
@section('title', 'Raw Material Categories')
@php $breadcrumb = [['title' => '05 — Warehouse Management'], ['title' => 'Raw Material Categories']]; @endphp
@section('content')
    <x-alert />
    <div class="row g-4">
        <div class="col-xl-4">
            <div class="card">
                <div class="card-header"><h3 class="card-title">Add Material Category</h3></div>
                <div class="card-body">
                    <form method="POST" action="{{ route('erp.raw-material-categories.store') }}">
                        @csrf
                        <div class="mb-2"><label class="form-label required">Category Name</label><input type="text" name="name" class="form-control form-control-sm" required></div>
                        <div class="mb-2"><label class="form-label required">Type</label><select name="category_type" class="form-select form-select-sm"><option value="raw_material">Raw Material</option><option value="packaging">Packaging</option></select></div>
                        <div class="mb-3"><label class="form-label">Description</label><textarea name="description" rows="2" class="form-control form-control-sm"></textarea></div>
                        <button type="submit" class="btn btn-primary btn-sm w-100">Save Category</button>
                    </form>
                </div>
            </div>
        </div>
        <div class="col-xl-8">
            <div class="card">
                <div class="card-header"><h3 class="card-title">Raw Material &amp; Packaging Categories</h3></div>
                <div class="card-body py-2 table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead><tr><th>Name</th><th>Type</th><th>Materials Count</th></tr></thead>
                        <tbody>
                            @foreach ($categories as $c)
                                <tr>
                                    <td class="fw-bold">{{ $c->name }}</td>
                                    <td><span class="badge badge-light-info">{{ $c->category_type }}</span></td>
                                    <td>{{ $c->items_count }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection
