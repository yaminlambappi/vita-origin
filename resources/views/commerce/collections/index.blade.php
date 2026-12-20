@extends('layouts.base')
@section('title', 'Collections')

@php
    $breadcrumb = [['title' => 'Catalog'], ['title' => 'Collections']];
@endphp

@section('actions')
    <a href="{{ route('collections.create') }}" class="btn btn-sm btn-primary">New collection</a>
@endsection

@section('content')
    <div class="card">
        <div class="card-body">
            <p class="text-muted">Collections are curated, hand-ordered sets of products. Featured collections appear on the homepage.</p>
            <div class="table-responsive">
                <table class="table table-row-dashed align-middle gs-0 gy-3">
                    <thead><tr class="text-muted fw-semibold"><th>Collection</th><th>Products</th><th>Visibility</th><th>Order</th><th class="text-end">Actions</th></tr></thead>
                    <tbody>
                        @forelse ($collections as $collection)
                            <tr>
                                <td><div class="fw-bold">{{ $collection->name }}</div><div class="text-muted fs-7">/collections/{{ $collection->slug }}</div></td>
                                <td>{{ $collection->products_count }}</td>
                                <td>
                                    {!! $collection->is_published ? '<span class="badge badge-light-success">Published</span>' : '<span class="badge badge-light-secondary">Hidden</span>' !!}
                                    @if ($collection->is_featured)<span class="badge badge-light-primary">Homepage</span>@endif
                                </td>
                                <td>{{ $collection->sort_order }}</td>
                                <td class="text-end text-nowrap">
                                    <a href="{{ route('collections.edit', $collection) }}" class="btn btn-light-primary btn-icon btn-sm"><i class="fa-solid fa-pen-to-square"></i></a>
                                    @include('admin.partials.delete-button', ['action' => route('collections.destroy', $collection)])
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted py-8">No collections yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
