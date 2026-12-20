@extends('storefront.layouts.app', ['private' => true])

@section('content')
    <section class="border-b border-line/80">
        <div class="container-page flex flex-col gap-6 pb-10 pt-10 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="caption">Signed in as {{ $customer->email }}</p>
                <h1 class="display mt-3 text-4xl leading-tight sm:text-5xl">Your library</h1>
            </div>
            <form method="POST" action="{{ route('storefront.account.logout') }}">
                @csrf
                <button class="btn-secondary">Sign out</button>
            </form>
        </div>
    </section>

    <div class="container-page grid gap-10 py-10 lg:grid-cols-12">
        <div class="lg:col-span-7">
            <h2 class="text-lg font-semibold">Products</h2>
            @if ($products->isNotEmpty())
                <div class="mt-5 space-y-3">
                    @foreach ($products as $product)
                        <x-storefront.product-row :product="$product" :href="route('storefront.account.product', $product->slug)"
                            :meta="$product->assets->count() . ' ' . \Illuminate\Support\Str::plural('file', $product->assets->count()) . ($product->current_version ? ' · v' . $product->current_version : '')"
                            action="download" :show-price="false" />
                    @endforeach
                </div>
            @else
                <x-storefront.empty-state class="mt-5" icon="download" title="No products in your library yet"
                    body="If you've just purchased, your library updates as soon as Gumroad confirms the payment. Your Gumroad receipt always contains your download link." />
            @endif
        </div>

        <div class="lg:col-span-5">
            <h2 class="text-lg font-semibold">Order history</h2>
            <div class="surface mt-5 divide-y divide-line-soft">
                @forelse ($orders as $order)
                    <div class="flex items-center justify-between gap-4 p-4 sm:px-5">
                        <div class="min-w-0">
                            <p class="truncate text-sm font-semibold text-ink">{{ $order->product_name }}</p>
                            <p class="mt-0.5 text-xs text-muted">{{ $order->reference }} · {{ $order->purchased_at->format('j M Y') }}</p>
                        </div>
                        <div class="shrink-0 text-right">
                            <p class="text-sm font-semibold text-ink">{{ $order->formattedAmount() }}</p>
                            @php($label = \App\Models\Order::STATUSES[$order->status] ?? $order->status)
                            <span @class(['badge mt-1', 'bg-emerald-50 text-emerald-700' => $order->grantsAccess(), 'bg-canvas text-muted' => ! $order->grantsAccess()])>{{ $order->access_revoked_at ? 'Access revoked' : $label }}</span>
                        </div>
                    </div>
                @empty
                    <p class="p-6 text-center text-sm text-muted">No orders yet.</p>
                @endforelse
            </div>
            <p class="mt-4 text-sm text-muted">Need help with an order? <a href="{{ route('storefront.contact', ['type' => 'support']) }}" class="link">Contact support</a> and include the order reference.</p>
        </div>
    </div>
@endsection
