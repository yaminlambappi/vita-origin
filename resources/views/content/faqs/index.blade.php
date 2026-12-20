@extends('layouts.base')
@section('title', 'FAQs')

@php
    $breadcrumb = [['title' => 'Content'], ['title' => 'FAQs']];
@endphp

@section('actions')
    <a href="{{ route('faqs.create') }}" class="btn btn-sm btn-primary">New FAQ</a>
@endsection

@section('content')
    <div class="card">
        <div class="card-body">
            <p class="text-muted">These questions appear on the public FAQ page. Product-specific questions are edited on each product.</p>
            <div class="table-responsive">
                <table class="table table-row-dashed align-middle gs-0 gy-3">
                    <thead><tr class="text-muted fw-semibold"><th>Question</th><th>Group</th><th>Order</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
                    <tbody>
                        @forelse ($faqs as $faq)
                            <tr>
                                <td class="fw-bold">{{ $faq->question }}</td>
                                <td>{{ \App\Models\Faq::GROUPS[$faq->group] ?? $faq->group }}</td>
                                <td>{{ $faq->sort_order }}</td>
                                <td>{!! $faq->is_published ? '<span class="badge badge-light-success">Published</span>' : '<span class="badge badge-light-secondary">Hidden</span>' !!}</td>
                                <td class="text-end text-nowrap">
                                    <a href="{{ route('faqs.edit', $faq) }}" class="btn btn-light-primary btn-icon btn-sm"><i class="fa-solid fa-pen-to-square"></i></a>
                                    @include('admin.partials.delete-button', ['action' => route('faqs.destroy', $faq)])
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted py-8">No FAQs yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
