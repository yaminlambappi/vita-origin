@extends('layouts.base')
@section('title', $product->exists ? 'Edit ' . $product->name : 'New product')

@php
    $breadcrumb = [
        ['title' => 'Catalog'],
        ['title' => 'Products', 'url' => route('products.index')],
        ['title' => $product->exists ? 'Edit product' : 'New product'],
    ];
    $lines = fn ($field) => old($field, implode("\n", $product->{$field} ?? []));
    $selectedCategories = collect(old('categories', $product->exists ? $product->categories->pluck('id')->all() : []))->map(fn ($id) => (int) $id);
    $selectedRelated = collect(old('related', $product->exists ? $product->related->pluck('id')->all() : []))->map(fn ($id) => (int) $id);
    $faqs = old('faqs', $product->faqs ?? []);
    $dt = fn ($value) => $value ? \Illuminate\Support\Carbon::parse($value)->format('Y-m-d\TH:i') : '';
@endphp

@section('actions')
    @if ($product->exists)
        <a href="{{ route('products.show', $product) }}" class="btn btn-sm btn-light">Back to product</a>
    @endif
@endsection

@section('content')
    <x-alert />

    <form method="POST" action="{{ $product->exists ? route('products.update', $product) : route('products.store') }}" enctype="multipart/form-data" novalidate>
        @csrf
        @if ($product->exists)
            @method('PUT')
        @endif

        <div class="row g-5">
            <div class="col-xl-8">
                <div class="card">
                    <div class="card-header card-header-stretch">
                        <ul class="nav nav-tabs nav-line-tabs nav-stretch fs-6 border-0" role="tablist">
                            <li class="nav-item"><a class="nav-link active" data-bs-toggle="tab" href="#tab_content">Content</a></li>
                            <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#tab_details">Features & specs</a></li>
                            <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#tab_install">Install & license</a></li>
                            <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#tab_faq">FAQ</a></li>
                            <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#tab_seo">SEO</a></li>
                        </ul>
                    </div>
                    <div class="card-body">
                        <div class="tab-content">
                            <div class="tab-pane fade show active" id="tab_content" role="tabpanel">
                                <div class="mb-5">
                                    <label class="form-label required" for="name">Product name</label>
                                    <input type="text" name="name" id="name" class="form-control" value="{{ old('name', $product->name) }}" maxlength="160" required>
                                    @include('admin.partials.field-error', ['name' => 'name'])
                                </div>
                                <div class="mb-5">
                                    <label class="form-label" for="slug">URL slug</label>
                                    <div class="input-group">
                                        <span class="input-group-text">{{ url('products') }}/</span>
                                        <input type="text" name="slug" id="slug" class="form-control" value="{{ old('slug', $product->slug) }}" maxlength="180" placeholder="generated from the name">
                                    </div>
                                    <div class="form-text">Changing the slug of a published product breaks existing links to it.</div>
                                    @include('admin.partials.field-error', ['name' => 'slug'])
                                </div>
                                <div class="mb-5">
                                    <label class="form-label" for="tagline">Tagline</label>
                                    <input type="text" name="tagline" id="tagline" class="form-control" value="{{ old('tagline', $product->tagline) }}" maxlength="255" placeholder="One line that explains the value">
                                    @include('admin.partials.field-error', ['name' => 'tagline'])
                                </div>
                                <div class="mb-5">
                                    <label class="form-label" for="short_description">Short description</label>
                                    <textarea name="short_description" id="short_description" rows="3" class="form-control" maxlength="1000">{{ old('short_description', $product->short_description) }}</textarea>
                                    <div class="form-text">Shown on product cards and used as the default meta description.</div>
                                    @include('admin.partials.field-error', ['name' => 'short_description'])
                                </div>
                                <div class="mb-2">
                                    <label class="form-label" for="description">Full description</label>
                                    <textarea name="description" id="description" rows="14" class="form-control font-monospace fs-7">{{ old('description', $product->description) }}</textarea>
                                    @include('admin.partials.markdown-help')
                                    @include('admin.partials.field-error', ['name' => 'description'])
                                </div>
                            </div>

                            <div class="tab-pane fade" id="tab_details" role="tabpanel">
                                <p class="text-muted">One item per line.</p>
                                <div class="row">
                                    @foreach ([
                                        'features' => ['Features', 'What the product does'],
                                        'benefits' => ['Benefits', 'Outcomes for the buyer'],
                                        'use_cases' => ['Use cases', 'Who it is for and how they use it'],
                                        'deliverables' => ['Included files & deliverables', 'e.g. 12 page templates, Figma source file'],
                                        'requirements' => ['Technical requirements', 'e.g. PHP 8.2+, Node 18+'],
                                        'technologies' => ['Supported technologies', 'e.g. Laravel, Tailwind CSS'],
                                    ] as $field => [$label, $placeholder])
                                        <div class="col-md-6 mb-5">
                                            <label class="form-label" for="{{ $field }}">{{ $label }}</label>
                                            <textarea name="{{ $field }}" id="{{ $field }}" rows="6" class="form-control" placeholder="{{ $placeholder }}">{{ $lines($field) }}</textarea>
                                            @include('admin.partials.field-error', ['name' => $field])
                                        </div>
                                    @endforeach
                                </div>
                                <div class="row">
                                    <div class="col-md-4 mb-5">
                                        <label class="form-label" for="current_version">Current version</label>
                                        <input type="text" name="current_version" id="current_version" class="form-control" value="{{ old('current_version', $product->current_version) }}" placeholder="1.0.0" maxlength="30">
                                        <div class="form-text">Also set automatically when you add a version as current.</div>
                                    </div>
                                    <div class="col-md-4 mb-5">
                                        <label class="form-label" for="preview_url">Live preview / demo URL</label>
                                        <input type="url" name="preview_url" id="preview_url" class="form-control" value="{{ old('preview_url', $product->preview_url) }}" placeholder="https://">
                                        @include('admin.partials.field-error', ['name' => 'preview_url'])
                                    </div>
                                    <div class="col-md-4 mb-5">
                                        <label class="form-label" for="documentation_url">Documentation URL</label>
                                        <input type="url" name="documentation_url" id="documentation_url" class="form-control" value="{{ old('documentation_url', $product->documentation_url) }}" placeholder="https://">
                                        @include('admin.partials.field-error', ['name' => 'documentation_url'])
                                    </div>
                                </div>
                            </div>

                            <div class="tab-pane fade" id="tab_install" role="tabpanel">
                                <div class="mb-5">
                                    <label class="form-label" for="installation_instructions">Installation instructions</label>
                                    <textarea name="installation_instructions" id="installation_instructions" rows="10" class="form-control font-monospace fs-7">{{ old('installation_instructions', $product->installation_instructions) }}</textarea>
                                    @include('admin.partials.markdown-help')
                                </div>
                                <div class="row">
                                    <div class="col-md-4 mb-5">
                                        <label class="form-label" for="license_name">License name</label>
                                        <input type="text" name="license_name" id="license_name" class="form-control" value="{{ old('license_name', $product->license_name) }}" placeholder="e.g. Single project license" maxlength="120">
                                    </div>
                                    <div class="col-md-8 mb-5">
                                        <label class="form-label" for="license_summary">License summary</label>
                                        <textarea name="license_summary" id="license_summary" rows="4" class="form-control">{{ old('license_summary', $product->license_summary) }}</textarea>
                                        <div class="form-text">Plain-language summary. Link to the full licensing page for the binding terms.</div>
                                    </div>
                                </div>
                                <div class="mb-2">
                                    <label class="form-label" for="support_info">Product-specific support & refund notes</label>
                                    <textarea name="support_info" id="support_info" rows="4" class="form-control">{{ old('support_info', $product->support_info) }}</textarea>
                                    <div class="form-text">Optional. The store-wide support and refund information is always shown.</div>
                                </div>
                            </div>

                            <div class="tab-pane fade" id="tab_faq" role="tabpanel">
                                <div id="faq_list">
                                    @foreach ($faqs as $i => $faq)
                                        <div class="border rounded p-4 mb-4 faq-item">
                                            <div class="d-flex justify-content-between mb-2">
                                                <label class="form-label mb-0">Question</label>
                                                <button type="button" class="btn btn-sm btn-light-danger py-1 faq-remove">Remove</button>
                                            </div>
                                            <input type="text" name="faqs[{{ $i }}][question]" class="form-control mb-3" value="{{ $faq['question'] ?? '' }}" maxlength="255">
                                            <label class="form-label">Answer</label>
                                            <textarea name="faqs[{{ $i }}][answer]" rows="3" class="form-control">{{ $faq['answer'] ?? '' }}</textarea>
                                        </div>
                                    @endforeach
                                </div>
                                @include('admin.partials.field-error', ['name' => 'faqs'])
                                <button type="button" class="btn btn-sm btn-light-primary" id="faq_add">Add question</button>
                                <template id="faq_template">
                                    <div class="border rounded p-4 mb-4 faq-item">
                                        <div class="d-flex justify-content-between mb-2">
                                            <label class="form-label mb-0">Question</label>
                                            <button type="button" class="btn btn-sm btn-light-danger py-1 faq-remove">Remove</button>
                                        </div>
                                        <input type="text" name="faqs[__i__][question]" class="form-control mb-3" maxlength="255">
                                        <label class="form-label">Answer</label>
                                        <textarea name="faqs[__i__][answer]" rows="3" class="form-control"></textarea>
                                    </div>
                                </template>
                            </div>

                            <div class="tab-pane fade" id="tab_seo" role="tabpanel">
                                <div class="mb-5">
                                    <label class="form-label" for="meta_title">SEO title</label>
                                    <input type="text" name="meta_title" id="meta_title" class="form-control" value="{{ old('meta_title', $product->meta_title) }}" maxlength="180" placeholder="Defaults to the product name">
                                </div>
                                <div class="mb-5">
                                    <label class="form-label" for="meta_description">SEO description</label>
                                    <textarea name="meta_description" id="meta_description" rows="3" class="form-control" maxlength="320" placeholder="Defaults to the short description">{{ old('meta_description', $product->meta_description) }}</textarea>
                                </div>
                                <div class="mb-2">
                                    <label class="form-label" for="og_image">Social sharing image</label>
                                    @if ($product->exists && $product->getFirstMedia('og'))
                                        <div class="mb-2"><img src="{{ $product->getFirstMediaUrl('og', 'og') ?: $product->getFirstMediaUrl('og') }}" alt="" class="rounded border" style="max-width: 300px"></div>
                                    @endif
                                    <input type="file" name="og_image" id="og_image" class="form-control" accept="image/jpeg,image/png,image/webp">
                                    <div class="form-text">1200×630 recommended. Defaults to the cover image.</div>
                                    @include('admin.partials.field-error', ['name' => 'og_image'])
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-xl-4">
                <div class="card mb-5">
                    <div class="card-header"><h3 class="card-title">Publishing</h3></div>
                    <div class="card-body">
                        <div class="mb-5">
                            <label class="form-label required" for="status">Status</label>
                            <select name="status" id="status" class="form-select">
                                @foreach ($statuses as $value => $label)
                                    <option value="{{ $value }}" @selected(old('status', $product->status) === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                            @include('admin.partials.field-error', ['name' => 'status'])
                        </div>
                        <div class="mb-5">
                            <label class="form-label" for="published_at">Publish date</label>
                            <input type="datetime-local" name="published_at" id="published_at" class="form-control" value="{{ old('published_at', $dt($product->published_at)) }}">
                            <div class="form-text">Required for scheduled products. Times are in {{ config('app.timezone') }}.</div>
                            @include('admin.partials.field-error', ['name' => 'published_at'])
                        </div>
                        <div class="form-check form-switch mb-5">
                            <input class="form-check-input" type="checkbox" name="is_featured" id="is_featured" value="1" @checked(old('is_featured', $product->is_featured))>
                            <label class="form-check-label" for="is_featured">Featured on the homepage</label>
                        </div>
                        <div>
                            <label class="form-label" for="sort_order">Sort order</label>
                            <input type="number" name="sort_order" id="sort_order" class="form-control" min="0" value="{{ old('sort_order', $product->sort_order ?? 0) }}">
                            <div class="form-text">Lower numbers appear first in curated lists.</div>
                        </div>
                    </div>
                </div>

                <div class="card mb-5">
                    <div class="card-header"><h3 class="card-title">Pricing</h3></div>
                    <div class="card-body">
                        <div class="mb-5">
                            <label class="form-label required" for="price">Price ({{ store_currency() }})</label>
                            <input type="number" step="0.01" min="0" name="price" id="price" class="form-control" value="{{ old('price', \App\Support\Money::toDecimal($product->price_cents)) }}">
                            <div class="form-text">Must match the price set on Gumroad, which is what customers are charged.</div>
                            @include('admin.partials.field-error', ['name' => 'price'])
                        </div>
                        <div class="mb-5">
                            <label class="form-label" for="sale_price">Sale price</label>
                            <input type="number" step="0.01" min="0" name="sale_price" id="sale_price" class="form-control" value="{{ old('sale_price', \App\Support\Money::toDecimal($product->sale_price_cents)) }}">
                            @include('admin.partials.field-error', ['name' => 'sale_price'])
                        </div>
                        <div class="row">
                            <div class="col-6">
                                <label class="form-label" for="sale_starts_at">Sale starts</label>
                                <input type="datetime-local" name="sale_starts_at" id="sale_starts_at" class="form-control" value="{{ old('sale_starts_at', $dt($product->sale_starts_at)) }}">
                            </div>
                            <div class="col-6">
                                <label class="form-label" for="sale_ends_at">Sale ends</label>
                                <input type="datetime-local" name="sale_ends_at" id="sale_ends_at" class="form-control" value="{{ old('sale_ends_at', $dt($product->sale_ends_at)) }}">
                                @include('admin.partials.field-error', ['name' => 'sale_ends_at'])
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card mb-5">
                    <div class="card-header"><h3 class="card-title">Gumroad</h3></div>
                    <div class="card-body">
                        <div class="mb-5">
                            <label class="form-label" for="gumroad_url">Gumroad product URL</label>
                            <input type="url" name="gumroad_url" id="gumroad_url" class="form-control" value="{{ old('gumroad_url', $product->gumroad_url) }}" placeholder="https://yourname.gumroad.com/l/product">
                            @include('admin.partials.field-error', ['name' => 'gumroad_url'])
                        </div>
                        <div>
                            <label class="form-label" for="gumroad_product_id">Gumroad product ID</label>
                            <input type="text" name="gumroad_product_id" id="gumroad_product_id" class="form-control" value="{{ old('gumroad_product_id', $product->gumroad_product_id) }}" maxlength="100">
                            <div class="form-text">Used to match incoming purchases. See <a href="{{ route('gumroad.index') }}">Gumroad settings</a>.</div>
                            @include('admin.partials.field-error', ['name' => 'gumroad_product_id'])
                        </div>
                    </div>
                </div>

                <div class="card mb-5">
                    <div class="card-header"><h3 class="card-title">Organisation</h3></div>
                    <div class="card-body">
                        <div class="mb-5">
                            <label class="form-label" for="categories">Categories</label>
                            <select name="categories[]" id="categories" class="form-select select2" multiple data-placeholder="Choose categories">
                                @foreach ($categories as $category)
                                    <option value="{{ $category->id }}" @selected($selectedCategories->contains($category->id))>{{ $category->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-5">
                            <label class="form-label" for="tags">Tags</label>
                            <input type="text" name="tags" id="tags" class="form-control" value="{{ old('tags', $product->exists ? $product->tags->pluck('name')->implode(', ') : '') }}" placeholder="laravel, dashboard, figma">
                            <div class="form-text">Comma-separated. New tags are created automatically.</div>
                        </div>
                        <div>
                            <label class="form-label" for="related">Related products</label>
                            <select name="related[]" id="related" class="form-select select2" multiple data-placeholder="Choose related products">
                                @foreach ($otherProducts as $other)
                                    <option value="{{ $other->id }}" @selected($selectedRelated->contains($other->id))>{{ $other->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>

                <div class="card mb-5">
                    <div class="card-header"><h3 class="card-title">Cover image</h3></div>
                    <div class="card-body">
                        @if ($product->exists && ($cover = $product->coverUrl('card')))
                            <img src="{{ $cover }}" alt="" class="rounded border w-100 mb-3">
                        @endif
                        <input type="file" name="cover" class="form-control" accept="image/jpeg,image/png,image/webp" aria-label="Cover image">
                        <div class="form-text">JPG, PNG or WebP, up to 8 MB. 4:3 works best. Add gallery images from the product page.</div>
                        @include('admin.partials.field-error', ['name' => 'cover'])
                    </div>
                </div>

                <button type="submit" class="btn btn-primary w-100">{{ $product->exists ? 'Save changes' : 'Create product' }}</button>
            </div>
        </div>
    </form>
@endsection

@push('scripts')
    <script>
        (function () {
            var list = document.getElementById('faq_list');
            var template = document.getElementById('faq_template');
            var index = {{ count($faqs) }};
            document.getElementById('faq_add').addEventListener('click', function () {
                list.insertAdjacentHTML('beforeend', template.innerHTML.replaceAll('__i__', index++));
            });
            list.addEventListener('click', function (e) {
                if (e.target.classList.contains('faq-remove')) {
                    e.target.closest('.faq-item').remove();
                }
            });
        })();
    </script>
@endpush
