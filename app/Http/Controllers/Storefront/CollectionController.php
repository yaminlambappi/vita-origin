<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\ProductCollection;
use App\Support\Seo;

class CollectionController extends Controller
{
    public function show(string $slug)
    {
        $collection = ProductCollection::published()->where('slug', $slug)
            ->with(['products' => fn ($q) => $q->published()->with(['media', 'categories:id,name,slug'])])
            ->firstOrFail();

        $seo = Seo::make($collection->meta_title ?: $collection->name, $collection->meta_description ?: $collection->description)
            ->canonical($collection->url())
            ->breadcrumbs([['Home', route('storefront.home')], ['Products', route('storefront.products.index')], [$collection->name, $collection->url()]]);

        return view('storefront.collections.show', compact('collection', 'seo'));
    }
}
