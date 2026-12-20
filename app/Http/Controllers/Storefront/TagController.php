<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Storefront\Concerns\BuildsCatalogQuery;
use App\Models\Tag;
use App\Support\Seo;
use Illuminate\Http\Request;

class TagController extends Controller
{
    use BuildsCatalogQuery;

    public function show(Request $request, string $slug)
    {
        $tag = Tag::where('slug', $slug)->firstOrFail();

        $query = $this->catalogQuery($request)->whereHas('tags', fn ($q) => $q->whereKey($tag->id));
        $sort = $this->applySort($query, $request);
        $products = $query->paginate(12)->withQueryString();

        abort_if($products->total() === 0 && $products->currentPage() === 1, 404);

        $seo = Seo::make("{$tag->name} products", "Products tagged {$tag->name} at Vita-Origin.")
            ->canonical($tag->url())
            ->noindex($request->hasAny(['sort', 'q']) || $products->currentPage() > 1)
            ->breadcrumbs([['Home', route('storefront.home')], ['Products', route('storefront.products.index')], [$tag->name, $tag->url()]]);

        return view('storefront.tags.show', [
            'tag' => $tag,
            'products' => $products,
            'sorts' => $this->sorts,
            'sort' => $sort,
            'seo' => $seo,
        ]);
    }
}
