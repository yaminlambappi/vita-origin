@extends('layouts.base')
@section('title', $enquiry->subject)

@php
    $breadcrumb = [['title' => 'Engagement'], ['title' => 'Enquiries', 'url' => route('enquiries.index')], ['title' => \Illuminate\Support\Str::limit($enquiry->subject, 40)]];
@endphp

@section('content')
    <x-alert />
    <div class="row g-5">
        <div class="col-xl-8">
            <div class="card mb-5">
                <div class="card-header">
                    <h3 class="card-title">{{ $enquiry->subject }}</h3>
                    <div class="card-toolbar">{!! $enquiry->statusBadge() !!}</div>
                </div>
                <div class="card-body">
                    <div class="text-muted fs-7 mb-4">
                        {{ $enquiry->name }} &lt;{{ $enquiry->email }}&gt; · {{ \App\Models\ContactEnquiry::TYPES[$enquiry->type] ?? $enquiry->type }} · {{ $enquiry->created_at->format('d M Y H:i') }}
                        @if ($enquiry->order_reference) · Order ref: <strong>{{ $enquiry->order_reference }}</strong>@endif
                    </div>
                    <div class="fs-6 text-gray-800" style="white-space: pre-line">{{ $enquiry->message }}</div>
                </div>
            </div>

            @foreach ($enquiry->replies as $reply)
                <div class="card mb-5 border border-primary border-dashed">
                    <div class="card-body">
                        <div class="text-muted fs-7 mb-3">Reply by {{ $reply->author?->name ?? 'Deleted user' }} · {{ $reply->created_at->format('d M Y H:i') }}</div>
                        <div class="text-gray-800">{!! \App\Support\Markdown::render($reply->body) !!}</div>
                    </div>
                </div>
            @endforeach

            <div class="card">
                <div class="card-header"><h3 class="card-title">Reply by email</h3></div>
                <div class="card-body">
                    <form method="POST" action="{{ route('enquiries.reply', $enquiry) }}">
                        @csrf
                        <textarea name="body" rows="8" class="form-control mb-2" maxlength="20000" required aria-label="Reply">{{ old('body') }}</textarea>
                        @include('admin.partials.markdown-help')
                        @include('admin.partials.field-error', ['name' => 'body'])
                        <div class="d-flex align-items-center gap-3 mt-4">
                            <select name="status" class="form-select w-auto" aria-label="Status after replying">
                                <option value="resolved">Mark as resolved</option>
                                <option value="open">Keep open</option>
                                <option value="closed">Close</option>
                            </select>
                            <button class="btn btn-primary">Send reply</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <div class="col-xl-4">
            <div class="card mb-5">
                <div class="card-header"><h3 class="card-title">Status</h3></div>
                <div class="card-body">
                    <form method="POST" action="{{ route('enquiries.update', $enquiry) }}" class="d-flex gap-2">
                        @csrf
                        @method('PUT')
                        <select name="status" class="form-select" aria-label="Status">
                            @foreach (\App\Models\ContactEnquiry::STATUSES as $value => $label)
                                <option value="{{ $value }}" @selected($enquiry->status === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                        <button class="btn btn-light-primary">Update</button>
                    </form>
                </div>
            </div>
            <div class="card mb-5">
                <div class="card-header"><h3 class="card-title">Customer</h3></div>
                <div class="card-body">
                    @if ($enquiry->customer)
                        <a href="{{ route('customers.show', $enquiry->customer) }}" class="fw-bold">{{ $enquiry->customer->email }}</a>
                        <div class="text-muted fs-7">Existing customer</div>
                    @else
                        <div class="text-muted">No purchases found for {{ $enquiry->email }}.</div>
                    @endif
                </div>
            </div>
            <div class="card">
                <div class="card-header"><h3 class="card-title">Message history</h3></div>
                <div class="card-body">
                    @forelse ($history as $previous)
                        <div class="py-2 border-bottom border-gray-200">
                            <a href="{{ route('enquiries.show', $previous) }}">{{ $previous->subject }}</a>
                            <div class="text-muted fs-8">{{ $previous->created_at->format('d M Y') }} · {{ \App\Models\ContactEnquiry::STATUSES[$previous->status] }}</div>
                        </div>
                    @empty
                        <div class="text-muted">No earlier messages from this address.</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
@endsection
