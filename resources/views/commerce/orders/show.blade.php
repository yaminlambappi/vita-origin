@extends('layouts.base')
@section('title', 'Order ' . $order->reference)

@php
    $breadcrumb = [['title' => 'Sales'], ['title' => 'Orders', 'url' => route('orders.index')], ['title' => $order->reference]];
@endphp

@section('content')
    <x-alert />

    @if ($order->needs_attention)
        <div class="alert alert-danger">
            <strong>Action needed:</strong> this purchase is for a Gumroad product that is not mapped to a Vita-Origin product, so it cannot appear in the customer's library. Link the item below, or map the product on the <a href="{{ route('gumroad.index') }}">Gumroad page</a>.
        </div>
    @endif

    <div class="row g-5">
        <div class="col-xl-8">
            <div class="card mb-5">
                <div class="card-header">
                    <h3 class="card-title">{{ $order->reference }} {!! $order->statusBadge() !!} @if ($order->is_test)<span class="badge badge-light-secondary ms-2">Test purchase</span>@endif</h3>
                </div>
                <div class="card-body">
                    <div class="fs-5 fw-semibold text-gray-800 mb-5">{{ $order->product_name }}</div>
                    <div class="row g-5 mb-5">
                        <div class="col-sm-3"><div class="text-muted fs-7">Amount</div><div class="fs-3 fw-bold">{{ $order->formattedAmount() }}</div></div>
                        <div class="col-sm-3"><div class="text-muted fs-7">Refunded</div><div class="fs-3 fw-bold text-danger">{{ money($order->refunded_amount_cents, $order->currency) }}</div></div>
                        <div class="col-sm-3"><div class="text-muted fs-7">Gumroad fee</div><div class="fs-3 fw-bold">{{ money($order->gumroad_fee_cents, $order->currency) }}</div></div>
                        <div class="col-sm-3"><div class="text-muted fs-7">Net</div><div class="fs-3 fw-bold">{{ money($order->netCents(), $order->currency) }}</div></div>
                    </div>

                    <h4 class="mb-3">Items</h4>
                    <div class="table-responsive mb-5">
                        <table class="table table-row-dashed align-middle gs-0 gy-3">
                            <thead><tr class="text-muted fw-semibold"><th>Item</th><th>Vita-Origin product</th><th>Qty</th><th class="text-end">Price</th></tr></thead>
                            <tbody>
                                @foreach ($order->items as $item)
                                    <tr>
                                        <td>{{ $item->name }}<div class="text-muted fs-8">Gumroad ID: {{ $item->gumroad_product_id ?? '—' }}</div></td>
                                        <td>
                                            @if ($item->product)
                                                <a href="{{ route('products.show', $item->product) }}">{{ $item->product->name }}</a>
                                            @elseif ($item->bundle)
                                                {{ $item->bundle->name }} <span class="badge badge-light">Bundle</span>
                                            @else
                                                <form method="POST" action="{{ route('orders.link-item', [$order, $item]) }}" class="d-flex gap-2">
                                                    @csrf
                                                    @method('PUT')
                                                    <select name="target" class="form-select form-select-sm" required aria-label="Link to">
                                                        <option value="">Link to…</option>
                                                        <optgroup label="Products">
                                                            @foreach ($products as $product)<option value="product:{{ $product->id }}">{{ $product->name }}</option>@endforeach
                                                        </optgroup>
                                                        <optgroup label="Bundles">
                                                            @foreach ($bundles as $bundle)<option value="bundle:{{ $bundle->id }}">{{ $bundle->name }}</option>@endforeach
                                                        </optgroup>
                                                    </select>
                                                    <button class="btn btn-sm btn-primary">Link</button>
                                                </form>
                                            @endif
                                        </td>
                                        <td>{{ $item->quantity }}</td>
                                        <td class="text-end">{{ money($item->unit_price_cents * $item->quantity, $order->currency) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <h4 class="mb-3">Transaction</h4>
                    <dl class="row mb-0">
                        @foreach ([
                            'Purchased' => $order->purchased_at->format('d M Y H:i:s'),
                            'Source' => ucfirst($order->source),
                            'Gumroad sale ID' => $order->gumroad_sale_id,
                            'Gumroad order number' => $order->gumroad_order_number,
                            'Gumroad product' => trim(($order->gumroad_product_id ?? '') . ' ' . ($order->gumroad_product_permalink ? '(' . $order->gumroad_product_permalink . ')' : '')),
                            'Listed currency' => $order->listed_currency,
                            'Discount code' => $order->discount_code,
                            'Verification' => ['api' => 'Verified with the Gumroad API', 'signature' => 'Signed ping (HMAC verified)', 'token' => 'Secret webhook URL only'][$order->verification] ?? $order->verification,
                            'Refunded at' => $order->refunded_at?->format('d M Y H:i'),
                            'Disputed at' => $order->disputed_at?->format('d M Y H:i'),
                            'Buyer country (IP)' => $order->ip_country,
                            'Referrer' => $order->referrer,
                            'License key' => $order->license_key ? '•••• ' . substr($order->license_key, -4) : null,
                        ] as $label => $value)
                            @continue(blank($value))
                            <dt class="col-sm-4 text-muted fw-normal">{{ $label }}</dt>
                            <dd class="col-sm-8 text-break">{{ $value }}</dd>
                        @endforeach
                    </dl>
                </div>
            </div>

            <div class="card mb-5">
                <div class="card-header"><h3 class="card-title">Webhook history</h3></div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-row-dashed align-middle gs-0 gy-3 mb-0">
                            <tbody>
                                @forelse ($order->webhookEvents as $event)
                                    <tr>
                                        <td><a href="{{ route('webhook-events.show', $event) }}">{{ $event->resource_name }}</a></td>
                                        <td>{!! $event->statusBadge() !!}</td>
                                        <td>{{ $event->signature_status }}</td>
                                        <td class="text-muted">{{ $event->created_at->format('d M Y H:i:s') }}</td>
                                    </tr>
                                @empty
                                    <tr><td class="text-muted">Recorded by reconciliation with the Gumroad Sales API.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header"><h3 class="card-title">Emails</h3></div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-row-dashed align-middle gs-0 gy-3 mb-0">
                            <tbody>
                                @forelse ($communications as $communication)
                                    <tr>
                                        <td>{{ $communication->subject }}</td>
                                        <td><span class="badge badge-light-{{ ['sent' => 'success', 'queued' => 'info', 'failed' => 'danger'][$communication->status] ?? 'secondary' }}">{{ ucfirst($communication->status) }}</span></td>
                                        <td class="text-muted">{{ ($communication->sent_at ?? $communication->created_at)->format('d M Y H:i') }}</td>
                                    </tr>
                                    @if ($communication->error)
                                        <tr><td colspan="3" class="text-danger fs-7">{{ $communication->error }}</td></tr>
                                    @endif
                                @empty
                                    <tr><td class="text-muted">No emails sent for this order.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-4">
            <div class="card mb-5">
                <div class="card-header"><h3 class="card-title">Customer</h3></div>
                <div class="card-body">
                    <div class="fw-bold fs-5">{{ $order->customer->name ?: '—' }}</div>
                    <div class="mb-3"><a href="mailto:{{ $order->customer->email }}">{{ $order->customer->email }}</a></div>
                    @if ($order->customer->isBlocked())<span class="badge badge-light-danger mb-3">Blocked</span>@endif
                    <a href="{{ route('customers.show', $order->customer) }}" class="btn btn-sm btn-light w-100">View customer</a>
                </div>
            </div>
            <div class="card">
                <div class="card-header"><h3 class="card-title">Actions</h3></div>
                <div class="card-body d-grid gap-3">
                    <div>
                        <div class="text-muted fs-7 mb-1">Library access</div>
                        @if ($order->grantsAccess())
                            <span class="badge badge-light-success">Customer can access files</span>
                        @elseif ($order->access_revoked_at)
                            <span class="badge badge-light-danger">Revoked {{ $order->access_revoked_at->format('d M Y') }}</span>
                        @else
                            <span class="badge badge-light-secondary">No access ({{ \App\Models\Order::STATUSES[$order->status] }})</span>
                        @endif
                    </div>
                    @if (in_array($order->status, \App\Models\Order::ACCESS_STATUSES, true))
                        <form method="POST" action="{{ route('orders.toggle-access', $order) }}" onsubmit="return confirm('Change download access for this order?')">
                            @csrf
                            <button class="btn btn-sm w-100 {{ $order->access_revoked_at ? 'btn-light-success' : 'btn-light-danger' }}">{{ $order->access_revoked_at ? 'Restore access' : 'Revoke access' }}</button>
                        </form>
                    @endif
                    @if ($order->grantsAccess())
                        <form method="POST" action="{{ route('orders.resend-confirmation', $order) }}">
                            @csrf
                            <button class="btn btn-sm btn-light-primary w-100">Resend purchase confirmation</button>
                        </form>
                        @if ($order->confirmation_sent_at)<div class="text-muted fs-8">Last confirmation queued {{ $order->confirmation_sent_at->format('d M Y H:i') }}</div>@endif
                    @endif
                    <div class="text-muted fs-8">Refunds are issued from your Gumroad dashboard. Vita-Origin updates the order automatically when Gumroad notifies it.</div>
                </div>
            </div>
        </div>
    </div>
@endsection
