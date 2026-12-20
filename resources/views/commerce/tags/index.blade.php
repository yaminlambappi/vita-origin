@extends('layouts.base')
@section('title', 'Tags')

@php
    $breadcrumb = [['title' => 'Catalog'], ['title' => 'Tags']];
@endphp

@section('content')
    <div class="row">
        <div class="col-lg-8 offset-lg-2">
            <x-alert />
            <div class="card mb-5">
                <div class="card-body">
                    <form method="POST" action="{{ route('tags.store') }}" class="row g-3 align-items-end">
                        @csrf
                        <div class="col-md-5">
                            <label class="form-label required" for="name">New tag</label>
                            <input type="text" name="name" id="name" class="form-control" maxlength="80" required>
                        </div>
                        <div class="col-md-5">
                            <label class="form-label" for="slug">Slug</label>
                            <input type="text" name="slug" id="slug" class="form-control" maxlength="100" placeholder="generated from the name">
                        </div>
                        <div class="col-md-2"><button class="btn btn-primary w-100">Add</button></div>
                    </form>
                </div>
            </div>
            <div class="card">
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-row-dashed align-middle gs-0 gy-3">
                            <thead><tr class="text-muted fw-semibold"><th>Tag</th><th>Slug</th><th>Products</th><th class="text-end">Actions</th></tr></thead>
                            <tbody>
                                @forelse ($tags as $tag)
                                    <tr>
                                        <td class="fw-bold">{{ $tag->name }}</td>
                                        <td class="text-muted">{{ $tag->slug }}</td>
                                        <td>{{ $tag->products_count }}</td>
                                        <td class="text-end text-nowrap">
                                            <button class="btn btn-light-primary btn-icon btn-sm" data-bs-toggle="modal" data-bs-target="#tag_{{ $tag->id }}"><i class="fa-solid fa-pen-to-square"></i></button>
                                            @include('admin.partials.delete-button', ['action' => route('tags.destroy', $tag)])
                                            <x-modal id="tag_{{ $tag->id }}" title="Edit tag">
                                                <form method="POST" action="{{ route('tags.update', $tag) }}" class="text-start">
                                                    @csrf
                                                    @method('PUT')
                                                    <div class="modal-body">
                                                        <label class="form-label">Name</label>
                                                        <input type="text" name="name" class="form-control mb-3" value="{{ $tag->name }}" maxlength="80" required>
                                                        <label class="form-label">Slug</label>
                                                        <input type="text" name="slug" class="form-control" value="{{ $tag->slug }}" maxlength="100">
                                                    </div>
                                                    <div class="modal-footer"><button class="btn btn-primary">Save</button></div>
                                                </form>
                                            </x-modal>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="4" class="text-center text-muted py-8">No tags yet. Tags are also created from the product form.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
