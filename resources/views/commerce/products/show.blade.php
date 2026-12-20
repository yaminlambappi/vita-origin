@extends('layouts.base')
@section('title', $product->name)

@php
    $breadcrumb = [
        ['title' => 'Catalog'],
        ['title' => 'Products', 'url' => route('products.index')],
        ['title' => $product->name],
    ];
    $gallery = $product->getMedia('gallery');
@endphp

@section('actions')
    <div class="d-flex gap-2">
        @if ($product->isPublished())
            <a href="{{ $product->url() }}" target="_blank" rel="noopener" class="btn btn-sm btn-light">View on store</a>
        @endif
        <a href="{{ route('products.edit', $product) }}" class="btn btn-sm btn-primary">Edit content</a>
    </div>
@endsection

@section('content')
    <x-alert />

    <div class="card mb-5">
        <div class="card-body d-flex flex-wrap align-items-center gap-5">
            @if ($cover = $product->coverUrl('thumb'))
                <img src="{{ $cover }}" alt="" class="rounded" style="width: 120px; height: 90px; object-fit: cover">
            @endif
            <div class="flex-grow-1">
                <h2 class="mb-1">{{ $product->name }}</h2>
                <div class="text-muted mb-2">{{ $product->tagline }}</div>
                <div class="d-flex flex-wrap gap-2 align-items-center">
                    {!! $product->statusBadge() !!}
                    @if ($product->status === 'scheduled' && $product->published_at)
                        <span class="text-muted fs-7">Goes live {{ $product->published_at->format('d M Y H:i') }}</span>
                    @endif
                    @if ($product->is_featured)<span class="badge badge-light-primary">Featured</span>@endif
                    <span class="badge badge-light">{{ $product->formattedPrice() }}</span>
                    @if ($product->current_version)<span class="badge badge-light">v{{ $product->current_version }}</span>@endif
                    @if (! $product->gumroad_url)<span class="badge badge-light-warning">Not mapped to Gumroad</span>@endif
                    @foreach ($product->categories as $category)<span class="badge badge-light-info">{{ $category->name }}</span>@endforeach
                </div>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <form method="POST" action="{{ route('products.duplicate', $product) }}">@csrf<button class="btn btn-sm btn-light">Duplicate</button></form>
                @if ($product->status !== 'archived')
                    <form method="POST" action="{{ route('products.archive', $product) }}" onsubmit="return confirm('Archive this product? It will be hidden from the storefront.')">@csrf<button class="btn btn-sm btn-light-warning">Archive</button></form>
                @endif
                @include('admin.partials.delete-button', ['action' => route('products.destroy', $product), 'class' => 'btn btn-sm btn-light-danger', 'text' => 'Delete', 'confirm' => 'Delete this product permanently? Products with orders cannot be deleted.'])
            </div>
        </div>
    </div>

    <div class="row g-5 mb-5">
        @foreach ([
            ['Orders', number_format($sales->orders)],
            ['Gross sales', money((int) $sales->gross)],
            ['Refunds', money((int) $sales->refunds)],
            ['Page views (30 days)', number_format((int) $traffic->views)],
            ['Checkout clicks (30 days)', number_format((int) $traffic->clicks)],
        ] as [$label, $value])
            <div class="col">
                <div class="card h-100"><div class="card-body py-4"><div class="text-muted fs-7">{{ $label }}</div><div class="fs-3 fw-bold">{{ $value }}</div></div></div>
            </div>
        @endforeach
    </div>

    {{-- Gallery --}}
    <div class="card mb-5" id="gallery">
        <div class="card-header"><h3 class="card-title">Screenshots & gallery</h3></div>
        <div class="card-body">
            @if ($gallery->isNotEmpty())
                <form method="POST" action="{{ route('product-images.reorder', $product) }}" id="gallery_order_form">@csrf</form>
                <div class="row g-4 mb-5">
                    @foreach ($gallery as $media)
                        <div class="col-6 col-md-3">
                            <div class="border rounded p-2 h-100">
                                <img src="{{ $media->hasGeneratedConversion('thumb') ? $media->getUrl('thumb') : $media->getUrl() }}" alt="{{ $media->name }}" class="rounded w-100 mb-2" style="aspect-ratio: 4/3; object-fit: cover" loading="lazy">
                                <div class="d-flex align-items-center gap-2">
                                    <input type="number" name="positions[{{ $media->id }}]" form="gallery_order_form" value="{{ $loop->index }}" min="0" class="form-control form-control-sm" style="width: 70px" aria-label="Position">
                                    <span class="text-muted fs-8 text-truncate flex-grow-1">{{ $media->name }}</span>
                                    @include('admin.partials.delete-button', ['action' => route('product-images.destroy', [$product, $media]), 'confirm' => 'Remove this image?'])
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
                <button type="submit" form="gallery_order_form" class="btn btn-sm btn-light mb-5">Save order</button>
            @else
                <p class="text-muted">No gallery images yet.</p>
            @endif

            <form method="POST" action="{{ route('product-images.store', $product) }}" enctype="multipart/form-data" class="row g-3 align-items-end">
                @csrf
                <div class="col-md-6">
                    <label class="form-label" for="images">Add images</label>
                    <input type="file" name="images[]" id="images" class="form-control" accept="image/jpeg,image/png,image/webp" multiple required>
                    @include('admin.partials.field-error', ['name' => 'images'])
                    @include('admin.partials.field-error', ['name' => 'images.0'])
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="alt">Alt text</label>
                    <input type="text" name="alt" id="alt" class="form-control" maxlength="150" placeholder="Describe the screenshot">
                </div>
                <div class="col-md-2"><button class="btn btn-primary w-100">Upload</button></div>
            </form>
        </div>
    </div>

    {{-- Files --}}
    <div class="card mb-5" id="files">
        <div class="card-header">
            <h3 class="card-title">Downloadable files</h3>
            <div class="card-toolbar"><span class="text-muted fs-7">Stored privately on <code>{{ config('filesystems.assets_disk') }}</code>; only verified purchasers can download.</span></div>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-row-dashed align-middle gs-0 gy-3">
                    <thead><tr class="text-muted fw-semibold"><th>File</th><th>Type</th><th>Version</th><th>Size</th><th>Downloads</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
                    <tbody>
                        @forelse ($product->assets as $asset)
                            <tr>
                                <td><div class="fw-bold">{{ $asset->title }}</div><div class="text-muted fs-7">{{ $asset->original_name }}</div></td>
                                <td>{{ $asset->typeLabel() }}</td>
                                <td>{{ $asset->version?->version ?? '—' }}</td>
                                <td>{{ $asset->humanSize() }}</td>
                                <td>{{ number_format($asset->download_count) }}</td>
                                <td>{!! $asset->is_active ? '<span class="badge badge-light-success">Available</span>' : '<span class="badge badge-light-secondary">Hidden</span>' !!}</td>
                                <td class="text-end text-nowrap">
                                    <a href="{{ route('product-assets.download', [$product, $asset]) }}" class="btn btn-light btn-icon btn-sm" title="Download"><i class="fa-solid fa-download"></i></a>
                                    <button type="button" class="btn btn-light-primary btn-icon btn-sm" data-bs-toggle="modal" data-bs-target="#asset_modal_{{ $asset->id }}" title="Edit or replace"><i class="fa-solid fa-pen-to-square"></i></button>
                                    @include('admin.partials.delete-button', ['action' => route('product-assets.destroy', [$product, $asset]), 'confirm' => 'Delete this file? Customers will no longer be able to download it.'])

                                    <x-modal id="asset_modal_{{ $asset->id }}" title="Edit file">
                                        <form method="POST" action="{{ route('product-assets.update', [$product, $asset]) }}" enctype="multipart/form-data" class="text-start">
                                            @csrf
                                            @method('PUT')
                                            <div class="modal-body">
                                                @include('commerce.products.partials.asset-fields', ['asset' => $asset])
                                                <label class="form-label">Replace file (optional)</label>
                                                <input type="file" name="file" class="form-control">
                                                <div class="form-text">The current file is removed once the replacement is stored.</div>
                                            </div>
                                            <div class="modal-footer"><button class="btn btn-primary">Save</button></div>
                                        </form>
                                    </x-modal>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-center text-muted py-6">No files uploaded. Customers receive files through Gumroad; files added here are also available in their Vita-Origin library.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <h4 class="mt-6 mb-4">Upload a file</h4>
            <form method="POST" action="{{ route('product-assets.store', $product) }}" enctype="multipart/form-data">
                @csrf
                <div class="row">
                    <div class="col-md-12">
                        @include('commerce.products.partials.asset-fields', ['asset' => new \App\Models\ProductAsset(['is_active' => true, 'type' => 'package'])])
                    </div>
                    <div class="col-md-9 mb-4">
                        <label class="form-label required" for="asset_file">File</label>
                        <input type="file" name="file" id="asset_file" class="form-control" required>
                        <div class="form-text">Allowed: {{ implode(', ', \App\Services\Commerce\ProductAssetService::ALLOWED_EXTENSIONS) }}. Max {{ \App\Services\Commerce\ProductAssetService::MAX_UPLOAD_KB / 1024 }} MB (also limited by the server's upload size).</div>
                        @include('admin.partials.field-error', ['name' => 'file'])
                    </div>
                    <div class="col-md-3 mb-4 d-flex align-items-end"><button class="btn btn-primary w-100">Upload securely</button></div>
                </div>
            </form>
        </div>
    </div>

    {{-- Versions --}}
    <div class="card mb-5" id="versions">
        <div class="card-header"><h3 class="card-title">Versions & changelog</h3></div>
        <div class="card-body">
            @forelse ($product->versions as $version)
                <div class="border rounded p-4 mb-4">
                    <div class="d-flex flex-wrap align-items-center gap-3 mb-2">
                        <h4 class="mb-0">v{{ $version->version }}</h4>
                        @if ($product->current_version === $version->version)<span class="badge badge-light-success">Current</span>@endif
                        <span class="text-muted fs-7">{{ $version->released_at?->format('d M Y') }}</span>
                        @if ($version->notified_at)
                            <span class="badge badge-light-info">Customers notified {{ $version->notified_at->format('d M Y') }}</span>
                        @endif
                        <div class="ms-auto d-flex gap-2">
                            @unless ($version->notified_at)
                                <form method="POST" action="{{ route('product-versions.notify', [$product, $version]) }}" onsubmit="return confirm('Email every customer who owns this product about v{{ $version->version }}? This can only be done once per version.')">
                                    @csrf
                                    <button class="btn btn-sm btn-light-primary">Notify customers</button>
                                </form>
                            @endunless
                            <button type="button" class="btn btn-sm btn-light" data-bs-toggle="modal" data-bs-target="#version_modal_{{ $version->id }}">Edit</button>
                            @include('admin.partials.delete-button', ['action' => route('product-versions.destroy', [$product, $version]), 'class' => 'btn btn-sm btn-light-danger', 'text' => 'Delete'])
                        </div>
                    </div>
                    <div class="text-gray-700">{!! \App\Support\Markdown::render($version->release_notes) !!}</div>

                    <x-modal id="version_modal_{{ $version->id }}" title="Edit version" size="lg">
                        <form method="POST" action="{{ route('product-versions.update', [$product, $version]) }}">
                            @csrf
                            @method('PUT')
                            <div class="modal-body">@include('commerce.products.partials.version-fields', ['version' => $version])</div>
                            <div class="modal-footer"><button class="btn btn-primary">Save</button></div>
                        </form>
                    </x-modal>
                </div>
            @empty
                <p class="text-muted">No versions recorded yet.</p>
            @endforelse

            <h4 class="mt-6 mb-4">Add a version</h4>
            <form method="POST" action="{{ route('product-versions.store', $product) }}">
                @csrf
                @include('commerce.products.partials.version-fields', ['version' => new \App\Models\ProductVersion])
                <button class="btn btn-primary">Add version</button>
            </form>
        </div>
    </div>

    {{-- Recent orders --}}
    <div class="card">
        <div class="card-header"><h3 class="card-title">Recent orders</h3></div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-row-dashed align-middle gs-0 gy-3 mb-0">
                    <tbody>
                        @forelse ($recentOrders as $item)
                            <tr>
                                <td><a href="{{ route('orders.show', $item->order) }}" class="fw-bold text-gray-900 text-hover-primary">{{ $item->order->reference }}</a></td>
                                <td>{{ $item->order->customer->email }}</td>
                                <td>{{ $item->order->purchased_at->format('d M Y') }}</td>
                                <td>{{ $item->order->formattedAmount() }}</td>
                                <td>{!! $item->order->statusBadge() !!}</td>
                            </tr>
                        @empty
                            <tr><td class="text-center text-muted py-6">No orders for this product yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
