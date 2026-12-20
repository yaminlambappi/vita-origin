@extends('layouts.base')
@section('title', 'Testimonials')

@php
    $breadcrumb = [['title' => 'Content'], ['title' => 'Testimonials']];
@endphp

@section('actions')
    <a href="{{ route('testimonials.create') }}" class="btn btn-sm btn-primary">New testimonial</a>
@endsection

@section('content')
    <div class="alert alert-info">Only publish genuine testimonials you have permission to use, with a link to where they were given. The homepage section is hidden until at least one testimonial is published.</div>
    <div class="card">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-row-dashed align-middle gs-0 gy-3">
                    <thead><tr class="text-muted fw-semibold"><th>Quote</th><th>Person</th><th>Product</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
                    <tbody>
                        @forelse ($testimonials as $testimonial)
                            <tr>
                                <td style="max-width: 420px">“{{ \Illuminate\Support\Str::limit($testimonial->quote, 120) }}”</td>
                                <td>{{ $testimonial->name }}<div class="text-muted fs-7">{{ collect([$testimonial->role, $testimonial->company])->filter()->implode(', ') }}</div></td>
                                <td>{{ $testimonial->product?->name ?? '—' }}</td>
                                <td>{!! $testimonial->is_published ? '<span class="badge badge-light-success">Published</span>' : '<span class="badge badge-light-secondary">Hidden</span>' !!}</td>
                                <td class="text-end text-nowrap">
                                    <a href="{{ route('testimonials.edit', $testimonial) }}" class="btn btn-light-primary btn-icon btn-sm"><i class="fa-solid fa-pen-to-square"></i></a>
                                    @include('admin.partials.delete-button', ['action' => route('testimonials.destroy', $testimonial)])
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted py-8">No testimonials yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
