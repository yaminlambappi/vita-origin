@extends('storefront.layouts.app', ['private' => true])

@php
    $grouped = $product->assets->groupBy(fn ($asset) => $asset->version?->version ?? 'Files');
@endphp

@section('content')
    <section class="border-b border-line/80">
        <div class="container-page pb-10 pt-8">
            <a href="{{ route('storefront.account.library') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-muted hover:text-ink"><x-storefront.icon name="arrow-left" class="h-4 w-4" /> Your library</a>
            <h1 class="display mt-6 text-4xl leading-tight sm:text-5xl">{{ $product->name }}</h1>
            @if ($product->current_version)
                <p class="mt-3 text-muted">Current version {{ $product->current_version }}</p>
            @endif
            <div class="mt-6 flex flex-wrap gap-3">
                @if ($product->documentation_url)
                    <a href="{{ $product->documentation_url }}" target="_blank" rel="noopener" class="btn-secondary"><x-storefront.icon name="book" class="h-4 w-4" /> Documentation</a>
                @endif
                <a href="{{ $product->url() }}" class="btn-ghost">Product page</a>
            </div>
        </div>
    </section>

    <div class="container-page grid gap-10 py-10 lg:grid-cols-12">
        <div class="min-w-0 lg:col-span-8">
            <h2 class="text-lg font-semibold">Downloads</h2>
            @forelse ($grouped as $group => $assets)
                <div class="mt-5">
                    @if ($grouped->count() > 1 || $group !== 'Files')
                        <h3 class="caption mb-3">{{ $group === 'Files' ? 'Other files' : 'Version ' . $group }}</h3>
                    @endif
                    <ul class="space-y-3">
                        @foreach ($assets as $asset)
                            <li class="surface flex flex-wrap items-center gap-4 p-3 pr-4 sm:flex-nowrap">
                                <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-700"><x-storefront.icon :name="$asset->type === 'package' ? 'cube' : 'document'" class="h-6 w-6" /></span>
                                <div class="min-w-0 flex-1">
                                    <p class="truncate font-semibold text-ink">{{ $asset->title }}</p>
                                    <p class="truncate text-sm text-muted">{{ $asset->typeLabel() }} · {{ $asset->humanSize() }} · {{ $asset->original_name }}</p>
                                </div>
                                <a href="{{ route('storefront.account.download', $asset) }}" class="btn-accent w-full sm:w-auto" rel="nofollow"><x-storefront.icon name="download" class="h-4 w-4" /> Download</a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @empty
                <x-storefront.empty-state class="mt-5" icon="download" title="Delivered through Gumroad" body="Files for this product are delivered through your Gumroad receipt." />
            @endforelse

            @if ($product->installation_instructions)
                <h2 class="mt-14 text-lg font-semibold">Installation</h2>
                <div class="prose-vita-origin surface-flat mt-5 p-6 sm:p-8">{{ \App\Support\Markdown::render($product->installation_instructions) }}</div>
            @endif

            @if ($product->versions->isNotEmpty())
                <h2 class="mt-14 text-lg font-semibold">Changelog</h2>
                <ol class="surface-flat mt-5 space-y-6 p-6">
                    @foreach ($product->versions as $version)
                        <li class="relative pl-6">
                            <span class="absolute left-0 top-1.5 h-2.5 w-2.5 rounded-full {{ $loop->first ? 'bg-brand-500 ring-4 ring-brand-100' : 'bg-line-strong' }}" aria-hidden="true"></span>
                            <p class="text-sm font-semibold text-ink">Version {{ $version->version }} <span class="font-normal text-muted">· {{ $version->released_at?->format('j M Y') }}</span></p>
                            @if ($version->release_notes)
                                <div class="prose-vita-origin mt-2 text-sm">{{ \App\Support\Markdown::render($version->release_notes) }}</div>
                            @endif
                        </li>
                    @endforeach
                </ol>
            @endif
        </div>

        <aside class="space-y-4 lg:col-span-4">
            @if ($licenseKeys->isNotEmpty())
                <div class="surface p-6">
                    <h2 class="flex items-center gap-2 font-semibold"><x-storefront.icon name="key" class="h-[1.125rem] w-[1.125rem] text-brand-600" /> License {{ \Illuminate\Support\Str::plural('key', $licenseKeys->count()) }}</h2>
                    @foreach ($licenseKeys as $key)
                        <div class="mt-4 flex items-center gap-2">
                            <code class="min-w-0 flex-1 truncate rounded-xl bg-canvas px-3 py-2.5 font-mono text-xs text-ink">{{ $key }}</code>
                            <button type="button" class="btn-secondary btn-sm" data-copy="{{ $key }}" aria-label="Copy license key">Copy</button>
                        </div>
                    @endforeach
                </div>
            @endif
            <div class="surface-flat p-6">
                <h2 class="font-semibold">License</h2>
                <p class="mt-2 text-sm text-muted">{{ $product->license_name ?: 'See the product page for license details.' }}</p>
                @if (in_array('licensing', $publishedPages, true))
                    <a href="{{ url('/licensing') }}" class="link mt-3 inline-block text-sm">Licensing terms</a>
                @endif
            </div>
            <div class="surface-flat p-6">
                <h2 class="font-semibold">Need help?</h2>
                <p class="mt-2 text-sm text-muted">Contact support with your order reference and the version you're using.</p>
                <a href="{{ route('storefront.contact', ['type' => 'support']) }}" class="btn-secondary mt-5 w-full">Contact support</a>
            </div>
        </aside>
    </div>
@endsection
