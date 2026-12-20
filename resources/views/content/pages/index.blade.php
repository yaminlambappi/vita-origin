@extends('layouts.base')
@section('title', 'Pages')

@php
    $breadcrumb = [['title' => 'Content'], ['title' => 'Pages']];
@endphp

@section('actions')
    <a href="{{ route('pages.create') }}" class="btn btn-sm btn-primary">New page</a>
@endsection

@section('content')
    @if ($pages->where('footer_group', 'legal')->where('is_published', false)->isNotEmpty())
        <div class="alert alert-warning">Legal pages are drafts until you review them. Have the text checked for your business and jurisdiction, then publish each page.</div>
    @endif
    <div class="card">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-row-dashed align-middle gs-0 gy-3">
                    <thead><tr class="text-muted fw-semibold"><th>Page</th><th>Footer group</th><th>Status</th><th>Last updated</th><th class="text-end">Actions</th></tr></thead>
                    <tbody>
                        @forelse ($pages as $page)
                            <tr>
                                <td><div class="fw-bold">{{ $page->title }}</div><div class="text-muted fs-7">{{ parse_url($page->url(), PHP_URL_PATH) }}</div></td>
                                <td>{{ \App\Models\Page::FOOTER_GROUPS[$page->footer_group] ?? '—' }}</td>
                                <td>{!! $page->is_published ? '<span class="badge badge-light-success">Published</span>' : '<span class="badge badge-light-warning">Draft</span>' !!}</td>
                                <td>{{ $page->updated_at?->format('d M Y') }}</td>
                                <td class="text-end text-nowrap">
                                    @if ($page->is_published)
                                        <a href="{{ $page->url() }}" target="_blank" rel="noopener" class="btn btn-light btn-icon btn-sm" title="View"><i class="fa-solid fa-arrow-up-right-from-square"></i></a>
                                    @endif
                                    <a href="{{ route('pages.edit', $page) }}" class="btn btn-light-primary btn-icon btn-sm"><i class="fa-solid fa-pen-to-square"></i></a>
                                    @include('admin.partials.delete-button', ['action' => route('pages.destroy', $page)])
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted py-8">No pages yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
