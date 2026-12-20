@extends('layouts.base')
@section('title', 'Gumroad')

@php
    $breadcrumb = [['title' => 'Sales'], ['title' => 'Gumroad integration']];
    $options = collect($gumroadProducts);
@endphp

@section('content')
    <x-alert />

    <div class="row g-5 mb-5">
        <div class="col-xl-7">
            <div class="card h-100">
                <div class="card-header"><h3 class="card-title">Connection</h3></div>
                <div class="card-body">
                    @foreach ([
                        'GUMROAD_WEBHOOK_TOKEN' => [$config['webhook_token'], 'Secret path segment of the webhook URL. Required to receive purchases.'],
                        'GUMROAD_ACCESS_TOKEN' => [$config['access_token'], 'Reads each sale back from the Gumroad API before it is trusted (recommended), enables hourly reconciliation and the product list below.'],
                        'GUMROAD_SIGNING_SECRET' => [$config['signing_secret'], 'Verifies the X-Gumroad-Signature header on pings. Enable signing in Gumroad → Settings → Advanced.'],
                        'GUMROAD_SELLER_ID' => [filled($config['seller_id']), 'Rejects pings for any other Gumroad account.'],
                    ] as $key => [$ok, $help])
                        <div class="d-flex align-items-start py-2">
                            <i class="{{ $ok ? 'fa-solid fa-circle-check text-success' : 'fa-solid fa-circle-xmark text-danger' }} fs-2 me-3" aria-hidden="true"></i>
                            <div><code>{{ $key }}</code> <span class="text-muted">{{ $ok ? 'configured' : 'not set' }}</span><div class="text-muted fs-7">{{ $help }}</div></div>
                        </div>
                    @endforeach
                    <div class="text-muted fs-7 mt-3">Secrets are read from the server environment (.env) and are never stored in the database or shown here.</div>
                    @if ($config['access_token'])
                        <form method="POST" action="{{ route('gumroad.test') }}" class="mt-4">@csrf<button class="btn btn-sm btn-light-primary">Test API connection</button></form>
                    @endif
                    @if ($apiError)
                        <div class="alert alert-danger mt-4 mb-0">{{ $apiError }}</div>
                    @endif
                </div>
            </div>
        </div>
        <div class="col-xl-5">
            <div class="card h-100">
                <div class="card-header"><h3 class="card-title">Set up in Gumroad</h3></div>
                <div class="card-body">
                    @if ($webhookUrl)
                        <label class="form-label" for="webhook_url">Ping / webhook URL</label>
                        <div class="input-group mb-4">
                            <input type="text" readonly class="form-control form-control-sm font-monospace" id="webhook_url" value="{{ $webhookUrl }}">
                            <button type="button" class="btn btn-sm btn-light" onclick="navigator.clipboard.writeText(document.getElementById('webhook_url').value); this.textContent = 'Copied';">Copy</button>
                        </div>
                    @else
                        <div class="alert alert-warning">Set <code>GUMROAD_WEBHOOK_TOKEN</code> to a long random value to generate your webhook URL.</div>
                    @endif
                    <ol class="ps-4 mb-0 fs-7">
                        <li class="mb-2">Gumroad → Settings → Advanced: paste the URL above into <strong>Ping endpoint</strong> and enable ping signing.</li>
                        <li class="mb-2">Subscribe the same URL to the <code>refund</code>, <code>dispute</code> and <code>dispute_won</code> resources (API: <code>PUT /v2/resource_subscriptions</code>) so refunds sync automatically.</li>
                        <li class="mb-2">Map each Vita-Origin product and bundle to its Gumroad product below.</li>
                        <li>Use “Send test ping” in Gumroad and check <a href="{{ route('webhook-events.index') }}">webhook events</a>.</li>
                    </ol>
                    @if ($unmappedOrders)
                        <div class="alert alert-danger mt-4 mb-0">{{ $unmappedOrders }} order(s) are waiting for a product mapping. Saving the mapping links them automatically.</div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <form method="POST" action="{{ route('gumroad.mapping') }}">
        @csrf
        @method('PUT')
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Product mapping</h3>
                <div class="card-toolbar"><button class="btn btn-sm btn-primary">Save mapping</button></div>
            </div>
            <div class="card-body">
                @if ($options->isNotEmpty())
                    <datalist id="gumroad_ids">
                        @foreach ($options as $option)<option value="{{ $option['id'] }}">{{ $option['name'] }}</option>@endforeach
                    </datalist>
                    <datalist id="gumroad_urls">
                        @foreach ($options as $option)@if ($option['url'])<option value="{{ $option['url'] }}">{{ $option['name'] }}</option>@endif @endforeach
                    </datalist>
                    <p class="text-muted fs-7">Suggestions are loaded from your Gumroad account ({{ $options->count() }} products).</p>
                @else
                    <p class="text-muted fs-7">Find the product ID in Gumroad's product editor URL or via the API, and the URL on the product's share link.</p>
                @endif
                <div class="table-responsive">
                    <table class="table table-row-dashed align-middle gs-0 gy-3">
                        <thead><tr class="text-muted fw-semibold"><th style="width: 28%">Vita-Origin item</th><th>Gumroad product ID</th><th>Gumroad product URL</th></tr></thead>
                        <tbody>
                            @foreach (['products' => $products, 'bundles' => $bundles] as $key => $items)
                                @foreach ($items as $item)
                                    <tr>
                                        <td>
                                            <div class="fw-bold">{{ $item->name }}</div>
                                            <div class="fs-8 text-muted">{{ $key === 'bundles' ? 'Bundle' : 'Product' }} · {{ ucfirst($item->status) }}</div>
                                        </td>
                                        <td><input type="text" name="{{ $key }}[{{ $item->id }}][gumroad_product_id]" value="{{ old("{$key}.{$item->id}.gumroad_product_id", $item->gumroad_product_id) }}" class="form-control form-control-sm font-monospace" list="gumroad_ids" maxlength="100" aria-label="Gumroad product ID for {{ $item->name }}"></td>
                                        <td>
                                            <input type="url" name="{{ $key }}[{{ $item->id }}][gumroad_url]" value="{{ old("{$key}.{$item->id}.gumroad_url", $item->gumroad_url) }}" class="form-control form-control-sm" list="gumroad_urls" placeholder="https://yourname.gumroad.com/l/…" aria-label="Gumroad URL for {{ $item->name }}">
                                            @include('admin.partials.field-error', ['name' => "{$key}.{$item->id}.gumroad_url"])
                                        </td>
                                    </tr>
                                @endforeach
                            @endforeach
                            @if ($products->isEmpty() && $bundles->isEmpty())
                                <tr><td colspan="3" class="text-center text-muted py-6">Create products first.</td></tr>
                            @endif
                        </tbody>
                    </table>
                </div>
                @include('admin.partials.field-error', ['name' => 'products'])
            </div>
        </div>
    </form>
@endsection
