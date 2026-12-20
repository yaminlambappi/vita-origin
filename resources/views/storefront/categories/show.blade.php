@extends('storefront.layouts.app')

@section('content')
    <section class="border-b border-line/80">
        <div class="container-page grid items-end gap-8 pb-10 pt-8 sm:pb-14 sm:pt-10 lg:grid-cols-12">
            <div class="lg:col-span-7">
                <p class="eyebrow mt-8">Category</p>
                <h1 class="display mt-3 text-4xl leading-[1.1] sm:text-5xl">{{ $category->name }}</h1>
                @if ($category->description)
                    <div class="prose-vita-origin lead mt-4 max-w-2xl">{{ \App\Support\Markdown::render($category->description) }}</div>
                @endif
                @if ($category->children->isNotEmpty())
                    <div class="mt-7 flex flex-wrap gap-2">
                        @foreach ($category->children as $child)
                            <a href="{{ $child->url() }}" class="chip">{{ $child->name }}</a>
                        @endforeach
                    </div>
                @endif
            </div>
            @if ($image = $category->imageUrl())
                <div class="lg:col-span-5">
                    <div class="surface p-3"><img src="{{ $image }}" alt="" class="aspect-[16/10] w-full rounded-2xl object-cover" width="960" height="600"></div>
                </div>
            @endif
        </div>
    </section>

    <div class="container-page py-10">
        @include('storefront.partials.product-grid', ['columns' => 'lg:grid-cols-3'])

        @if ($products->isEmpty())
            <x-storefront.empty-state icon="grid" title="No products in this category yet" body="New products are added regularly.">
                <a href="{{ route('storefront.products.index') }}" class="btn-secondary">Browse all products</a>
            </x-storefront.empty-state>
        @endif
    </div>
@endsection
