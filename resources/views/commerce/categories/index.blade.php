@extends('layouts.base')
@section('title', 'Categories')

@php
    $breadcrumb = [['title' => 'Catalog'], ['title' => 'Categories']];
@endphp

@section('actions')
    <a href="{{ route('categories.create') }}" class="btn btn-sm btn-primary">New category</a>
@endsection

@section('content')
    <div class="card">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-row-dashed align-middle gs-0 gy-3">
                    <thead><tr class="text-muted fw-semibold"><th>Category</th><th>Parent</th><th>Products</th><th>Order</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
                    <tbody>
                        @forelse ($categories as $category)
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center">
                                        @if ($image = $category->imageUrl())
                                            <img src="{{ $image }}" alt="" class="rounded me-3" style="width: 48px; height: 32px; object-fit: cover">
                                        @endif
                                        <div>
                                            <div class="fw-bold">{{ $category->name }}</div>
                                            <div class="text-muted fs-7">/categories/{{ $category->slug }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td>{{ $category->parent?->name ?? '—' }}</td>
                                <td>{{ $category->products_count }}</td>
                                <td>{{ $category->sort_order }}</td>
                                <td>{!! $category->is_active ? '<span class="badge badge-light-success">Active</span>' : '<span class="badge badge-light-secondary">Hidden</span>' !!}</td>
                                <td class="text-end text-nowrap">
                                    <a href="{{ route('categories.edit', $category) }}" class="btn btn-light-primary btn-icon btn-sm"><i class="fa-solid fa-pen-to-square"></i></a>
                                    @include('admin.partials.delete-button', ['action' => route('categories.destroy', $category), 'confirm' => 'Delete this category? Products stay in the catalog.'])
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted py-8">No categories yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
