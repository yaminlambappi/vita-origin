@extends('storefront.layouts.app')

@php
    $discount = $pricing['discount'];
    $individual = $bundle->individualTotalCents();
    $savings = max(0, $individual - $pricing['price_cents']);
@endphp

@section('content')
    @if ($preview)
        <div class="border-b border-amber-200 bg-amber-50 text-amber-900"><div class="container-page flex items-center gap-2 py-2.5 text-sm"><x-storefront.icon name="eye" class="h-4 w-4" /> Preview — this bundle is not published and only visible to signed-in staff.</div></div>
    @endif

    <section class="container-page grid gap-8 pb-14 pt-6 lg:grid-cols-12 lg:gap-10">
        <div class="lg:col-span-7">
            <p class="eyebrow">Bundle · {{ $bundle->products->count() }} products</p>
            <h1 class="display mt-3 text-4xl leading-[1.1] sm:text-5xl">{{ $bundle->name }}</h1>
            @if ($bundle->tagline)
                <p class="lead mt-4">{{ $bundle->tagline }}</p>
            @endif
            @if ($image = $bundle->imageUrl())
                <div class="surface mt-8 p-3"><img src="{{ $image }}" alt="{{ $bundle->name }}" class="aspect-[4/3] w-full rounded-2xl object-cover" width="960" height="720"></div>
            @endif
            @if ($bundle->description)
                <div class="prose-vita-origin mt-8">{{ \App\Support\Markdown::render($bundle->description) }}</div>
            @endif
        </div>

        <div class="lg:col-span-5">
            <div class="surface p-6 sm:p-7 lg:sticky lg:top-24">
                <p class="caption">Bundle price</p>
                <div class="mt-2 flex flex-wrap items-end gap-x-3 gap-y-2">
                    <span class="text-4xl font-semibold tracking-tight text-ink">{{ money($pricing['price_cents']) }}</span>
                    @if ($individual > $pricing['price_cents'])
                        <span class="pb-1 text-lg text-muted-soft line-through">{{ money($individual) }}</span>
                    @endif
                </div>
                @if ($savings > 0)
                    <p class="mt-3 inline-flex items-center gap-1.5 rounded-full bg-brand-50 px-3 py-1 text-sm font-medium text-brand-700"><x-storefront.icon name="sparkles" class="h-4 w-4" /> You save {{ money($savings) }} compared with buying separately{{ $discount ? ' (including ' . $discount->code . ')' : '' }}.</p>
                @endif
                <p class="mt-3 text-xs leading-5 text-muted">{{ $store->tax_note }}</p>

                @if ($checkoutUrl)
                    <a href="{{ $checkoutUrl }}" class="btn-accent btn-lg mt-6 w-full" rel="nofollow">Buy the bundle <x-storefront.icon name="arrow-right" class="h-4 w-4" stroke="2" /></a>
                    <p class="mt-3 flex items-center justify-center gap-1.5 text-xs text-muted"><x-storefront.icon name="lock" class="h-3.5 w-3.5" /> You'll complete payment securely on Gumroad.</p>
                    <details class="group mt-5 rounded-2xl bg-canvas px-4 py-3" @if (request()->filled('code')) open @endif>
                        <summary class="flex cursor-pointer list-none items-center justify-between text-sm font-medium text-ink-soft hover:text-ink">
                            <span class="inline-flex items-center gap-2"><x-storefront.icon name="tag" class="h-4 w-4" /> Have a discount code?</span>
                            <x-storefront.icon name="chevron-down" class="h-4 w-4 transition-transform duration-200 group-open:rotate-180" />
                        </summary>
                        <form method="GET" action="{{ $bundle->url() }}" class="mt-3 flex gap-2">
                            <label for="code" class="sr-only">Discount code</label>
                            <input id="code" name="code" value="{{ request('code') }}" maxlength="50" class="input min-h-[2.5rem] flex-1 uppercase" placeholder="CODE" autocomplete="off" @if ($pricing['error']) aria-invalid="true" @endif>
                            <button class="btn-primary btn-sm h-auto min-h-[2.5rem] px-4">Apply</button>
                        </form>
                        @if ($pricing['error'])
                            <p class="field-error" role="alert"><x-storefront.icon name="alert" class="h-4 w-4" />{{ $pricing['error'] }}</p>
                        @elseif ($discount)
                            <p class="mt-2 flex items-center gap-1.5 text-sm text-emerald-700" role="status"><x-storefront.icon name="check-circle" class="h-4 w-4" />Code applied — the discount carries over to checkout.</p>
                        @endif
                    </details>
                @else
                    <span class="btn btn-lg mt-6 w-full cursor-not-allowed bg-canvas text-muted" aria-disabled="true">Not available for purchase yet</span>
                @endif

                <h2 class="caption mt-8">Included products</h2>
                <ul class="mt-3 space-y-2">
                    @foreach ($bundle->products as $product)
                        <li class="flex items-center justify-between gap-3 rounded-xl bg-canvas px-4 py-3 text-sm">
                            <a href="{{ $product->url() }}" class="flex min-w-0 items-center gap-2.5 font-medium text-ink hover:text-brand-700">
                                <x-storefront.icon name="check" class="h-4 w-4 shrink-0 text-brand-600" stroke="2" />
                                <span class="truncate">{{ $product->name }}</span>
                            </a>
                            <span class="shrink-0 text-muted">{{ $product->formattedPrice() }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>
    </section>

    @if ($bundle->products->isNotEmpty())
        <section class="section border-t border-line/80 bg-white/50">
            <div class="container-page">
                @include('storefront.partials.section-heading', ['eyebrow' => 'Inside', 'title' => 'What’s in the bundle'])
                <div class="mt-10 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($bundle->products as $product)
                        <x-storefront.product-card :product="$product" />
                    @endforeach
                </div>
            </div>
        </section>
    @endif
@endsection
