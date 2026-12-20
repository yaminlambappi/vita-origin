@extends('storefront.layouts.app')

@use('App\Support\Markdown')

@php
    $discount = $pricing['discount'];
    $hasDetails = ! empty($product->features) || ! empty($product->benefits) || ! empty($product->use_cases);
    $sections = array_filter([
        'overview' => filled($product->description) ? 'Overview' : null,
        'features' => $hasDetails ? 'Features' : null,
        'included' => ! empty($product->deliverables) ? 'What\'s included' : null,
        'technical' => (! empty($product->requirements) || ! empty($product->technologies) || $product->versions->isNotEmpty()) ? 'Technical details' : null,
        'installation' => filled($product->installation_instructions) ? 'Installation' : null,
        'license' => 'License',
        'faq' => ! empty($product->faqs) ? 'FAQ' : null,
        'support' => 'Refunds & support',
    ]);
    $mainImage = $cover ?? $gallery->first();
    $images = collect([$cover])->filter()->merge($gallery);
    $latestVersion = $product->versions->first();
    $facts = array_filter([
        $product->current_version ? ['refresh', 'Version', $product->current_version] : null,
        $latestVersion?->released_at ? ['calendar', 'Last updated', $latestVersion->released_at->format('j M Y')] : null,
        ! empty($product->deliverables) ? ['cube', 'Includes', count($product->deliverables) . ' ' . \Illuminate\Support\Str::plural('item', count($product->deliverables))] : null,
        $product->license_name ? ['document', 'License', $product->license_name] : null,
    ]);
@endphp

@section('content')
    @if ($preview)
        <div class="border-b border-amber-200 bg-amber-50 text-amber-900">
            <div class="container-page flex items-center gap-2 py-2.5 text-sm"><x-storefront.icon name="eye" class="h-4 w-4" /> Preview — this product is <strong>{{ \App\Models\Product::statuses()[$product->status] ?? $product->status }}</strong> and only visible to signed-in staff.</div>
        </div>
    @endif

    <section class="container-page grid gap-8 pb-14 pt-6 lg:grid-cols-12 lg:gap-10">
        {{-- Gallery --}}
        <div class="lg:col-span-7" data-gallery>
            <div class="surface p-3">
                @if ($mainImage)
                    <button type="button" class="media-frame group block w-full cursor-zoom-in" aria-label="Enlarge image">
                        <img data-gallery-main src="{{ $mainImage->hasGeneratedConversion('large') ? $mainImage->getUrl('large') : $mainImage->getUrl() }}" data-full="{{ $mainImage->getUrl() }}" alt="{{ $product->name }} — preview" class="aspect-[4/3] w-full object-cover" width="1920" height="1440" fetchpriority="high">
                        <span class="absolute bottom-3 right-3 flex h-9 w-9 items-center justify-center rounded-full bg-white/90 text-ink opacity-0 shadow-soft transition group-hover:opacity-100 group-focus-visible:opacity-100" aria-hidden="true"><x-storefront.icon name="plus" class="h-4 w-4" stroke="2" /></span>
                    </button>
                    @if ($images->count() > 1)
                        <div class="mt-3 grid grid-cols-4 gap-2.5 sm:grid-cols-6">
                            @foreach ($images as $image)
                                <button type="button" data-gallery-thumb aria-current="{{ $loop->first ? 'true' : 'false' }}" aria-label="Show image {{ $loop->iteration }}"
                                    data-src="{{ $image->hasGeneratedConversion('large') ? $image->getUrl('large') : $image->getUrl() }}"
                                    data-full="{{ $image->getUrl() }}" data-alt="{{ $image->name }}"
                                    class="overflow-hidden rounded-xl bg-canvas ring-1 ring-line transition hover:ring-line-strong aria-[current=true]:ring-2 aria-[current=true]:ring-brand-500">
                                    <img src="{{ $image->hasGeneratedConversion('thumb') ? $image->getUrl('thumb') : $image->getUrl() }}" alt="" class="aspect-[4/3] w-full object-cover" loading="lazy" width="480" height="360">
                                </button>
                            @endforeach
                        </div>
                    @endif
                    <dialog data-lightbox class="w-full max-w-6xl bg-transparent p-4 backdrop:bg-ink/80 backdrop:backdrop-blur-sm">
                        <img src="" alt="" class="mx-auto max-h-[85vh] w-auto rounded-2xl">
                        <button type="button" data-lightbox-close class="btn-icon absolute right-6 top-6 bg-white text-ink shadow-card" aria-label="Close"><x-storefront.icon name="x" class="h-5 w-5" stroke="2" /></button>
                    </dialog>
                @else
                    <div class="media-frame flex aspect-[4/3] items-center justify-center">
                        <span class="display text-8xl text-brand-700/25">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($product->name, 0, 1)) }}</span>
                    </div>
                @endif
            </div>

            @if ($facts)
                <dl class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-4">
                    @foreach ($facts as [$icon, $label, $value])
                        <div class="surface-flat flex flex-col gap-1 p-4">
                            <dt class="flex items-center gap-1.5 text-xs text-muted"><x-storefront.icon :name="$icon" class="h-3.5 w-3.5" /> {{ $label }}</dt>
                            <dd class="truncate text-sm font-semibold text-ink" title="{{ $value }}">{{ $value }}</dd>
                        </div>
                    @endforeach
                </dl>
            @endif
        </div>

        {{-- Purchase card --}}
        <div class="lg:col-span-5">
            <div class="surface p-6 sm:p-7 lg:sticky lg:top-24">
                @if ($product->categories->isNotEmpty())
                    <div class="flex flex-wrap gap-1.5">
                        @foreach ($product->categories as $category)
                            <a href="{{ $category->url() }}" class="caption rounded-full bg-canvas px-2.5 py-1 transition hover:bg-canvas-deep hover:text-ink">{{ $category->name }}</a>
                        @endforeach
                    </div>
                @endif
                <h1 class="display mt-4 text-[2rem] leading-[1.12] sm:text-[2.5rem]">{{ $product->name }}</h1>
                @if ($product->tagline)
                    <p class="mt-3 text-[16px] leading-7 text-muted">{{ $product->tagline }}</p>
                @endif

                <div class="mt-6 flex flex-wrap items-end gap-x-3 gap-y-2 border-t border-line-soft pt-6">
                    <span class="text-4xl font-semibold tracking-tight text-ink">{{ money($pricing['price_cents']) }}</span>
                    @if ($pricing['price_cents'] < $product->price_cents)
                        <span class="pb-1 text-lg text-muted-soft line-through">{{ $product->formattedRegularPrice() }}</span>
                    @endif
                    @if ($discount)
                        <span class="badge mb-1.5 bg-brand-50 text-brand-700 ring-1 ring-brand-100">{{ $discount->code }} · {{ $discount->label() }}</span>
                    @elseif ($product->isOnSale())
                        <span class="badge mb-1.5 bg-brand-50 text-brand-700 ring-1 ring-brand-100">Sale{{ $product->sale_ends_at ? ' ends ' . $product->sale_ends_at->format('j M') : '' }}</span>
                    @endif
                </div>
                <p class="mt-2 text-xs leading-5 text-muted">{{ $store->tax_note }}</p>

                @if ($checkoutUrl)
                    <a href="{{ $checkoutUrl }}" class="btn-accent btn-lg mt-6 w-full" rel="nofollow">
                        Buy now
                        <x-storefront.icon name="arrow-right" class="h-4 w-4" stroke="2" />
                    </a>
                    <p class="mt-3 flex items-center justify-center gap-1.5 text-xs text-muted"><x-storefront.icon name="lock" class="h-3.5 w-3.5" /> You'll complete payment securely on Gumroad.</p>
                @else
                    <span class="btn btn-lg mt-6 w-full cursor-not-allowed bg-canvas text-muted" aria-disabled="true">Not available for purchase yet</span>
                @endif

                @if ($product->preview_url || $product->documentation_url)
                    <div class="mt-4 grid gap-3 {{ $product->preview_url && $product->documentation_url ? 'grid-cols-2' : '' }}">
                        @if ($product->preview_url)
                            <a href="{{ $product->preview_url }}" target="_blank" rel="noopener nofollow" class="btn-secondary"><x-storefront.icon name="eye" class="h-4 w-4" /> Live preview</a>
                        @endif
                        @if ($product->documentation_url)
                            <a href="{{ $product->documentation_url }}" target="_blank" rel="noopener" class="btn-secondary"><x-storefront.icon name="book" class="h-4 w-4" /> Documentation</a>
                        @endif
                    </div>
                @endif

                @if ($checkoutUrl)
                    <details class="group mt-5 rounded-2xl bg-canvas px-4 py-3" @if (request()->filled('code')) open @endif>
                        <summary class="flex cursor-pointer list-none items-center justify-between text-sm font-medium text-ink-soft hover:text-ink">
                            <span class="inline-flex items-center gap-2"><x-storefront.icon name="tag" class="h-4 w-4" /> Have a discount code?</span>
                            <x-storefront.icon name="chevron-down" class="h-4 w-4 transition-transform duration-200 group-open:rotate-180" />
                        </summary>
                        <form method="GET" action="{{ $product->url() }}" class="mt-3 flex gap-2">
                            <label for="code" class="sr-only">Discount code</label>
                            <input id="code" name="code" value="{{ request('code') }}" maxlength="50" class="input min-h-[2.5rem] flex-1 uppercase" placeholder="CODE" autocomplete="off" @if ($pricing['error']) aria-invalid="true" aria-describedby="code-feedback" @endif>
                            <button class="btn-primary btn-sm h-auto min-h-[2.5rem] px-4">Apply</button>
                        </form>
                        @if ($pricing['error'])
                            <p id="code-feedback" class="field-error" role="alert"><x-storefront.icon name="alert" class="h-4 w-4" />{{ $pricing['error'] }}</p>
                        @elseif ($discount)
                            <p class="mt-2 flex items-center gap-1.5 text-sm text-emerald-700" role="status"><x-storefront.icon name="check-circle" class="h-4 w-4" />Code applied — the discount carries over to checkout.</p>
                        @endif
                    </details>
                @endif

                <ul class="mt-6 space-y-3 border-t border-line-soft pt-6 text-sm text-ink-soft">
                    <li class="flex gap-3"><x-storefront.icon name="bolt" class="h-[1.125rem] w-[1.125rem] shrink-0 text-brand-600" />Instant download after payment</li>
                    @if ($product->license_name)
                        <li class="flex gap-3"><x-storefront.icon name="document" class="h-[1.125rem] w-[1.125rem] shrink-0 text-brand-600" /><span>{{ $product->license_name }} — <a href="#license" class="link">details</a></span></li>
                    @endif
                    <li class="flex gap-3"><x-storefront.icon name="chat" class="h-[1.125rem] w-[1.125rem] shrink-0 text-brand-600" /><span>Questions? <a href="{{ route('storefront.contact', ['type' => 'sales']) }}" class="link">Ask before you buy</a></span></li>
                </ul>
            </div>
        </div>
    </section>

    {{-- Section navigation --}}
    @if (count($sections) > 2)
        <nav class="sticky top-[4.25rem] z-30 border-y border-line/70 bg-canvas/90 backdrop-blur-md" aria-label="Product sections">
            <div class="container-page flex gap-1 overflow-x-auto py-2.5">
                @foreach ($sections as $id => $label)
                    <a href="#{{ $id }}" class="shrink-0 rounded-full px-4 py-2 text-sm font-medium text-ink-soft transition hover:bg-white hover:text-ink">{{ $label }}</a>
                @endforeach
            </div>
        </nav>
    @endif

    <div class="container-page grid gap-12 py-14 lg:grid-cols-12 lg:gap-14">
        <div class="min-w-0 space-y-16 lg:col-span-8">
            @if (isset($sections['overview']))
                <section id="overview" class="scroll-mt-36">
                    <h2 class="section-title">Overview</h2>
                    <div class="prose-vita-origin mt-6">{{ Markdown::render($product->description) }}</div>
                </section>
            @endif

            @if (isset($sections['features']))
                <section id="features" class="scroll-mt-36 space-y-10">
                    @if (! empty($product->features))
                        <div>
                            <h2 class="section-title">Features</h2>
                            <x-storefront.check-list :items="$product->features" :columns="2" class="mt-6" />
                        </div>
                    @endif
                    @if (! empty($product->benefits) || ! empty($product->use_cases))
                        <div class="grid gap-6 {{ ! empty($product->benefits) && ! empty($product->use_cases) ? 'md:grid-cols-2' : '' }}">
                            @foreach (['benefits' => 'Benefits', 'use_cases' => 'Use cases'] as $field => $label)
                                @if (! empty($product->{$field}))
                                    <div class="surface-flat p-6">
                                        <h3 class="text-lg font-semibold">{{ $label }}</h3>
                                        <ul class="mt-4 space-y-3">
                                            @foreach ($product->{$field} as $item)
                                                <li class="flex gap-3 text-[15px] leading-6 text-ink-soft"><x-storefront.icon name="check" class="mt-1 h-4 w-4 shrink-0 text-brand-600" stroke="2" />{{ $item }}</li>
                                            @endforeach
                                        </ul>
                                    </div>
                                @endif
                            @endforeach
                        </div>
                    @endif
                </section>
            @endif

            @if (isset($sections['included']))
                <section id="included" class="scroll-mt-36">
                    <h2 class="section-title">What's included</h2>
                    <x-storefront.check-list :items="$product->deliverables" :columns="2" class="mt-6" />
                </section>
            @endif

            @if (isset($sections['technical']))
                <section id="technical" class="scroll-mt-36">
                    <h2 class="section-title">Technical details</h2>
                    <dl class="surface-flat mt-6 divide-y divide-line-soft">
                        @if (! empty($product->technologies))
                            <div class="grid gap-2 p-5 sm:grid-cols-3"><dt class="text-sm font-medium text-ink">Technologies</dt><dd class="flex flex-wrap gap-1.5 sm:col-span-2">@foreach ($product->technologies as $tech)<span class="tag">{{ $tech }}</span>@endforeach</dd></div>
                        @endif
                        @if (! empty($product->requirements))
                            <div class="grid gap-2 p-5 sm:grid-cols-3"><dt class="text-sm font-medium text-ink">Requirements</dt><dd class="sm:col-span-2"><ul class="space-y-1.5 text-sm text-ink-soft">@foreach ($product->requirements as $requirement)<li>{{ $requirement }}</li>@endforeach</ul></dd></div>
                        @endif
                        @if ($product->current_version)
                            <div class="grid gap-2 p-5 sm:grid-cols-3"><dt class="text-sm font-medium text-ink">Current version</dt><dd class="text-sm text-ink-soft sm:col-span-2">{{ $product->current_version }}</dd></div>
                        @endif
                        @if ($product->tags->isNotEmpty())
                            <div class="grid gap-2 p-5 sm:grid-cols-3"><dt class="text-sm font-medium text-ink">Tags</dt><dd class="flex flex-wrap gap-1.5 sm:col-span-2">@foreach ($product->tags as $tag)<a href="{{ $tag->url() }}" class="tag transition hover:bg-canvas-deep hover:text-ink">{{ $tag->name }}</a>@endforeach</dd></div>
                        @endif
                    </dl>

                    @if ($product->versions->isNotEmpty())
                        <h3 class="mt-10 text-lg font-semibold">Changelog</h3>
                        <ol class="surface-flat mt-4 space-y-6 p-6">
                            @foreach ($product->versions as $version)
                                <li class="relative pl-6">
                                    <span class="absolute left-0 top-1.5 h-2.5 w-2.5 rounded-full {{ $loop->first ? 'bg-brand-500 ring-4 ring-brand-100' : 'bg-line-strong' }}" aria-hidden="true"></span>
                                    <p class="text-sm font-semibold text-ink">Version {{ $version->version }} <span class="font-normal text-muted">· {{ $version->released_at?->format('j M Y') }}</span></p>
                                    @if ($version->release_notes)
                                        <div class="prose-vita-origin mt-2 text-sm">{{ Markdown::render($version->release_notes) }}</div>
                                    @endif
                                </li>
                            @endforeach
                        </ol>
                    @endif
                </section>
            @endif

            @if (isset($sections['installation']))
                <section id="installation" class="scroll-mt-36">
                    <h2 class="section-title">Installation</h2>
                    <div class="prose-vita-origin surface-flat mt-6 p-6 sm:p-8">{{ Markdown::render($product->installation_instructions) }}</div>
                </section>
            @endif

            <section id="license" class="scroll-mt-36">
                <h2 class="section-title">License</h2>
                <div class="surface-flat mt-6 flex gap-4 p-6">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-700"><x-storefront.icon name="document" class="h-5 w-5" /></span>
                    <div>
                        <p class="font-semibold text-ink">{{ $product->license_name ?: 'Standard license' }}</p>
                        @if ($product->license_summary)
                            <div class="prose-vita-origin mt-2">{{ Markdown::render($product->license_summary) }}</div>
                        @endif
                        @if (in_array('licensing', $publishedPages, true))
                            <p class="mt-3 text-sm text-muted">The full terms are in our <a href="{{ url('/licensing') }}" class="link">licensing &amp; usage terms</a>.</p>
                        @endif
                    </div>
                </div>
            </section>

            @if (isset($sections['faq']))
                <section id="faq" class="scroll-mt-36">
                    <h2 class="section-title">Frequently asked questions</h2>
                    <div class="surface-flat mt-6 divide-y divide-line-soft">
                        @foreach ($product->faqs as $faq)
                            <details class="group px-6 py-5">
                                <summary class="flex cursor-pointer list-none items-center justify-between gap-4 font-medium text-ink">
                                    {{ $faq['question'] }}
                                    <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-canvas text-ink-soft transition group-open:rotate-180 group-open:bg-brand-50 group-open:text-brand-700"><x-storefront.icon name="chevron-down" class="h-4 w-4" stroke="2" /></span>
                                </summary>
                                <div class="prose-vita-origin mt-3 pr-10">{{ Markdown::render($faq['answer']) }}</div>
                            </details>
                        @endforeach
                    </div>
                </section>
            @endif

            <section id="support" class="scroll-mt-36">
                <h2 class="section-title">Refunds &amp; support</h2>
                <div class="mt-6 grid gap-4 sm:grid-cols-2">
                    <div class="surface-flat p-6">
                        <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-brand-50 text-brand-700"><x-storefront.icon name="chat" class="h-5 w-5" /></span>
                        <h3 class="mt-4 font-semibold">Support</h3>
                        <p class="mt-2 text-sm leading-6 text-muted">Help with installation and documented usage{{ $store->support_response_time ? ', usually ' . $store->support_response_time : '' }}. <a href="{{ in_array('support', $publishedPages, true) ? url('/support') : route('storefront.contact', ['type' => 'support']) }}" class="link">Support details</a></p>
                    </div>
                    <div class="surface-flat p-6">
                        <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-brand-50 text-brand-700"><x-storefront.icon name="shield" class="h-5 w-5" /></span>
                        <h3 class="mt-4 font-semibold">Refunds</h3>
                        <p class="mt-2 text-sm leading-6 text-muted">
                            Files are delivered instantly through Gumroad after payment.
                            @if (in_array('refund-policy', $publishedPages, true))
                                Read our <a href="{{ url('/refund-policy') }}" class="link">refund policy</a>@if (in_array('delivery-policy', $publishedPages, true)) and <a href="{{ url('/delivery-policy') }}" class="link">delivery policy</a>@endif before purchasing.
                            @else
                                Questions before buying? <a href="{{ route('storefront.contact', ['type' => 'sales']) }}" class="link">Ask us</a>.
                            @endif
                        </p>
                    </div>
                </div>
                @if ($product->support_info)
                    <div class="prose-vita-origin mt-6">{{ Markdown::render($product->support_info) }}</div>
                @endif
            </section>
        </div>

        <aside class="lg:col-span-4">
            <div class="space-y-6 lg:sticky lg:top-36">
                @if ($product->bundles->isNotEmpty())
                    <div>
                        <h2 class="caption mb-3">Save with a bundle</h2>
                        <div class="space-y-4">
                            @foreach ($product->bundles as $bundle)
                                <x-storefront.bundle-card :bundle="$bundle" :compact="true" />
                            @endforeach
                        </div>
                    </div>
                @endif
                <div class="surface-flat p-6">
                    <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-canvas text-ink"><x-storefront.icon name="chat" class="h-5 w-5" /></span>
                    <h2 class="mt-4 font-semibold text-ink">Not sure it’s the right fit?</h2>
                    <p class="mt-2 text-sm leading-6 text-muted">Tell us what you’re building and we’ll point you to the right product.</p>
                    <a href="{{ route('storefront.contact', ['type' => 'sales']) }}" class="btn-secondary btn-sm mt-5">Ask a question</a>
                </div>
            </div>
        </aside>
    </div>

    @if ($product->related->isNotEmpty())
        <section class="section border-t border-line/80 bg-white/50">
            <div class="container-page">
                @include('storefront.partials.section-heading', ['eyebrow' => 'Related', 'title' => 'Related products', 'link' => route('storefront.products.index'), 'linkLabel' => 'Browse all'])
                <div class="mt-10 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($product->related->take(3) as $related)
                        <x-storefront.product-card :product="$related" />
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- Mobile purchase bar --}}
    @if ($checkoutUrl)
        <div class="sticky bottom-0 z-30 border-t border-line/70 bg-white/95 px-4 pb-[max(0.75rem,env(safe-area-inset-bottom))] pt-3 backdrop-blur-md lg:hidden">
            <div class="flex items-center gap-3">
                <div class="min-w-0 flex-1">
                    <p class="truncate text-sm font-semibold text-ink">{{ $product->name }}</p>
                    <p class="text-sm text-muted">{{ money($pricing['price_cents']) }}</p>
                </div>
                <a href="{{ $checkoutUrl }}" class="btn-accent shrink-0" rel="nofollow">Buy now</a>
            </div>
        </div>
    @endif
@endsection
