@extends('layouts.base')
@section('title', 'Blog posts')

@php
    $breadcrumb = [['title' => 'Content'], ['title' => 'Blog posts']];
@endphp

@section('actions')
    <a href="{{ route('posts.create') }}" class="btn btn-sm btn-primary">New post</a>
@endsection

@section('content')
    <div class="card">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-row-dashed align-middle gs-0 gy-3">
                    <thead><tr class="text-muted fw-semibold"><th>Title</th><th>Author</th><th>Status</th><th>Publish date</th><th class="text-end">Actions</th></tr></thead>
                    <tbody>
                        @forelse ($posts as $post)
                            <tr>
                                <td><div class="fw-bold">{{ $post->title }}</div><div class="text-muted fs-7">/blog/{{ $post->slug }}</div></td>
                                <td>{{ $post->author?->name ?? '—' }}</td>
                                <td>{!! $post->statusBadge() !!}</td>
                                <td>{{ $post->published_at?->format('d M Y H:i') ?? '—' }}</td>
                                <td class="text-end text-nowrap">
                                    @if ($post->isPublished())
                                        <a href="{{ $post->url() }}" target="_blank" rel="noopener" class="btn btn-light btn-icon btn-sm" title="View"><i class="fa-solid fa-arrow-up-right-from-square"></i></a>
                                    @endif
                                    <a href="{{ route('posts.edit', $post) }}" class="btn btn-light-primary btn-icon btn-sm"><i class="fa-solid fa-pen-to-square"></i></a>
                                    @include('admin.partials.delete-button', ['action' => route('posts.destroy', $post)])
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted py-8">No posts yet. The Resources section stays hidden on the storefront until a post is published.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
