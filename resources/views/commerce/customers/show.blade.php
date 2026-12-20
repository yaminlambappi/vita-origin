@extends('layouts.base')
@section('title', $customer->email)

@php
    $breadcrumb = [['title' => 'Sales'], ['title' => 'Customers', 'url' => route('customers.index')], ['title' => $customer->email]];
@endphp

@section('content')
    <x-alert />
    <div class="row g-5">
        <div class="col-xl-4">
            <div class="card mb-5">
                <div class="card-body">
                    <div class="fs-4 fw-bold">{{ $customer->name ?: $customer->displayName() }}</div>
                    <div class="mb-3"><a href="mailto:{{ $customer->email }}">{{ $customer->email }}</a></div>
                    <div class="d-flex flex-wrap gap-2 mb-4">
                        {!! $customer->isBlocked() ? '<span class="badge badge-light-danger">Blocked</span>' : '<span class="badge badge-light-success">Active</span>' !!}
                        @if ($customer->can_contact)<span class="badge badge-light-info">Accepts marketing (Gumroad)</span>@endif
                    </div>
                    <dl class="row fs-7 mb-0">
                        <dt class="col-6 text-muted fw-normal">Customer since</dt><dd class="col-6">{{ $customer->created_at->format('d M Y') }}</dd>
                        <dt class="col-6 text-muted fw-normal">Last purchase</dt><dd class="col-6">{{ $customer->last_purchase_at?->format('d M Y') ?? '—' }}</dd>
                        <dt class="col-6 text-muted fw-normal">Last library sign-in</dt><dd class="col-6">{{ $customer->last_login_at?->format('d M Y H:i') ?? 'Never' }}</dd>
                        <dt class="col-6 text-muted fw-normal">Lifetime gross</dt><dd class="col-6">{{ money($lifetime['gross']) }}</dd>
                        <dt class="col-6 text-muted fw-normal">Refunded</dt><dd class="col-6">{{ money($lifetime['refunds']) }}</dd>
                        @if ($customer->gumroad_purchaser_id)
                            <dt class="col-6 text-muted fw-normal">Gumroad purchaser</dt><dd class="col-6 text-break">{{ $customer->gumroad_purchaser_id }}</dd>
                        @endif
                    </dl>
                </div>
            </div>

            <div class="card mb-5">
                <div class="card-header"><h3 class="card-title">Account</h3></div>
                <div class="card-body">
                    <form method="POST" action="{{ route('customers.update', $customer) }}" class="mb-4">
                        @csrf
                        @method('PUT')
                        <label class="form-label" for="name">Name</label>
                        <input type="text" name="name" id="name" class="form-control mb-3" value="{{ old('name', $customer->name) }}" maxlength="150">
                        <label class="form-label" for="status">Status</label>
                        <select name="status" id="status" class="form-select mb-3">
                            <option value="active" @selected($customer->status === 'active')>Active</option>
                            <option value="blocked" @selected($customer->status === 'blocked')>Blocked — no library access</option>
                        </select>
                        <button class="btn btn-sm btn-primary w-100">Save</button>
                    </form>
                    @unless ($customer->isBlocked())
                        <form method="POST" action="{{ route('customers.login-link', $customer) }}">
                            @csrf
                            <button class="btn btn-sm btn-light-primary w-100">Email a library sign-in link</button>
                        </form>
                    @endunless
                </div>
            </div>

            <div class="card mb-5">
                <div class="card-header"><h3 class="card-title">Owned products</h3></div>
                <div class="card-body">
                    @forelse ($entitled as $product)
                        <div class="py-1"><a href="{{ route('products.show', $product) }}">{{ $product->name }}</a></div>
                    @empty
                        <div class="text-muted">No active entitlements.</div>
                    @endforelse
                </div>
            </div>
        </div>

        <div class="col-xl-8">
            <div class="card mb-5">
                <div class="card-header"><h3 class="card-title">Orders</h3></div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-row-dashed align-middle gs-0 gy-3 mb-0">
                            <tbody>
                                @forelse ($customer->orders as $order)
                                    <tr>
                                        <td><a href="{{ route('orders.show', $order) }}" class="fw-bold">{{ $order->reference }}</a> @if ($order->is_test)<span class="badge badge-light-secondary">Test</span>@endif</td>
                                        <td>{{ $order->product_name }}</td>
                                        <td>{{ $order->purchased_at->format('d M Y') }}</td>
                                        <td>{{ $order->formattedAmount() }}</td>
                                        <td>{!! $order->statusBadge() !!}</td>
                                    </tr>
                                @empty
                                    <tr><td class="text-muted">No orders.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="card mb-5" id="notes">
                <div class="card-header"><h3 class="card-title">Internal support notes</h3><div class="card-toolbar"><span class="text-muted fs-7">Never visible to the customer</span></div></div>
                <div class="card-body">
                    <form method="POST" action="{{ route('customer-notes.store', $customer) }}" class="mb-5">
                        @csrf
                        <textarea name="body" rows="3" class="form-control mb-2" placeholder="Add a note…" maxlength="5000" required aria-label="Note"></textarea>
                        @include('admin.partials.field-error', ['name' => 'body'])
                        <button class="btn btn-sm btn-primary">Add note</button>
                    </form>
                    @forelse ($customer->notes as $note)
                        <div class="border-start border-3 border-primary ps-4 mb-4">
                            <div class="d-flex justify-content-between">
                                <span class="text-muted fs-7">{{ $note->author?->name ?? 'Deleted user' }} · {{ $note->created_at->format('d M Y H:i') }}</span>
                                @include('admin.partials.delete-button', ['action' => route('customer-notes.destroy', [$customer, $note]), 'confirm' => 'Delete this note?'])
                            </div>
                            <div class="text-gray-800" style="white-space: pre-line">{{ $note->body }}</div>
                        </div>
                    @empty
                        <div class="text-muted">No notes yet.</div>
                    @endforelse
                </div>
            </div>

            <div class="row g-5">
                <div class="col-md-6">
                    <div class="card h-100">
                        <div class="card-header"><h3 class="card-title">Emails</h3></div>
                        <div class="card-body">
                            @forelse ($customer->communications as $communication)
                                <div class="py-2 border-bottom border-gray-200">
                                    <div class="fs-7">{{ $communication->subject }}</div>
                                    <div class="text-muted fs-8">{{ ucfirst($communication->status) }} · {{ ($communication->sent_at ?? $communication->created_at)->format('d M Y H:i') }}</div>
                                </div>
                            @empty
                                <div class="text-muted">No emails yet.</div>
                            @endforelse
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="card h-100">
                        <div class="card-header"><h3 class="card-title">Enquiries & downloads</h3></div>
                        <div class="card-body">
                            @foreach ($customer->enquiries as $enquiry)
                                <div class="py-2 border-bottom border-gray-200">
                                    <a href="{{ route('enquiries.show', $enquiry) }}" class="fs-7">{{ $enquiry->subject }}</a>
                                    <div class="text-muted fs-8">{{ $enquiry->created_at->format('d M Y') }} · {{ \App\Models\ContactEnquiry::STATUSES[$enquiry->status] }}</div>
                                </div>
                            @endforeach
                            @foreach ($customer->downloadLogs as $log)
                                <div class="py-2 border-bottom border-gray-200">
                                    <div class="fs-7">Downloaded {{ $log->asset?->title ?? 'a deleted file' }}</div>
                                    <div class="text-muted fs-8">{{ $log->created_at->format('d M Y H:i') }} · {{ $log->ip_address }}</div>
                                </div>
                            @endforeach
                            @if ($customer->enquiries->isEmpty() && $customer->downloadLogs->isEmpty())
                                <div class="text-muted">No enquiries or downloads yet.</div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
